<?php
defined( 'ABSPATH' ) || exit;

// ── 1. DB table ───────────────────────────────────────────────────────────────

function diy_delivery_create_table() {
	global $wpdb;
	$table           = $wpdb->prefix . 'diy_postcodes';
	$charset_collate = $wpdb->get_charset_collate();

	$sql = "CREATE TABLE IF NOT EXISTS {$table} (
		postcode  VARCHAR(10)  NOT NULL,
		locality  VARCHAR(100) NOT NULL DEFAULT '',
		state     VARCHAR(10)  NOT NULL DEFAULT '',
		sa4name   VARCHAR(100) NOT NULL DEFAULT '',
		lgaregion VARCHAR(100) NOT NULL DEFAULT '',
		INDEX idx_postcode (postcode)
	) {$charset_collate};";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );
}

add_action( 'admin_init', 'diy_delivery_create_table' );

// ── 2. Postcode data import ───────────────────────────────────────────────────

add_action( 'wp_ajax_diy_import_postcodes', 'diy_import_postcodes_ajax' );

function diy_import_postcodes_ajax() {
	check_ajax_referer( 'diy_import_postcodes' );
	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized', 403 );

	$csv_file = get_stylesheet_directory() . '/australianpostcodes-master/australian_postcodes.csv';

	if ( ! file_exists( $csv_file ) ) {
		wp_send_json_error( 'Postcode CSV not found at: ' . $csv_file );
	}

	$handle = fopen( $csv_file, 'r' );
	if ( ! $handle ) {
		wp_send_json_error( 'Could not open postcode CSV file.' );
	}

	$header = fgetcsv( $handle );

	$col = [];
	foreach ( [ 'postcode', 'locality', 'state', 'sa4name', 'lgaregion', 'type' ] as $key ) {
		$idx = array_search( $key, $header );
		if ( $idx === false ) {
			fclose( $handle );
			wp_send_json_error( "Column '{$key}' not found in CSV." );
		}
		$col[ $key ] = $idx;
	}

	global $wpdb;
	$table = $wpdb->prefix . 'diy_postcodes';
	$wpdb->query( "TRUNCATE TABLE {$table}" );

	$count = 0;
	while ( ( $row = fgetcsv( $handle ) ) !== false ) {
		$type = $row[ $col['type'] ] ?? '';

		// Only "Delivery Area" rows are relevant for shipping
		if ( $type !== 'Delivery Area' ) continue;

		$wpdb->insert(
			$table,
			[
				'postcode'  => $row[ $col['postcode'] ]  ?? '',
				'locality'  => $row[ $col['locality'] ]  ?? '',
				'state'     => $row[ $col['state'] ]     ?? '',
				'sa4name'   => $row[ $col['sa4name'] ]   ?? '',
				'lgaregion' => $row[ $col['lgaregion'] ] ?? '',
			]
		);
		$count++;
	}

	fclose( $handle );
	wp_send_json_success( [ 'imported' => $count ] );
}

// ── 3. Zone lookup ────────────────────────────────────────────────────────────

/**
 * Returns one of: 'sydney' | 'mel_bne_cbr' | 'wol_she' | 'new_cc' | 'manual'
 */
function diy_get_delivery_zone( string $postcode ): string {
	global $wpdb;
	$table = $wpdb->prefix . 'diy_postcodes';

	$row = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT state, sa4name, lgaregion FROM {$table} WHERE postcode = %s LIMIT 1",
			$postcode
		)
	);

	if ( ! $row ) return 'manual';

	// Sydney — sa4name contains "Sydney"
	if ( stripos( $row->sa4name, 'Sydney' ) !== false ) return 'sydney';

	// Canberra — ACT state
	if ( $row->state === 'ACT' ) return 'mel_bne_cbr';

	// Melbourne, Brisbane
	if ( in_array( $row->lgaregion, [ 'Melbourne', 'Brisbane' ], true ) ) return 'mel_bne_cbr';

	// Wollongong, Shellharbour
	if ( in_array( $row->lgaregion, [ 'Wollongong', 'Shellharbour' ], true ) ) return 'wol_she';

	// Newcastle, Central Coast
	if ( in_array( $row->lgaregion, [ 'Newcastle', 'Central Coast (NSW)' ], true ) ) return 'new_cc';

	return 'manual';
}

/**
 * Returns the delivery price (float) for a zone slug, or null for manual-quote zones.
 * Falls back to hardcoded defaults if ACF options haven't been saved yet.
 */
function diy_price_for_zone( string $zone ): ?float {
	$defaults = [
		'sydney'      => 169,
		'mel_bne_cbr' => 199,
		'wol_she'     => 249,
		'new_cc'      => 269,
	];

	if ( ! isset( $defaults[ $zone ] ) ) return null;

	$acf_field = [
		'sydney'      => 'delivery_price_sydney',
		'mel_bne_cbr' => 'delivery_price_mel_bne_cbr',
		'wol_she'     => 'delivery_price_wol_she',
		'new_cc'      => 'delivery_price_new_cc',
	];

	$price = get_field( $acf_field[ $zone ], 'option' );
	return ( $price !== false && $price !== '' ) ? (float) $price : (float) $defaults[ $zone ];
}

// ── 5. Update shipping when admin clicks Recalculate ─────────────────────────

add_action( 'woocommerce_order_before_calculate_totals', 'diy_recalculate_shipping_cost', 10, 2 );

function diy_recalculate_shipping_cost( $and_taxes, $order ) {
	// Only run during the admin order recalculate AJAX call
	if ( ! ( defined( 'DOING_AJAX' ) && DOING_AJAX ) ) return;
	if ( empty( $_POST['action'] ) || $_POST['action'] !== 'woocommerce_calc_line_taxes' ) return;
	if ( ! current_user_can( 'edit_shop_orders' ) ) return;

	$postcode = $order->get_shipping_postcode() ?: $order->get_billing_postcode();
	if ( ! $postcode ) return;

	$zone  = diy_get_delivery_zone( trim( $postcode ) );
	$price = diy_price_for_zone( $zone );

	// Find an existing DIY delivery shipping item
	$existing = null;
	foreach ( $order->get_items( 'shipping' ) as $item ) {
		if ( $item->get_method_id() === 'diy_delivery' ) {
			$existing = $item;
			break;
		}
	}

	if ( $price === null ) {
		// Manual-quote zone — leave existing shipping unchanged
		return;
	}

	if ( $existing ) {
		$existing->set_total( $price );
		$existing->save();
	} else {
		$shipping_item = new WC_Order_Item_Shipping();
		$shipping_item->set_method_title( 'Delivery' );
		$shipping_item->set_method_id( 'diy_delivery' );
		$shipping_item->set_total( $price );
		$order->add_item( $shipping_item );
	}
}

// ── 6. Postcode DB section inside Delivery Pricing page ──────────────────────

add_action( 'admin_footer', 'diy_postcode_db_inject' );

function diy_postcode_db_inject() {
	$screen = get_current_screen();
	if ( ! $screen || $screen->id !== 'woocommerce_page_delivery-pricing' ) return;

	global $wpdb;
	$table = $wpdb->prefix . 'diy_postcodes';
	$count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ); // phpcs:ignore
	?>
	<div id="diy-postcode-db-wrap" style="display:none;">
		<div class="postbox">
			<div class="postbox-header">
				<h2 class="hndle">Postcode Database</h2>
			</div>
			<div class="inside">
				<p>Used to determine delivery zones from customer postcodes at checkout.</p>
				<p>Records in database: <strong><?php echo number_format( $count ); ?></strong></p>
				<p style="word-break:break-all;">Source file: <code><?php echo esc_html( get_stylesheet_directory() . '/australianpostcodes-master/australian_postcodes.csv' ); ?></code></p>
				<?php if ( $count === 0 ) : ?>
					<div class="notice notice-warning inline"><p>No postcode data found. Click Import before the shipping method will work.</p></div>
				<?php endif; ?>
				<p>
					<button id="diy-import-btn" class="button button-primary">Import / Update Postcode Data</button>
					<span id="diy-import-status" style="margin-left:12px;vertical-align:middle;"></span>
				</p>
			</div>
		</div>
	</div>
	<script>
	(function () {
		var wrap = document.getElementById( 'diy-postcode-db-wrap' );
		if ( ! wrap ) return;

		var acfForm = document.querySelector( '.acf-form-submit' );
		if ( acfForm ) {
			acfForm.parentNode.insertBefore( wrap, acfForm );
		} else {
			var main = document.querySelector( '.wrap.acf-settings-wrap' ) || document.querySelector( '.wrap' );
			if ( main ) main.appendChild( wrap );
		}
		wrap.style.display = '';

		document.getElementById( 'diy-import-btn' ).addEventListener( 'click', function () {
			var btn    = this;
			var status = document.getElementById( 'diy-import-status' );
			btn.disabled       = true;
			status.textContent = 'Importing… this may take up to a minute.';

			fetch( ajaxurl, {
				method: 'POST',
				body:   new URLSearchParams( {
					action:      'diy_import_postcodes',
					_ajax_nonce: '<?php echo esc_js( wp_create_nonce( 'diy_import_postcodes' ) ); ?>'
				} )
			} )
			.then( function ( r ) { return r.json(); } )
			.then( function ( data ) {
				status.textContent = data.success
					? '✓ Imported ' + data.data.imported.toLocaleString() + ' records.'
					: '✗ Error: ' + data.data;
				btn.disabled = false;
			} )
			.catch( function ( err ) {
				status.textContent = '✗ Request failed: ' + err;
				btn.disabled = false;
			} );
		} );
	}());
	</script>
	<?php
}

// ── 6. WooCommerce shipping method ────────────────────────────────────────────

add_filter( 'woocommerce_shipping_methods', 'diy_register_shipping_method' );

function diy_register_shipping_method( array $methods ): array {
	$methods['diy_delivery'] = 'DIY_Delivery_Shipping_Method';
	return $methods;
}

add_action( 'woocommerce_shipping_init', 'diy_load_shipping_method_class' );

function diy_load_shipping_method_class() {
	if ( class_exists( 'DIY_Delivery_Shipping_Method' ) ) return;

	class DIY_Delivery_Shipping_Method extends WC_Shipping_Method {

		public function __construct( $instance_id = 0 ) {
			$this->id                 = 'diy_delivery';
			$this->instance_id        = absint( $instance_id );
			$this->method_title       = __( 'DIY Delivery' );
			$this->method_description = __( 'Zone-based delivery pricing configured under WooCommerce → Delivery Pricing.' );
			$this->supports           = [ 'shipping-zones', 'instance-settings' ];
			$this->init();
		}

		public function init() {
			$this->init_form_fields();
			$this->init_settings();
			$this->title = $this->get_option( 'title', 'Delivery' );
			add_action( 'woocommerce_update_options_shipping_' . $this->id, [ $this, 'process_admin_options' ] );
		}

		public function init_form_fields() {
			$this->form_fields = [
				'title' => [
					'title'   => __( 'Method Title' ),
					'type'    => 'text',
					'default' => 'Delivery',
					'desc_tip' => true,
					'description' => __( 'Label shown to the customer at checkout.' ),
				],
			];
		}

		public function calculate_shipping( $package = [] ) {
			$postcode = strtoupper( trim( $package['destination']['postcode'] ?? '' ) );
			if ( $postcode === '' ) return;

			$zone  = diy_get_delivery_zone( $postcode );
			$price = $this->price_for_zone( $zone );

			if ( $price === null ) {
				// Postcode is outside defined zones — offer manual quote
				$this->add_rate( [
					'id'    => $this->get_rate_id(),
					'label' => __( "Transport quote required — we'll contact you with pricing after you place your order" ),
					'cost'  => 0,
				] );
				return;
			}

			$this->add_rate( [
				'id'    => $this->get_rate_id(),
				'label' => $this->title,
				'cost'  => $price,
			] );
		}

		private function price_for_zone( string $zone ): ?float {
			return diy_price_for_zone( $zone );
		}
	}
}
