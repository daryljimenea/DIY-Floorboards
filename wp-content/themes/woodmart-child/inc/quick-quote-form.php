<?php
defined( 'ABSPATH' ) || exit;

add_action( 'init', 'diy_ensure_gf_cart_field' );

function diy_ensure_gf_cart_field() {
	if ( ! class_exists( 'GFAPI' ) ) return;

	$form = GFAPI::get_form( 1 );
	if ( ! $form ) return;

	foreach ( $form['fields'] as $field ) {
		if ( isset( $field->inputName ) && 'diy_cart_items' === $field->inputName ) {
			return;
		}
	}

	$max_id = max( array_map( fn( $f ) => (int) $f->id, $form['fields'] ) );

	$new_field = GF_Fields::create( [
		'type'              => 'hidden',
		'id'                => $max_id + 1,
		'formId'            => 1,
		'label'             => 'Cart Items',
		'adminLabel'        => 'Cart Items (auto-populated)',
		'allowsPrepopulate' => true,
		'inputName'         => 'diy_cart_items',
		'defaultValue'      => '',
	] );

	$form['fields'][] = $new_field;
	GFAPI::update_form( $form );
}

add_filter( 'gform_pre_render_1', 'diy_inject_cart_into_gf' );

function diy_inject_cart_into_gf( $form ) {
	$summary = diy_cart_items_summary();

	foreach ( $form['fields'] as &$field ) {
		if ( isset( $field->inputName ) && 'diy_cart_items' === $field->inputName ) {
			$field->defaultValue = $summary;
			break;
		}
	}

	return $form;
}

add_action( 'wp_ajax_diy_remove_cart_item',        'diy_ajax_remove_cart_item' );
add_action( 'wp_ajax_nopriv_diy_remove_cart_item', 'diy_ajax_remove_cart_item' );

function diy_ajax_remove_cart_item() {
	check_ajax_referer( 'diy_qq_nonce', 'nonce' );

	$key = sanitize_text_field( isset( $_POST['cart_item_key'] ) ? $_POST['cart_item_key'] : '' );

	if ( ! $key ) {
		wp_send_json_error( 'Missing cart item key.' );
	}

	diy_qq_remove_item( $key );

	wp_send_json_success( [
		'cart_empty' => diy_qq_is_empty(),
		'summary'    => diy_cart_items_summary(),
		'fragments'  => diy_qq_build_fragments(),
	] );
}

add_action( 'wp_enqueue_scripts', 'diy_enqueue_qq_remove_script' );

function diy_enqueue_qq_remove_script() {
	if ( ! is_page( 'quick-quote' ) ) return;

	wp_register_script( 'diy-qq-remove', false, [ 'jquery' ], null, true );
	wp_enqueue_script( 'diy-qq-remove' );

	wp_localize_script( 'diy-qq-remove', 'diyQQRemove', [
		'ajaxUrl' => admin_url( 'admin-ajax.php' ),
		'nonce'   => wp_create_nonce( 'diy_qq_nonce' ),
	] );

	wp_add_inline_script( 'diy-qq-remove', "
(function($){

	$(document).on('change', '.diy-qq-qty-input', function(){
		var \$input   = \$(this);
		var newQty   = Math.max(1, parseInt(\$input.val()) || 1);
		\$input.val(newQty);

		var mPerBox  = parseFloat(\$input.data('m-per-box')) || 0;
		var waste    = \$input.data('waste');
		var area     = \$input.data('area');
		var cartKey  = \$input.data('cart-key');
		var boxes    = newQty === 1 ? 'box' : 'boxes';
		var \$details = \$input.closest('tr').find('.diy-qq-details');

		var html = '';
		if (area) {
			html += newQty + ' ' + boxes + ' of this product will cover ' + area + 'm²';
			if (waste) html += ' including ' + waste + '% wastage';
			if (mPerBox) {
				var newCovered = (newQty * mPerBox).toFixed(3);
				html += '<br><small><strong>Note:</strong> ' + newQty + ' ' + boxes + ' = ' + newCovered + 'm²</small>';
			}
		} else {
			html = newQty + ' ' + boxes;
		}
		\$details.html(html);

		$.post(diyQQRemove.ajaxUrl, {
			action:        'diy_qq_update_qty',
			cart_item_key: cartKey,
			quantity:      newQty,
			nonce:         diyQQRemove.nonce,
		}, function(res){
			if (res.success && res.data.fragments && window.diyQQApplyFragments) {
				window.diyQQApplyFragments(res.data.fragments);
			}
		});
	});

	$(document).on('click', '.diy-qq-remove-btn', function(e){
		e.preventDefault();
		var \$btn  = $(this);
		var \$row  = \$btn.closest('tr');
		var key   = \$btn.data('cart-key');

		\$btn.prop('disabled', true).text('…');

		$.post(diyQQRemove.ajaxUrl, {
			action:        'diy_remove_cart_item',
			cart_item_key: key,
			nonce:         diyQQRemove.nonce,
		}, function(res){
			if(!res.success){ \$btn.prop('disabled',false).text('×'); return; }

			\$row.fadeOut(250, function(){
				\$(this).remove();

				if(res.data.cart_empty){
					\$('.diy-qq-table').replaceWith('<p class=\"diy-qq-empty\">Your cart is empty.</p>');
					\$('.diy-qq-summary h2').text('Your Quote Items');
				}

				\$('input[name^=\"input_\"]').filter(function(){
					return \$(this).val().indexOf('boxes') !== -1 || \$(this).attr('id') === 'diy_cart_items';
				}).val(res.data.summary);

				if (res.data.fragments && window.diyQQApplyFragments) {
					window.diyQQApplyFragments(res.data.fragments);
				}
			});

			\$(document.body).trigger('wc_fragment_refresh');
		});
	});
})(jQuery);
" );
}

add_filter( 'gform_notification_1', 'diy_inject_cart_into_email', 10, 3 );

function diy_inject_cart_into_email( $notification, $form, $entry ) {
	$raw = rgar( $entry, '17' );

	$font = 'font-family:Arial,Helvetica,sans-serif;';
	$hd   = 'rgba(45, 80, 100, 1)';

	if ( ! empty( $raw ) ) {
		$lines      = array_filter( array_map( 'trim', explode( "\n", $raw ) ) );
		$rows       = '';
		$subtotal   = 0.0;
		$has_prices = false;

		foreach ( $lines as $line ) {
			$parts        = preg_split( '/\s+—\s+/', $line, 2 );
			$product_text = isset( $parts[0] ) ? trim( $parts[0] ) : '';
			$details_text = isset( $parts[1] ) ? trim( $parts[1] ) : '';

			// Look up price via the SKU in brackets at the end of the product text.
			$price_html = '';
			if ( function_exists( 'wc_get_product_id_by_sku' ) && preg_match( '/\[([^\]]+)\]$/', $product_text, $sm ) ) {
				$product_id = wc_get_product_id_by_sku( $sm[1] );
				if ( $product_id ) {
					$product_obj = wc_get_product( $product_id );
					if ( $product_obj ) {
						$qty = 1;
						if ( preg_match( '/^(\d+)\s+box/i', $details_text, $qm ) ) {
							$qty = max( 1, (int) $qm[1] );
						}
						$line_total  = round( (float) $product_obj->get_price() * $qty, 2 );
						$subtotal   += $line_total;
						$price_html  = '$' . number_format( $line_total, 2 );
						$has_prices  = true;
					}
				}
			}

			$rows .= '<tr>'
				. '<td style="' . $font . 'font-size:13px;padding:12px 16px;border-bottom:1px solid #ececec;color:#333;vertical-align:top;">' . esc_html( $product_text ) . '</td>'
				. '<td style="' . $font . 'font-size:13px;padding:12px 16px;border-bottom:1px solid #ececec;color:#555;vertical-align:top;">' . esc_html( $details_text ) . '</td>'
				. '<td style="' . $font . 'font-size:13px;padding:12px 16px;border-bottom:1px solid #ececec;color:#333;vertical-align:top;text-align:right;white-space:nowrap;">' . esc_html( $price_html ) . '</td>'
				. '</tr>';
		}

		if ( $has_prices ) {
			$rows .= '<tr>'
				. '<td colspan="2" style="' . $font . 'font-size:12px;padding:10px 16px;color:#888;text-align:right;font-weight:600;border-top:1px solid #ececec;">Subtotal</td>'
				. '<td style="' . $font . 'font-size:13px;padding:10px 16px;color:#333;text-align:right;font-weight:600;white-space:nowrap;border-top:1px solid #ececec;">$' . number_format( $subtotal, 2 ) . '</td>'
				. '</tr>';
		}

		$table = '<table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;border:1px solid #ececec;">'
			. '<thead><tr style="background:' . $hd . ';">'
			. '<th style="' . $font . 'font-size:12px;font-weight:600;color:#fff;padding:10px 16px;text-align:left;">Product</th>'
			. '<th style="' . $font . 'font-size:12px;font-weight:600;color:#fff;padding:10px 16px;text-align:left;">Details</th>'
			. '<th style="' . $font . 'font-size:12px;font-weight:600;color:#fff;padding:10px 16px;text-align:right;">Price</th>'
			. '</tr></thead>'
			. '<tbody>' . $rows . '</tbody>'
			. '</table>';

		$notification['message'] = str_replace( '{Cart Items:17}', $table, $notification['message'] );
	} else {
		$notification['message'] = str_replace( '{Cart Items:17}', '<p style="' . $font . 'font-size:13px;color:#888;margin:0;">No items.</p>', $notification['message'] );
	}

	$notification['message_format']    = 'html';
	$notification['disableAutoformat'] = true;
	return $notification;
}

add_action( 'gform_after_submission_1', 'diy_qq_after_submission', 10, 2 );

function diy_qq_after_submission( $entry, $form ) {
	diy_qq_empty_cart();
}

add_filter( 'gform_confirmation_1', 'diy_qq_confirmation', 10, 4 );

function diy_qq_confirmation( $confirmation, $form, $entry, $ajax ) {
	return [ 'redirect' => home_url( '/quick-quote-thank-you/' ) ];
}

function diy_cart_items_summary() {
	$cart = diy_qq_get_cart();
	if ( empty( $cart ) ) return '';

	$lines = [];

	foreach ( $cart as $item ) {
		$product = wc_get_product( $item['product_id'] );
		if ( ! $product ) continue;
		$name    = $product->get_name();
		$qty     = (int) $item['quantity'];
		$area    = $item['area']               ?? '';
		$waste   = $item['waste_tile_percent'] ?? '';
		$covered = $item['covered_area']       ?? '';
		$sku     = $product->get_sku();

		$line = $name;
		if ( $sku )     $line .= ' [' . $sku . ']';
		$line .= ' — ' . $qty . ' box' . ( 1 !== $qty ? 'es' : '' );
		if ( $area )    $line .= ', Area: ' . $area . 'm²';
		if ( $waste )   $line .= ' (incl. ' . $waste . '% wastage)';
		if ( $covered ) $line .= ', Covers: ' . $covered . 'm²';

		$lines[] = $line;
	}

	return implode( "\n", $lines );
}
