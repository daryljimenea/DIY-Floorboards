<?php
defined( 'ABSPATH' ) || exit;

add_action( 'init', 'diy_register_custom_order_statuses' );

function diy_register_custom_order_statuses() {
	register_post_status( 'wc-new-quote-request', [
		'label'                     => 'New Quote Request',
		'public'                    => true,
		'exclude_from_search'       => false,
		'show_in_admin_all_list'    => true,
		'show_in_admin_status_list' => true,
		'label_count'               => _n_noop(
			'New Quote Request <span class="count">(%s)</span>',
			'New Quote Requests <span class="count">(%s)</span>'
		),
	] );

	register_post_status( 'wc-quote-sent', [
		'label'                     => 'Quote Sent',
		'public'                    => true,
		'exclude_from_search'       => false,
		'show_in_admin_all_list'    => true,
		'show_in_admin_status_list' => true,
		'label_count'               => _n_noop(
			'Quote Sent <span class="count">(%s)</span>',
			'Quotes Sent <span class="count">(%s)</span>'
		),
	] );
}

add_filter( 'wc_order_statuses', 'diy_add_custom_order_statuses' );

function diy_add_custom_order_statuses( $statuses ) {
	$statuses['wc-new-quote-request'] = 'New Quote Request';
	$statuses['wc-quote-sent']        = 'Quote Sent';
	return $statuses;
}

add_filter( 'woocommerce_reports_order_statuses', 'diy_qq_status_in_reports' );

function diy_qq_status_in_reports( $statuses ) {
	$statuses[] = 'new-quote-request';
	$statuses[] = 'quote-sent';
	return $statuses;
}

add_filter( 'woocommerce_payment_complete_order_status', 'diy_qq_payment_complete_status', 10, 3 );

function diy_qq_payment_complete_status( $status, $order_id, $order ) {
	if ( ! $order ) {
		$order = wc_get_order( $order_id );
	}
	if ( $order && $order->get_meta( '_diy_deposit_applied' ) ) {
		return 'processing';
	}
	return $status;
}

// ── Authenticate balance invoice payment link ─────────────────────────────────
// WooCommerce blocks the order-pay page for guests whose session has expired.
// When the URL carries a valid order key for an unpaid balance invoice, we set
// the session and grant the capability before WooCommerce runs its auth checks.

add_action( 'template_redirect', 'diy_qq_authenticate_balance_pay', 1 );

function diy_qq_authenticate_balance_pay() {
	if ( ! function_exists( 'is_wc_endpoint_url' ) || ! is_wc_endpoint_url( 'order-pay' ) ) return;
	if ( empty( $_GET['key'] ) ) return;

	$order_id = absint( get_query_var( 'order-pay' ) );
	if ( ! $order_id ) return;

	$order = wc_get_order( $order_id );
	if ( ! $order ) return;
	if ( ! $order->get_meta( '_diy_balance_requested' ) || $order->get_meta( '_diy_balance_paid' ) ) return;

	$key = sanitize_text_field( wp_unslash( $_GET['key'] ) );
	if ( ! hash_equals( $order->get_order_key(), $key ) ) return;

	// Valid order key — authenticate the session so the payment form shows
	if ( WC()->session && absint( WC()->session->get( 'order_awaiting_payment' ) ) !== $order_id ) {
		WC()->session->set( 'order_awaiting_payment', $order_id );
	}
}

add_filter( 'user_has_cap', 'diy_qq_grant_balance_pay_cap', 10, 3 );

function diy_qq_grant_balance_pay_cap( $allcaps, $caps, $args ) {
	if ( empty( $caps ) || ! in_array( 'pay_for_order', $caps, true ) ) return $allcaps;

	$order_id = isset( $args[2] ) ? absint( $args[2] ) : 0;
	if ( ! $order_id || empty( $_GET['key'] ) ) return $allcaps;

	$order = wc_get_order( $order_id );
	if ( ! $order ) return $allcaps;

	if (
		$order->get_meta( '_diy_balance_requested' ) &&
		! $order->get_meta( '_diy_balance_paid' ) &&
		hash_equals( $order->get_order_key(), sanitize_text_field( wp_unslash( $_GET['key'] ) ) )
	) {
		$allcaps['pay_for_order'] = true;
	}

	return $allcaps;
}

// ─────────────────────────────────────────────────────────────────────────────

add_filter( 'woocommerce_valid_order_statuses_for_payment', 'diy_qq_valid_statuses_for_payment', 10, 2 );

function diy_qq_valid_statuses_for_payment( $statuses, $order ) {
	$statuses[] = 'new-quote-request';
	$statuses[] = 'quote-sent';
	if ( $order && $order->get_meta( '_diy_balance_requested' ) && ! $order->get_meta( '_diy_balance_paid' ) ) {
		$statuses[] = 'processing';
	}
	return $statuses;
}

add_filter( 'wc_order_is_editable', 'diy_qq_order_is_editable', 10, 2 );

function diy_qq_order_is_editable( $is_editable, $order ) {
	if ( $order->has_status( [ 'new-quote-request', 'quote-sent' ] ) ) {
		return true;
	}
	return $is_editable;
}

add_filter( 'woocommerce_valid_order_statuses_for_payment_complete', 'diy_qq_valid_statuses_for_payment_complete', 10, 2 );

function diy_qq_valid_statuses_for_payment_complete( $statuses, $order ) {
	$statuses[] = 'new-quote-request';
	$statuses[] = 'quote-sent';
	if ( $order && $order->get_meta( '_diy_balance_requested' ) && ! $order->get_meta( '_diy_balance_paid' ) ) {
		$statuses[] = 'processing';
	}
	return $statuses;
}

add_filter( 'woocommerce_order_needs_payment', 'diy_qq_balance_needs_payment', 10, 2 );

function diy_qq_balance_needs_payment( $needs_payment, $order ) {
	if (
		$order->has_status( 'processing' )
		&& $order->get_meta( '_diy_balance_requested' )
		&& ! $order->get_meta( '_diy_balance_paid' )
		&& $order->get_total() > 0
	) {
		return true;
	}
	return $needs_payment;
}

add_action( 'woocommerce_payment_complete', 'diy_qq_mark_balance_paid' );
add_action( 'woocommerce_order_status_completed', 'diy_qq_mark_balance_paid' );

function diy_qq_mark_balance_paid( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( ! $order ) return;
	if ( $order->get_meta( '_diy_balance_requested' ) && ! $order->get_meta( '_diy_balance_paid' ) ) {
		$order->update_meta_data( '_diy_balance_paid', '1' );
		$order->save();
	}
}

add_action( 'admin_head', 'diy_qq_status_admin_styles' );

function diy_qq_status_admin_styles() {
	echo '<style>
		.order-status.status-new-quote-request,
		mark.order-status.status-new-quote-request {
			background: #67a640 !important;
			color: #fff !important;
		}
		.order-status.status-quote-sent,
		mark.order-status.status-quote-sent {
			background: #afd4f2 !important;
			color: #2271b1 !important;
		}
	</style>';
}

add_action( 'gform_after_submission_1', 'diy_qq_create_wc_order', 5, 2 );

function diy_qq_create_wc_order( $entry, $form ) {
	$cart_items = diy_qq_get_cart();
	if ( empty( $cart_items ) ) return;

	$first_name      = rgar( $entry, '3.3' );
	$last_name       = rgar( $entry, '3.6' );
	$email           = rgar( $entry, '5' );
	$phone           = rgar( $entry, '6' );
	$address         = rgar( $entry, '20.1' );
	$suburb          = rgar( $entry, '20.3' );
	$state           = rgar( $entry, '20.4' );
	$postcode        = rgar( $entry, '20.5' );
	$delivery_date   = rgar( $entry, '7' );
	$delivery_method = rgar( $entry, '12' );
	$delivery_time   = rgar( $entry, '13' );
	$additional_info = rgar( $entry, '16' );
	$how_found       = rgar( $entry, '19' );

	$install_values = [];
	foreach ( $entry as $key => $val ) {
		if ( strpos( (string) $key, '14.' ) === 0 && ! empty( $val ) ) {
			$install_values[] = $val;
		}
	}
	$install_quote = implode( ', ', $install_values );

	$order = wc_create_order();
	if ( is_wp_error( $order ) ) return;

	$order->set_created_via( 'DIY Floorboards Quick Quote' );
	$order->update_meta_data( '_wc_order_attribution_source_type', 'referral' );
	$order->update_meta_data( '_wc_order_attribution_utm_source', 'diy-quick-quote' );

	foreach ( $cart_items as $item ) {
		$product = wc_get_product( $item['product_id'] );
		if ( ! $product ) continue;

		$qty     = (int) $item['quantity'];
		$item_id = $order->add_product( $product, $qty );

		if ( $item_id ) {
			if ( ! empty( $item['area'] ) ) {
				wc_add_order_item_meta( $item_id, 'Area', $item['area'] . 'm²' );
			}
			if ( ! empty( $item['waste_tile_percent'] ) ) {
				wc_add_order_item_meta( $item_id, 'Wastage', $item['waste_tile_percent'] . '%' );
			}
			if ( ! empty( $item['covered_area'] ) ) {
				wc_add_order_item_meta( $item_id, 'Covers', $item['covered_area'] . 'm²' );
			}
		}
	}

	$order->set_billing_first_name( $first_name );
	$order->set_billing_last_name( $last_name );
	$order->set_billing_email( $email );
	$order->set_billing_phone( $phone );
	$order->set_billing_address_1( $address );
	$order->set_billing_city( $suburb );
	$order->set_billing_state( $state );
	$order->set_billing_postcode( $postcode );
	$order->set_billing_country( 'AU' );

	$order->set_shipping_first_name( $first_name );
	$order->set_shipping_last_name( $last_name );
	$order->set_shipping_address_1( $address );
	$order->set_shipping_city( $suburb );
	$order->set_shipping_state( $state );
	$order->set_shipping_postcode( $postcode );
	$order->set_shipping_country( 'AU' );

	$note_lines = [];
	if ( $delivery_date )   $note_lines[] = 'Preferred Delivery Date: ' . $delivery_date;
	if ( $delivery_method ) $note_lines[] = 'Delivery Method: ' . $delivery_method;
	if ( $delivery_time )   $note_lines[] = 'Delivery Timeframe: ' . $delivery_time;
	if ( $install_quote )   $note_lines[] = 'Installation Quote Required: ' . $install_quote;
	if ( $how_found )       $note_lines[] = 'How did you find us: ' . $how_found;
	if ( $additional_info ) $note_lines[] = 'Additional Info: ' . $additional_info;

	if ( ! empty( $note_lines ) ) {
		$order->add_order_note( implode( "\n", $note_lines ), false, false );
	}

	$order->update_meta_data( '_gf_entry_id', $entry['id'] );

	$is_pickup = in_array( $delivery_method, [
		'Warehouse Pickup (Capital City)',
		'Depot Pickup (Regional)',
	], true );

	if ( ! $is_pickup && $postcode ) {
		$zone  = diy_get_delivery_zone( trim( $postcode ) );
		$price = diy_price_for_zone( $zone );

		$shipping_item = new WC_Order_Item_Shipping();
		$shipping_item->set_method_title( 'Delivery' );
		$shipping_item->set_method_id( 'diy_delivery' );

		if ( $price !== null ) {
			$shipping_item->set_total( $price );
		} else {
			$shipping_item->set_total( 0 );
			$order->add_order_note( 'Delivery zone not found for postcode ' . $postcode . ' — transport cost to be quoted manually.', false, false );
		}

		$order->add_item( $shipping_item );
	}

	$order->calculate_totals();
	$order->set_status( 'wc-new-quote-request' );
	$order->save();
}

add_action( 'woocommerce_order_actions_end', 'diy_qq_send_quotation_button' );

function diy_qq_send_quotation_button( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( ! $order || ! $order->has_status( [ 'new-quote-request', 'quote-sent' ] ) ) return;
	$btn_label = $order->has_status( 'quote-sent' ) ? 'Resend Quotation to Customer' : 'Send Quotation to Customer';
	?>
	<li class="wide" style="margin-top:8px;">
		<button type="button" id="diy-send-quotation-btn"
			data-order-id="<?php echo esc_attr( $order_id ); ?>"
			data-nonce="<?php echo esc_attr( wp_create_nonce( 'diy_send_quotation_' . $order_id ) ); ?>"
			data-label="<?php echo esc_attr( $btn_label ); ?>"
			class="button button-primary"
			style="width:100%;background:#c6e1c6;border-color:#bbd9bb;color:#2c4700">
			<?php echo esc_html( $btn_label ); ?>
		</button>
		<span id="diy-send-quotation-msg" style="display:none;margin-top:6px;font-size:12px;"></span>
	</li>
	<script>
	(function($){
		$('#diy-send-quotation-btn').on('click', function(){
			var $btn = $(this);
			var $msg = $('#diy-send-quotation-msg');
			$btn.prop('disabled', true).text('Sending…');
			$msg.hide();

			$.post(ajaxurl, {
				action:   'diy_send_quotation',
				order_id: $btn.data('order-id'),
				nonce:    $btn.data('nonce'),
			}, function(res){
				if (res.success) {
					$msg.text(res.data.message).css('color','#3a7d44').show();
					if (res.data.reload) {
						setTimeout(function(){ location.reload(); }, 1200);
					} else {
						$btn.prop('disabled', false).text($btn.data('label'));
					}
				} else {
					$msg.text(res.data || 'Something went wrong.').css('color','#c0392b').show();
					$btn.prop('disabled', false).text($btn.data('label'));
				}
			});
		});
	})(jQuery);
	</script>
	<?php
}

add_action( 'wp_ajax_diy_send_quotation', 'diy_qq_send_quotation_ajax' );

function diy_qq_send_quotation_ajax() {
	$order_id = absint( isset( $_POST['order_id'] ) ? $_POST['order_id'] : 0 );

	if ( ! $order_id || ! check_ajax_referer( 'diy_send_quotation_' . $order_id, 'nonce', false ) ) {
		wp_send_json_error( 'Invalid request.' );
	}

	if ( ! current_user_can( 'edit_shop_orders' ) ) {
		wp_send_json_error( 'Permission denied.' );
	}

	$order = wc_get_order( $order_id );
	if ( ! $order ) {
		wp_send_json_error( 'Order not found.' );
	}

	do_action( 'woocommerce_before_resend_order_emails', $order, 'customer_invoice' );

	WC()->payment_gateways();
	WC()->shipping();
	WC()->mailer()->customer_invoice( $order );

	$order->add_order_note( __( 'Order details manually sent to customer.', 'woocommerce' ), false, true );

	if ( $order->has_status( 'new-quote-request' ) ) {
		$order->set_status( 'wc-quote-sent' );
		$order->save();
	}

	do_action( 'woocommerce_after_resend_order_email', $order, 'customer_invoice' );

	wp_send_json_success( [
		'message' => 'Quotation sent successfully.',
		'reload'  => true,
	] );
}

add_action( 'woocommerce_order_actions_end', 'diy_qq_deposit_buttons' );

function diy_qq_deposit_buttons( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( ! $order || ! $order->has_status( [ 'new-quote-request', 'quote-sent' ] ) ) return;

	$has_deposit = (bool) $order->get_meta( '_diy_deposit_applied' );
	$full_total  = $order->get_meta( '_diy_full_order_total' );
	$nonce       = wp_create_nonce( 'diy_set_deposit_' . $order_id );
	?>
	<li class="wide" style="margin-top:4px;">
		<?php if ( ! $has_deposit ) : ?>
		<p style="margin:0 0 4px;font-size:12px;font-weight:600;color:#555;">Set Deposit on Total:</p>
		<div style="display:flex;gap:4px;align-items:center;">
			<input type="number"
				id="diy-deposit-pct-input"
				min="1"
				max="100"
				step="1"
				placeholder="%"
				style="flex:1;height:30px;border:1px solid #ffc107;border-radius:3px;background:#fff3cd;color:#856404;font-size:12px;padding:0 6px;text-align:center;"
			>
			<button type="button"
				id="diy-set-deposit-btn"
				data-order-id="<?php echo esc_attr( $order_id ); ?>"
				data-nonce="<?php echo esc_attr( $nonce ); ?>"
				class="button"
				style="background:#fff3cd;border-color:#ffc107;color:#856404;font-size:12px;">
				Apply
			</button>
		</div>
		<?php else : ?>
		<button type="button" id="diy-restore-total-btn"
			data-order-id="<?php echo esc_attr( $order_id ); ?>"
			data-nonce="<?php echo esc_attr( wp_create_nonce( 'diy_restore_total_' . $order_id ) ); ?>"
			class="button"
			style="width:100%;background:#f8d7da;border-color:#f5c6cb;color:#721c24;">
			Restore Full Total (<?php echo wc_price( $full_total ); ?>)
		</button>
		<?php endif; ?>
		<span id="diy-deposit-msg" style="display:none;margin-top:6px;font-size:12px;"></span>
	</li>
	<script>
	(function($){
		$('#diy-set-deposit-btn').on('click', function(){
			var $btn = $(this);
			var pct  = parseInt( $('#diy-deposit-pct-input').val(), 10 );
			if ( ! pct || pct < 1 || pct > 100 ) {
				$('#diy-deposit-msg').text('Please enter a deposit percentage between 1 and 100.').css('color','#856404').show();
				return;
			}
			if ( ! confirm('Set ' + pct + '% deposit on this order?') ) return;
			$btn.prop('disabled', true).text('…');
			$('#diy-deposit-msg').hide();
			$.post(ajaxurl, {
				action:      'diy_set_deposit',
				order_id:    $btn.data('order-id'),
				nonce:       $btn.data('nonce'),
				deposit_pct: pct,
			}, function(res){
				if (res.success) {
					setTimeout(function(){ location.reload(); }, 800);
				} else {
					$('#diy-deposit-msg').text(res.data || 'Error.').css('color','#c0392b').show();
					$btn.prop('disabled', false).text('Apply');
				}
			});
		});

		$('#diy-restore-total-btn').on('click', function(){
			var $btn = $(this);
			$btn.prop('disabled', true).text('Restoring…');
			$.post(ajaxurl, {
				action:   'diy_restore_total',
				order_id: $btn.data('order-id'),
				nonce:    $btn.data('nonce'),
			}, function(res){
				if (res.success) {
					setTimeout(function(){ location.reload(); }, 800);
				} else {
					$('#diy-deposit-msg').text(res.data || 'Error.').css('color','#c0392b').show();
					$btn.prop('disabled', false).text('Restore Full Total');
				}
			});
		});
	})(jQuery);
	</script>
	<?php
}

add_action( 'wp_ajax_diy_set_deposit', 'diy_qq_set_deposit_ajax' );

function diy_qq_set_deposit_ajax() {
	$order_id = absint( $_POST['order_id'] ?? 0 );

	if ( ! $order_id || ! check_ajax_referer( 'diy_set_deposit_' . $order_id, 'nonce', false ) ) {
		wp_send_json_error( 'Invalid request.' );
	}
	if ( ! current_user_can( 'edit_shop_orders' ) ) {
		wp_send_json_error( 'Permission denied.' );
	}

	$order = wc_get_order( $order_id );
	if ( ! $order ) wp_send_json_error( 'Order not found.' );
	if ( $order->get_meta( '_diy_deposit_applied' ) ) wp_send_json_error( 'Deposit already applied.' );

	$full_total        = (float) $order->get_total();
	$shipping_total    = (float) $order->get_shipping_total();
	$products_subtotal = round( $full_total - $shipping_total, 2 );

	$deposit_pct    = absint( $_POST['deposit_pct'] ?? 30 );
	$deposit_pct    = max( 1, min( 99, $deposit_pct ) );
	$deposit_amount = round( $products_subtotal * $deposit_pct / 100, 2 );
	$balance        = round( $products_subtotal - $deposit_amount, 2 );

	$fee = new WC_Order_Item_Fee();
	$fee->set_name( sprintf( '%d%% Balance Due Before Shipment', 100 - $deposit_pct ) );
	$fee->set_amount( -$balance );
	$fee->set_total( -$balance );
	$fee->set_tax_status( 'none' );
	$order->add_item( $fee );

	$order->update_meta_data( '_diy_full_order_total', $full_total );
	$order->update_meta_data( '_diy_products_subtotal', $products_subtotal );
	$order->update_meta_data( '_diy_shipping_total', $shipping_total );
	$order->update_meta_data( '_diy_deposit_amount', $deposit_amount );
	$order->update_meta_data( '_diy_deposit_pct', $deposit_pct );
	$order->update_meta_data( '_diy_deposit_applied', '1' );
	$order->calculate_totals();
	$order->add_order_note( sprintf(
		'%d%% deposit applied. Deposit amount: %s. Full order total: %s.',
		$deposit_pct,
		wc_price( $order->get_total() ),
		wc_price( $full_total )
	), false, false );
	$order->save();

	wp_send_json_success();
}

add_action( 'wp_ajax_diy_restore_total', 'diy_qq_restore_total_ajax' );

function diy_qq_restore_total_ajax() {
	$order_id = absint( $_POST['order_id'] ?? 0 );

	if ( ! $order_id || ! check_ajax_referer( 'diy_restore_total_' . $order_id, 'nonce', false ) ) {
		wp_send_json_error( 'Invalid request.' );
	}
	if ( ! current_user_can( 'edit_shop_orders' ) ) {
		wp_send_json_error( 'Permission denied.' );
	}

	$order = wc_get_order( $order_id );
	if ( ! $order ) wp_send_json_error( 'Order not found.' );

	foreach ( $order->get_fees() as $fee_id => $fee ) {
		if ( strpos( $fee->get_name(), 'Balance Due Before Shipment' ) !== false ) {
			$order->remove_item( $fee_id );
		}
	}

	$order->delete_meta_data( '_diy_deposit_applied' );
	$order->delete_meta_data( '_diy_full_order_total' );
	$order->calculate_totals();
	$order->add_order_note( 'Full order total restored.', false, false );
	$order->save();

	wp_send_json_success();
}

add_action( 'woocommerce_order_actions_end', 'diy_qq_balance_button' );

function diy_qq_balance_button( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( ! $order ) return;
	if ( ! $order->has_status( 'processing' ) ) return;
	if ( ! $order->get_meta( '_diy_deposit_applied' ) ) return;
	if ( $order->get_meta( '_diy_balance_paid' ) ) return;

	$deposit_amount    = (float) $order->get_meta( '_diy_deposit_amount' );
	$full_total        = (float) $order->get_meta( '_diy_full_order_total' );
	$products_subtotal = (float) $order->get_meta( '_diy_products_subtotal' );
	$balance           = $products_subtotal
		? round( $products_subtotal - $deposit_amount, 2 )
		: round( $full_total - $deposit_amount, 2 );
	$already_requested = (bool) $order->get_meta( '_diy_balance_requested' );
	$btn_label         = $already_requested
		? 'Resend Balance Invoice (' . strip_tags( wc_price( $balance ) ) . ')'
		: 'Send Balance Invoice (' . strip_tags( wc_price( $balance ) ) . ')';
	?>
	<li class="wide" style="margin-top:8px;">
		<button type="button" id="diy-balance-invoice-btn"
			data-order-id="<?php echo esc_attr( $order_id ); ?>"
			data-nonce="<?php echo esc_attr( wp_create_nonce( 'diy_request_balance_' . $order_id ) ); ?>"
			data-label="<?php echo esc_attr( $btn_label ); ?>"
			class="button"
			style="width:100%;background:#d4edda;border-color:#c3e6cb;color:#155724;">
			<?php echo esc_html( $btn_label ); ?>
		</button>
		<span id="diy-balance-invoice-msg" style="display:none;margin-top:6px;font-size:12px;"></span>
	</li>
	<script>
	(function($){
		$('#diy-balance-invoice-btn').on('click', function(){
			var $btn = $(this);
			var $msg = $('#diy-balance-invoice-msg');
			if ( ! confirm('Send balance invoice to customer?') ) return;
			$btn.prop('disabled', true).text('Sending…');
			$msg.hide();
			$.post(ajaxurl, {
				action:   'diy_request_balance',
				order_id: $btn.data('order-id'),
				nonce:    $btn.data('nonce'),
			}, function(res){
				if (res.success) {
					$msg.text(res.data.message || 'Balance invoice sent.').css('color','#3a7d44').show();
					setTimeout(function(){ location.reload(); }, 1200);
				} else {
					$msg.text(res.data || 'Something went wrong.').css('color','#c0392b').show();
					$btn.prop('disabled', false).text($btn.data('label'));
				}
			});
		});
	})(jQuery);
	</script>
	<?php
}

add_action( 'wp_ajax_diy_request_balance', 'diy_qq_request_balance_ajax' );

function diy_qq_request_balance_ajax() {
	$order_id = absint( $_POST['order_id'] ?? 0 );

	if ( ! $order_id || ! check_ajax_referer( 'diy_request_balance_' . $order_id, 'nonce', false ) ) {
		wp_send_json_error( 'Invalid request.' );
	}
	if ( ! current_user_can( 'edit_shop_orders' ) ) {
		wp_send_json_error( 'Permission denied.' );
	}

	$order = wc_get_order( $order_id );
	if ( ! $order ) wp_send_json_error( 'Order not found.' );
	if ( ! $order->get_meta( '_diy_deposit_applied' ) ) wp_send_json_error( 'No deposit found on this order.' );

	$deposit_amount    = (float) $order->get_meta( '_diy_deposit_amount' );
	$full_total        = (float) $order->get_meta( '_diy_full_order_total' );
	$products_subtotal = (float) $order->get_meta( '_diy_products_subtotal' );
	$balance           = $products_subtotal
		? round( $products_subtotal - $deposit_amount, 2 )
		: round( $full_total - $deposit_amount, 2 );
	$already_requested = (bool) $order->get_meta( '_diy_balance_requested' );

	if ( ! $already_requested ) {
		foreach ( $order->get_fees() as $fee_id => $fee ) {
			if ( strpos( $fee->get_name(), 'Balance Due Before Shipment' ) !== false ) {
				$order->remove_item( $fee_id );
			}
		}

		$date_paid = $order->get_date_paid();
		$fee_name  = 'Deposit Received' . ( $date_paid ? ' (' . $date_paid->date_i18n( 'd M Y' ) . ')' : '' );

		$credit = new WC_Order_Item_Fee();
		$credit->set_name( $fee_name );
		$credit->set_amount( -$deposit_amount );
		$credit->set_total( -$deposit_amount );
		$credit->set_tax_status( 'none' );
		$order->add_item( $credit );

		// Zero out shipping on the balance invoice — it was already paid in the deposit
		$shipping_paid = (float) $order->get_meta( '_diy_shipping_total' ) ?: (float) $order->get_shipping_total();
		if ( $shipping_paid > 0 ) {
			$ship_credit = new WC_Order_Item_Fee();
			$ship_credit->set_name( 'Shipping (Paid in Deposit)' );
			$ship_credit->set_amount( -$shipping_paid );
			$ship_credit->set_total( -$shipping_paid );
			$ship_credit->set_tax_status( 'none' );
			$order->add_item( $ship_credit );
		}

		$order->update_meta_data( '_diy_balance_requested', '1' );
		$order->calculate_totals();
		$order->add_order_note( sprintf(
			'Balance invoice sent to customer. Deposit received: %s. Balance due: %s.',
			wc_price( $deposit_amount ),
			wc_price( $balance )
		), false, false );
		$order->save();
	} else {
		$order->add_order_note( sprintf(
			'Balance invoice resent to customer. Balance due: %s.',
			wc_price( $balance )
		), false, false );
		$order->save();
	}

	do_action( 'woocommerce_before_resend_order_emails', $order, 'customer_invoice' );
	WC()->payment_gateways();
	WC()->shipping();
	WC()->mailer()->customer_invoice( $order );
	do_action( 'woocommerce_after_resend_order_email', $order, 'customer_invoice' );

	wp_send_json_success( [ 'message' => 'Balance invoice sent successfully.' ] );
}

add_filter( 'woocommerce_get_formatted_order_total', 'diy_qq_orders_list_original_total', 10, 2 );

function diy_qq_orders_list_original_total( $formatted_total, $order ) {
	if ( ! is_admin() ) return $formatted_total;

	$screen = get_current_screen();
	if ( ! $screen ) return $formatted_total;

	$is_hpos_list   = 'woocommerce_page_wc-orders' === $screen->id && ! isset( $_GET['id'] );
	$is_legacy_list = 'edit-shop_order' === $screen->id;

	if ( ! $is_hpos_list && ! $is_legacy_list ) return $formatted_total;
	if ( ! $order->get_meta( '_diy_deposit_applied' ) ) return $formatted_total;

	$full_total = (float) $order->get_meta( '_diy_full_order_total' );
	if ( ! $full_total ) return $formatted_total;

	return wc_price( $full_total, [ 'currency' => $order->get_currency() ] );
}

add_filter( 'manage_woocommerce_page_wc-orders_columns', 'diy_qq_order_columns' );
add_filter( 'manage_edit-shop_order_columns',            'diy_qq_order_columns' );

function diy_qq_order_columns( $columns ) {
	$new = [];
	foreach ( $columns as $key => $label ) {
		$new[ $key ] = $label;
		if ( 'order_total' === $key ) {
			$new['diy_deposit_pct']  = 'Deposit';
			$new['diy_deposit_paid'] = 'Paid';
			$new['diy_balance_due']  = 'Balance';
		}
	}
	return $new;
}

add_action( 'manage_woocommerce_page_wc-orders_custom_column', 'diy_qq_order_column_content', 10, 2 );

function diy_qq_order_column_content( $column, $order ) {
	diy_qq_render_deposit_column( $column, $order );
}

add_action( 'manage_shop_order_posts_custom_column', 'diy_qq_order_column_content_legacy', 10, 2 );

function diy_qq_order_column_content_legacy( $column, $post_id ) {
	diy_qq_render_deposit_column( $column, wc_get_order( $post_id ) );
}

function diy_qq_render_deposit_column( $column, $order ) {
	if ( ! in_array( $column, [ 'diy_deposit_paid', 'diy_deposit_pct', 'diy_balance_due' ], true ) ) return;
	if ( ! $order ) return;

	$deposit_amount = (float) $order->get_meta( '_diy_deposit_amount' );
	$full_total     = (float) $order->get_meta( '_diy_full_order_total' );

	if ( ! $full_total ) {
		echo '—';
		return;
	}

	if ( ! $deposit_amount ) {
		foreach ( $order->get_fees() as $fee ) {
			if ( strpos( $fee->get_name(), 'Deposit Received' ) !== false ) {
				$deposit_amount = abs( (float) $fee->get_total() );
				break;
			}
			if ( strpos( $fee->get_name(), 'Balance Due Before Shipment' ) !== false ) {
				$deposit_amount = round( $full_total - abs( (float) $fee->get_total() ), 2 );
				break;
			}
		}
	}

	if ( ! $deposit_amount ) {
		echo '—';
		return;
	}

	$products_subtotal = (float) $order->get_meta( '_diy_products_subtotal' );
	$balance           = $products_subtotal
		? round( $products_subtotal - $deposit_amount, 2 )
		: round( $full_total - $deposit_amount, 2 );

	$balance_requested = (bool) $order->get_meta( '_diy_balance_requested' );
	$balance_paid      = (bool) $order->get_meta( '_diy_balance_paid' );
	$deposit_paid      = $order->is_paid();

	if ( 'diy_deposit_paid' === $column ) {
		if ( $balance_paid ) {
			echo wp_kses_post( wc_price( $full_total ) ) . ' <span style="color:#888;font-size:11px;">(full)</span>';
		} elseif ( $deposit_paid ) {
			echo wp_kses_post( wc_price( $deposit_amount ) );
		} else {
			echo '—';
		}
	} elseif ( 'diy_deposit_pct' === $column ) {
		$pct = (int) $order->get_meta( '_diy_deposit_pct' );
		if ( ! $pct && $full_total ) {
			$pct = (int) round( $deposit_amount / $full_total * 100 );
		}
		echo $pct ? esc_html( $pct . '%' ) : '—';
	} else {
		if ( $balance_paid ) {
			echo wp_kses_post( wc_price( 0 ) );
		} else {
			echo wp_kses_post( wc_price( $balance ) );
			$deposit_invoice_sent = ! $balance_requested && $order->has_status( 'quote-sent' );
			$balance_invoice_sent = $balance_requested && ! $balance_paid;
			if ( $deposit_invoice_sent || $balance_invoice_sent ) {
				echo ' <span style="color:#888;font-size:11px;">(invoice sent)</span>';
			}
		}
	}
}

add_action( 'woocommerce_email_before_order_table', function() { $GLOBALS['diy_in_wc_email'] = true; },  1 );
add_action( 'woocommerce_email_after_order_table',  function() { $GLOBALS['diy_in_wc_email'] = false; }, 999 );

add_filter( 'woocommerce_get_order_item_totals', 'diy_qq_rename_deposit_totals', 10, 2 );

function diy_qq_rename_deposit_totals( $total_rows, $order ) {
	if ( ! $order instanceof WC_Abstract_Order ) return $total_rows;
	if ( ! $order->get_meta( '_diy_deposit_applied' ) ) return $total_rows;

	$in_email = ! empty( $GLOBALS['diy_in_wc_email'] );

	if ( $order->get_meta( '_diy_balance_requested' ) ) {
		$balance_paid = (bool) $order->get_meta( '_diy_balance_paid' );
		$full_total   = (float) $order->get_meta( '_diy_full_order_total' );

		foreach ( $total_rows as $key => &$row ) {
			if ( 'order_total' === $key ) {
				if ( $in_email ) {
					$row['label'] = 'Total Remaining Balance:';
				} elseif ( $balance_paid ) {
					$row['label'] = 'Total Amount Paid:';
					if ( $full_total ) {
						$row['value'] = wc_price( $full_total, [ 'currency' => $order->get_currency() ] );
					}
				} else {
					$row['label'] = 'Remaining Balance:';
				}
			} elseif ( ! $in_email && 'subtotal' === $key ) {
				$row['label'] = 'Order Total:';
			} elseif ( ! $in_email &&
				in_array( strtolower( rtrim( $row['label'], ':' ) ), [ 'fees', 'fee' ], true )
			) {
				$row['label'] = 'Deposit Received:';
			}
		}
		unset( $row );
		return $total_rows;
	}

	$pct = (int) $order->get_meta( '_diy_deposit_pct' );
	if ( ! $pct ) {
		$dep_amt    = (float) $order->get_meta( '_diy_deposit_amount' );
		$full_total = (float) $order->get_meta( '_diy_full_order_total' );
		if ( $full_total && $dep_amt ) {
			$pct = (int) round( $dep_amt / $full_total * 100 );
		}
	}
	$pct_suffix      = $in_email && $pct ? " ({$pct}%)" : '';
	$total_row_label = ( $in_email && $order->is_paid() ) ? "Paid Deposit{$pct_suffix}:" : "Deposit{$pct_suffix}:";

	foreach ( $total_rows as $key => &$row ) {
		if ( 'order_total' === $key ) {
			$row['label'] = $total_row_label;
		} elseif ( 'subtotal' === $key ) {
			$row['label'] = 'Order Total:';
		} elseif (
			strpos( $key, 'fee_' ) === 0 ||
			in_array( strtolower( rtrim( $row['label'], ':' ) ), [ 'fees', 'fee' ], true ) ||
			strpos( $row['label'], 'Balance Due Before Shipment' ) !== false
		) {
			$row['label'] = 'Balance:';
		}
	}

	return $total_rows;
}

add_action( 'admin_footer', 'diy_qq_rename_admin_deposit_labels' );

function diy_qq_rename_admin_deposit_labels() {
	$screen = get_current_screen();
	if ( ! $screen ) return;
	if ( ! in_array( $screen->id, [ 'shop_order', 'woocommerce_page_wc-orders' ], true ) ) return;

	$order_id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : ( isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0 );
	if ( ! $order_id ) return;

	$order = wc_get_order( $order_id );
	if ( ! $order ) return;
	if ( ! $order->get_meta( '_diy_deposit_applied' ) ) return;

	if ( $order->get_meta( '_diy_balance_requested' ) ) {
		$balance_paid_flag  = (bool) $order->get_meta( '_diy_balance_paid' );
		$order_total_label  = $balance_paid_flag ? 'Total Amount Paid:' : 'Remaining Balance:';
		$full_total_html    = $balance_paid_flag
			? wc_price( (float) $order->get_meta( '_diy_full_order_total' ), [ 'currency' => $order->get_currency() ] )
			: '';
		?>
		<script>
		(function($){
			function diyRenameBalanceLabels() {
				$('table.wc-order-totals tr').each(function(){
					var $row   = $(this);
					var $label = $row.find('td.label');
					if ( ! $label.length ) return;
					var lower = $label.text().trim().toLowerCase().replace(/:$/, '');
					if ( lower === 'fees' || lower === 'fee' ) {
						$label.text('Deposit Received:');
					} else if ( lower === 'order total' ) {
						$label.text('<?php echo esc_js( $order_total_label ); ?>');
						<?php if ( $full_total_html ) : ?>
						$row.find('td.total').html(<?php echo wp_json_encode( $full_total_html ); ?>);
						<?php endif; ?>
					} else if ( lower === 'subtotal' ) {
						$label.text('Order Total:');
					}
				});
			}

			$(document).ready( diyRenameBalanceLabels );
			$(document.body).on( 'woocommerce_order_items_saved updated_line_items', diyRenameBalanceLabels );
		})(jQuery);
		</script>
		<?php
		return;
	}
	?>
	<script>
	(function($){
		function diyRenameDepositLabels() {
			$('table.wc-order-totals tr').each(function(){
				var $label = $(this).find('td.label');
				if ( ! $label.length ) return;
				var text = $label.text().trim();
				var lower = text.toLowerCase().replace(/:$/, '');
				if ( lower === 'fees' || lower === 'fee' || text.indexOf('Balance Due Before Shipment') !== -1 ) {
					$label.text('Balance:');
				} else if ( lower === 'order total' ) {
					$label.text('Deposit:');
				} else if ( lower === 'subtotal' ) {
					$label.text('Order Total:');
				}
			});
		}

		$(document).ready( diyRenameDepositLabels );
		$(document.body).on( 'woocommerce_order_items_saved updated_line_items', diyRenameDepositLabels );
	})(jQuery);
	</script>
	<?php
}

add_action( 'admin_footer', 'diy_qq_order_items_save_lock' );

function diy_qq_order_items_save_lock() {
	$screen = get_current_screen();
	if ( ! $screen ) return;
	if ( ! in_array( $screen->id, [ 'shop_order', 'woocommerce_page_wc-orders' ], true ) ) return;

	$order_id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : ( isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0 );
	if ( ! $order_id ) return;
	?>
	<script>
	(function($){
		var DIY_BTNS    = '#diy-send-quotation-btn, #diy-set-deposit-btn, #diy-restore-total-btn, #diy-balance-invoice-btn';
		var STORAGE_KEY = 'diy_pending_recalc_<?php echo esc_js( $order_id ); ?>';
		var diyLocked   = false;

		var LOCK_ACTIONS   = ['woocommerce_add_order_item', 'woocommerce_remove_order_item', 'woocommerce_add_order_fee', 'woocommerce_add_order_shipping'];
		var UNLOCK_ACTIONS = ['woocommerce_save_order_items', 'woocommerce_calc_line_taxes'];

		function diyGetAction( data ) {
			if ( ! data || typeof data !== 'string' ) return '';
			var m = data.match( /(?:^|&)action=([^&]+)/ );
			return m ? decodeURIComponent( m[1] ) : '';
		}

		function diyShowNotice() {
			if ( $('#diy-items-pending-notice').length ) return;
			var $notice = $('<li class="wide" id="diy-items-pending-notice" style="background:#fff3cd;border:1px solid #ffc107;border-radius:4px;padding:8px 10px;margin-bottom:8px;font-size:12px;color:#856404;list-style:none;">Click "Recalculate" before using these actions.</li>');
			var $first = $(DIY_BTNS).first().closest('li');
			if ( $first.length ) {
				$first.before( $notice );
			} else {
				$('div#woocommerce-order-actions .inside, .woocommerce-order-actions__wrapper').first().prepend( $notice );
			}
		}

		function diyLockActions() {
			if ( diyLocked ) return;
			diyLocked = true;
			try { sessionStorage.setItem( STORAGE_KEY, '1' ); } catch(e) {}
			$(DIY_BTNS).each(function(){
				$(this).data('diy-was-disabled', $(this).prop('disabled')).prop('disabled', true);
			});
			diyShowNotice();
		}

		function diyUnlockActions() {
			diyLocked = false;
			try { sessionStorage.removeItem( STORAGE_KEY ); } catch(e) {}
			$(DIY_BTNS).each(function(){
				$(this).prop('disabled', $(this).data('diy-was-disabled') || false);
			});
			$('#diy-items-pending-notice').remove();
		}

		// Restore lock state on page load.
		$(function(){
			try {
				if ( sessionStorage.getItem( STORAGE_KEY ) ) {
					diyLocked = false; // allow diyLockActions to run
					diyLockActions();
				}
			} catch(e) {}
		});

		// Intercept WooCommerce order-item AJAX calls — works regardless of DOM structure.
		$(document).on('ajaxComplete', function( event, jqxhr, settings ) {
			var action = diyGetAction( settings.data );
			if ( ! action ) return;
			if ( LOCK_ACTIONS.indexOf( action ) !== -1 ) {
				diyLockActions();
			} else if ( UNLOCK_ACTIONS.indexOf( action ) !== -1 ) {
				diyUnlockActions();
			}
		});

		// WC events as additional fallback.
		$(document.body).on('woocommerce_order_item_added', function(){ diyLockActions(); });
		$(document.body).on('woocommerce_order_items_saved woocommerce_order_items_reload', function(){ diyUnlockActions(); });

		// Quantity / price edits on existing items.
		$(document.body).on('change', '#order_line_items .quantity, #order_line_items [name^="line_total"], #order_line_items [name^="line_subtotal"]', function(){
			diyLockActions();
		});
	})(jQuery);
	</script>
	<?php
}

add_filter( 'wc_order_attribution_origin_formatted_source', 'diy_qq_attribution_formatted_source', 10, 2 );

function diy_qq_attribution_formatted_source( $formatted, $source ) {
	if ( 'diy-quick-quote' === $source ) {
		return 'DIY Floorboards Quick Quote';
	}
	return $formatted;
}

add_filter( 'wc_order_attribution_origin_label', 'diy_qq_attribution_label', 10, 3 );

function diy_qq_attribution_label( $label, $source_type, $source ) {
	if ( 'diy-quick-quote' === $source ) {
		return '';
	}
	return $label;
}
