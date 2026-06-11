<?php
defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	add_management_page(
		'DIY Attribute Sync',
		'DIY Attribute Sync',
		'manage_woocommerce',
		'diy-pa-bulk-sync',
		'diy_pa_bulk_sync_page'
	);
} );

function diy_pa_bulk_sync_page() {
	$total = (int) wp_count_posts( 'product' )->publish;
	?>
	<div class="wrap">
		<h1>DIY Attribute Sync</h1>
		<p>Reads WooCommerce attribute terms on every product and writes them into the matching ACF meta fields. Run this after bulk-importing products or editing attributes outside of the product edit screen.</p>

		<table class="form-table" role="presentation">
			<tr>
				<th>Products to sync</th>
				<td><strong id="diy-sync-total"><?php echo esc_html( $total ); ?></strong> published products</td>
			</tr>
			<tr>
				<th>Batch size</th>
				<td>50 products per request</td>
			</tr>
		</table>

		<p>
			<button id="diy-sync-start" class="button button-primary button-large">Run Sync</button>
			<button id="diy-sync-cancel" class="button button-large" style="display:none;margin-left:8px;">Cancel</button>
		</p>

		<div id="diy-sync-progress-wrap" style="display:none;margin-top:16px;">
			<div style="background:#e0e0e0;border-radius:4px;height:20px;width:400px;overflow:hidden;">
				<div id="diy-sync-bar" style="background:#2271b1;height:100%;width:0;transition:width .3s;"></div>
			</div>
			<p id="diy-sync-status" style="margin-top:8px;color:#555;"></p>
		</div>

		<div id="diy-sync-log" style="display:none;margin-top:16px;max-height:300px;overflow-y:auto;background:#f6f7f7;border:1px solid #ddd;padding:12px;font-family:monospace;font-size:12px;white-space:pre-wrap;"></div>
	</div>

	<script>
	(function($){
		var total    = <?php echo (int) $total; ?>;
		var offset   = 0;
		var batch    = 50;
		var running  = false;
		var synced   = 0;
		var nonce    = '<?php echo esc_js( wp_create_nonce( 'diy_pa_bulk_sync' ) ); ?>';

		function log( msg ) {
			var $log = $('#diy-sync-log');
			$log.show().append( msg + '\n' );
			$log.scrollTop( $log[0].scrollHeight );
		}

		function setProgress( done, outOf ) {
			var pct = outOf > 0 ? Math.round( done / outOf * 100 ) : 0;
			$('#diy-sync-bar').css( 'width', pct + '%' );
			$('#diy-sync-status').text( 'Processed ' + done + ' of ' + outOf + ' products (' + pct + '%)' );
		}

		function runBatch() {
			if ( ! running ) return;

			$.post( ajaxurl, {
				action:  'diy_pa_bulk_sync_batch',
				nonce:   nonce,
				offset:  offset,
				batch:   batch,
			}, function( res ) {
				if ( ! running ) return;

				if ( ! res.success ) {
					log( '✗ Error: ' + ( res.data || 'Unknown error' ) );
					finish( false );
					return;
				}

				var d = res.data;
				synced += d.processed;
				offset += batch;

				if ( d.log && d.log.length ) {
					$.each( d.log, function( i, line ) { log( line ); } );
				}

				setProgress( Math.min( synced, total ), total );

				if ( d.done ) {
					log( '\n✓ Sync complete. ' + synced + ' products processed.' );
					finish( true );
				} else {
					runBatch();
				}
			} ).fail( function() {
				log( '✗ AJAX request failed. Check server logs.' );
				finish( false );
			} );
		}

		function finish( success ) {
			running = false;
			$('#diy-sync-start').prop( 'disabled', false ).text( 'Run Sync' );
			$('#diy-sync-cancel').hide();
			if ( success ) {
				$('#diy-sync-bar').css( 'background', '#00a32a' );
			}
		}

		$('#diy-sync-start').on( 'click', function() {
			if ( running ) return;
			running  = true;
			offset   = 0;
			synced   = 0;
			$('#diy-sync-log').hide().empty();
			$('#diy-sync-bar').css( 'background', '#2271b1' ).css( 'width', '0' );
			$('#diy-sync-progress-wrap').show();
			$(this).prop( 'disabled', true ).text( 'Syncing…' );
			$('#diy-sync-cancel').show();
			setProgress( 0, total );
			runBatch();
		} );

		$('#diy-sync-cancel').on( 'click', function() {
			running = false;
			log( '⚠ Cancelled by user.' );
			finish( false );
		} );
	})(jQuery);
	</script>
	<?php
}

add_action( 'wp_ajax_diy_pa_bulk_sync_batch', 'diy_ajax_pa_bulk_sync_batch' );

function diy_ajax_pa_bulk_sync_batch() {
	check_ajax_referer( 'diy_pa_bulk_sync', 'nonce' );

	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_send_json_error( 'Insufficient permissions.' );
	}

	$offset = max( 0, (int) ( $_POST['offset'] ?? 0 ) );
	$batch  = min( 100, max( 1, (int) ( $_POST['batch'] ?? 50 ) ) );

	$fields = function_exists( 'acf_get_fields' ) ? acf_get_fields( 'group_product_attributes' ) : [];
	if ( empty( $fields ) ) {
		wp_send_json_error( 'ACF field group "group_product_attributes" not found.' );
	}

	$field_map = [];
	foreach ( $fields as $f ) {
		$field_map[ $f['name'] ] = $f['key'];
	}

	$product_ids = get_posts( [
		'post_type'      => 'product',
		'post_status'    => 'publish',
		'posts_per_page' => $batch,
		'offset'         => $offset,
		'fields'         => 'ids',
		'orderby'        => 'ID',
		'order'          => 'ASC',
	] );

	$log       = [];
	$processed = count( $product_ids );

	foreach ( $product_ids as $product_id ) {
		$updated = [];

		foreach ( $field_map as $field_name => $field_key ) {
			$taxonomy = 'pa_' . $field_name;
			if ( ! taxonomy_exists( $taxonomy ) ) continue;

			$terms    = wp_get_object_terms( $product_id, $taxonomy, [ 'fields' => 'names', 'number' => 1 ] );
			$wc_value = ( ! is_wp_error( $terms ) && ! empty( $terms ) ) ? $terms[0] : '';

			$current_acf = get_post_meta( $product_id, $field_name, true );

			if ( (string) $current_acf !== (string) $wc_value ) {
				update_post_meta( $product_id, $field_name, $wc_value );
				update_post_meta( $product_id, '_' . $field_name, $field_key );
				$updated[] = $field_name . ' → "' . $wc_value . '"';
			}
		}

		if ( ! empty( $updated ) ) {
			$title = get_the_title( $product_id );
			$log[] = '#' . $product_id . ' ' . $title . ': ' . implode( ', ', $updated );
			wc_delete_product_transients( $product_id );
		}
	}

	$total_published = (int) wp_count_posts( 'product' )->publish;
	$done            = ( $offset + $processed ) >= $total_published || $processed < $batch;

	wp_send_json_success( [
		'processed' => $processed,
		'done'      => $done,
		'log'       => $log,
	] );
}
