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

add_filter( 'woocommerce_valid_order_statuses_for_payment', 'diy_qq_valid_statuses_for_payment', 10, 2 );

function diy_qq_valid_statuses_for_payment( $statuses, $order ) {
	$statuses[] = 'new-quote-request';
	$statuses[] = 'quote-sent';
	return $statuses;
}

add_filter( 'wc_order_is_editable', 'diy_qq_order_is_editable', 10, 2 );

function diy_qq_order_is_editable( $is_editable, $order ) {
	if ( $order->has_status( [ 'new-quote-request', 'quote-sent' ] ) ) {
		return true;
	}
	return $is_editable;
}

add_action( 'woocommerce_after_resend_order_email', 'diy_qq_status_on_invoice_sent', 10, 2 );

function diy_qq_status_on_invoice_sent( $order, $type ) {
	if ( 'customer_invoice' === $type && $order->has_status( 'new-quote-request' ) ) {
		$order->set_status( 'wc-quote-sent' );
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
	$address         = rgar( $entry, '10' );
	$suburb          = rgar( $entry, '9' );
	$postcode        = rgar( $entry, '11' );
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
	$order->set_billing_postcode( $postcode );
	$order->set_billing_country( 'AU' );

	$order->set_shipping_first_name( $first_name );
	$order->set_shipping_last_name( $last_name );
	$order->set_shipping_address_1( $address );
	$order->set_shipping_city( $suburb );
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

	do_action( 'woocommerce_after_resend_order_email', $order, 'customer_invoice' );

	$new_status = wc_get_order( $order_id )->get_status();

	wp_send_json_success( [
		'message' => 'Quotation sent successfully.',
		'reload'  => true,
	] );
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
