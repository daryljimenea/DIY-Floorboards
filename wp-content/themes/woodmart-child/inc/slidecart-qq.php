<?php
defined( 'ABSPATH' ) || exit;

function diy_qq_get_cart() {
	if ( ! function_exists( 'WC' ) || ! WC()->session ) return [];
	return (array) WC()->session->get( 'diy_qq_cart', [] );
}

function diy_qq_set_cart( array $cart ) {
	if ( ! function_exists( 'WC' ) || ! WC()->session ) return;
	WC()->session->set( 'diy_qq_cart', $cart );
}

function diy_qq_count() {
	return (int) array_sum( array_column( diy_qq_get_cart(), 'quantity' ) );
}

function diy_qq_is_empty() {
	return diy_qq_count() === 0;
}

function diy_qq_empty_cart() {
	diy_qq_set_cart( [] );
}

function diy_qq_add_item( $product_id, $qty, array $meta = [] ) {
	$cart = diy_qq_get_cart();
	$key  = md5( $product_id . serialize( $meta ) );

	if ( isset( $cart[ $key ] ) ) {
		$cart[ $key ]['quantity'] += (int) $qty;
	} else {
		$cart[ $key ] = array_merge( [
			'product_id' => (int) $product_id,
			'quantity'   => (int) $qty,
		], $meta );
	}

	diy_qq_set_cart( $cart );
	return $key;
}

function diy_qq_remove_item( $key ) {
	$cart = diy_qq_get_cart();
	unset( $cart[ $key ] );
	diy_qq_set_cart( $cart );
}

add_action( 'wp_ajax_diy_qq_add',        'diy_ajax_qq_add' );
add_action( 'wp_ajax_nopriv_diy_qq_add', 'diy_ajax_qq_add' );

function diy_ajax_qq_add() {
	check_ajax_referer( 'diy_qq_nonce', 'nonce' );

	$product_id = (int) ( $_POST['product_id'] ?? 0 );
	$qty        = max( 1, (int) ( $_POST['quantity'] ?? 1 ) );

	if ( ! $product_id ) wp_send_json_error( 'Missing product_id.' );

	$product = wc_get_product( $product_id );
	if ( ! $product ) wp_send_json_error( 'Product not found.' );

	$meta = [];
	if ( ! empty( $_POST['area'] ) )               $meta['area']               = sanitize_text_field( $_POST['area'] );
	if ( ! empty( $_POST['waste_tile_percent'] ) )  $meta['waste_tile_percent'] = sanitize_text_field( $_POST['waste_tile_percent'] );
	if ( ! empty( $_POST['covered_area'] ) )        $meta['covered_area']       = sanitize_text_field( $_POST['covered_area'] );

	$key = diy_qq_add_item( $product_id, $qty, $meta );

	WC()->session->set_customer_session_cookie( true );
	WC()->session->save_data();

	wp_send_json_success( [
		'key'       => $key,
		'count'     => diy_qq_count(),
		'fragments' => diy_qq_build_fragments(),
	] );
}

add_action( 'wp_ajax_diy_qq_update_qty',        'diy_ajax_qq_update_qty' );
add_action( 'wp_ajax_nopriv_diy_qq_update_qty', 'diy_ajax_qq_update_qty' );

function diy_ajax_qq_update_qty() {
	check_ajax_referer( 'diy_qq_nonce', 'nonce' );

	$key = sanitize_text_field( $_POST['cart_item_key'] ?? '' );
	$qty = max( 1, (int) ( $_POST['quantity'] ?? 1 ) );

	if ( ! $key ) wp_send_json_error( 'Missing cart_item_key.' );

	$cart = diy_qq_get_cart();
	if ( ! isset( $cart[ $key ] ) ) wp_send_json_error( 'Item not found.' );

	$old_qty = (int) $cart[ $key ]['quantity'];
	if ( $old_qty > 0 && isset( $cart[ $key ]['covered_area'] ) && $cart[ $key ]['covered_area'] !== '' ) {
		$m_per_box                    = (float) $cart[ $key ]['covered_area'] / $old_qty;
		$cart[ $key ]['covered_area'] = round( $m_per_box * $qty, 3 );
	}

	$cart[ $key ]['quantity'] = $qty;
	diy_qq_set_cart( $cart );
	WC()->session->set_customer_session_cookie( true );
	WC()->session->save_data();

	wp_send_json_success( [
		'count'     => diy_qq_count(),
		'fragments' => diy_qq_build_fragments(),
	] );
}

function diy_qq_build_fragments() {
	$count = diy_qq_count();
	ob_start();
	diy_render_qq_mini_cart();
	$html = ob_get_clean();
	return [
		'.diy-qq-mini-cart-content' => $html,
		'.diy-qq-count'             => '<span class="diy-qq-count' . ( $count > 0 ? ' has-items' : '' ) . '">' . $count . '</span>',
	];
}

function diy_render_qq_mini_cart() {
	$cart = diy_qq_get_cart();
	?>
	<div class="diy-qq-mini-cart-content">
	<?php if ( empty( $cart ) ) : ?>
		<p class="woocommerce-mini-cart__empty-message"><?php esc_html_e( 'No products in the cart.', 'woocommerce' ); ?></p>
	<?php else : ?>
		<ul class="woocommerce-mini-cart cart_list product_list_widget">
		<?php foreach ( $cart as $item ) :
			$product = wc_get_product( $item['product_id'] );
			if ( ! $product ) continue;
		?>
			<li class="woocommerce-mini-cart-item mini_cart_item">
				<a href="<?php echo esc_url( $product->get_permalink() ); ?>">
					<?php echo $product->get_image( [ 40, 40 ] ); // phpcs:ignore ?>
				</a>
				<a href="<?php echo esc_url( $product->get_permalink() ); ?>">
					<?php echo esc_html( $product->get_name() ); ?> - <span style="color:#2e7d32;"><?php echo (int) $item['quantity']; ?> box<?php echo ( (int) $item['quantity'] !== 1 ) ? 'es' : ''; ?></span>
				</a>
			</li>
		<?php endforeach; ?>
		</ul>
	<?php endif; ?>
		<p class="woocommerce-mini-cart__buttons buttons">
			<a href="<?php echo esc_url( home_url( '/quick-quote/' ) ); ?>" class="button btn-cart wc-forward">View Quick Quote</a>
		</p>
	</div>
	<?php
}

add_action( 'wp_ajax_diy_qq_clear_cart',        'diy_ajax_qq_clear_cart' );
add_action( 'wp_ajax_nopriv_diy_qq_clear_cart', 'diy_ajax_qq_clear_cart' );

function diy_ajax_qq_clear_cart() {
	check_ajax_referer( 'diy_qq_nonce', 'nonce' );
	diy_qq_empty_cart();
	wp_send_json_success( [ 'fragments' => diy_qq_build_fragments() ] );
}

add_action( 'wp_footer', 'diy_render_qq_cart_side' );

function diy_render_qq_cart_side() {
	?>
	<div class="diy-qq-cart-side wd-side-hidden wd-right" role="complementary" aria-label="<?php esc_attr_e( 'Quick Quote cart', 'woodmart' ); ?>">
		<div class="wd-heading">
			<span class="title"><?php esc_html_e( 'Quick Quote', 'woodmart' ); ?></span>
			<div class="diy-slide-heading-actions">
				<a href="#" class="close-diy-qq-side wd-action-btn wd-style-text wd-cross-icon" rel="nofollow"><?php esc_html_e( 'Close', 'woodmart' ); ?></a>
			</div>
		</div>
		<?php diy_render_qq_mini_cart(); ?>
		<div class="minicart-footer text-center" style="padding: 12px 20px; border-top: 1px solid #eee;">
			<a href="#" class="diy-clear-link diy-qq-clear-btn"><?php esc_html_e( 'Clear Quick Quote', 'woodmart' ); ?></a>
		</div>
	</div>
	<div class="diy-qq-overlay"></div>
	<?php
}

add_action( 'wp_enqueue_scripts', 'diy_enqueue_qq_cart_side_ui' );

function diy_enqueue_qq_cart_side_ui() {
	$count = diy_qq_count();

	wp_add_inline_style( 'child-style', '
		.diy-qq-header-cart { cursor: pointer; }
		.diy-qq-header-cart a { text-decoration: none; }
		.diy-qq-count {
			position: absolute;
			top: -6px; right: -6px;
			min-width: 18px; height: 18px;
			background: #2d5064;
			color: #fff;
			border-radius: 50%;
			font-size: 11px;
			font-weight: 700;
			line-height: 18px;
			text-align: center;
			padding: 0 3px;
			display: none;
		}
		.diy-qq-count.has-items { display: block; }
		.diy-qq-cart-side {
			z-index: 10000 !important;
			background: #fff;
			box-shadow: -4px 0 24px rgba(0,0,0,0.15);
			display: flex !important;
			flex-direction: column;
		}
		.diy-slide-heading-actions {
			display: flex;
			align-items: center;
			gap: 14px;
		}
		.diy-clear-link {
			font-size: 12px;
			font-weight: 500;
			color: #c0392b;
			text-decoration: none;
			opacity: 0.8;
			transition: opacity 0.15s;
		}
		.diy-clear-link:hover { opacity: 1; text-decoration: underline; }
		.diy-qq-cart-side .wd-heading {
			display: flex;
			justify-content: space-between;
			align-items: center;
			padding: 16px 20px;
			border-bottom: 1px solid #eee;
			font-size: 16px;
			font-weight: 600;
			flex-shrink: 0;
		}
		.diy-qq-cart-side .close-diy-qq-side {
			color: #999;
			font-size: 13px;
			text-decoration: none;
		}
		.diy-qq-cart-side .close-diy-qq-side:hover { color: #333; }
		.diy-qq-cart-side .diy-qq-mini-cart-content {
			flex: 1;
			overflow-y: auto;
			padding: 16px 20px;
		}
		.diy-qq-cart-side .woocommerce-mini-cart__buttons {
			padding: 16px 20px;
			border-top: 1px solid #eee;
			margin: 0;
		}
		.diy-qq-cart-side .woocommerce-mini-cart__buttons .button {
			display: block;
			width: 100%;
			text-align: center;
		}
		.diy-qq-cart-side .woocommerce-mini-cart {
			margin: 0;
			padding: 0;
			list-style: none;
		}
		.diy-qq-cart-side .mini_cart_item {
			display: flex;
			align-items: center;
			gap: 10px;
			padding: 10px 0;
			border-bottom: 1px solid #f0f0f0;
		}
		.diy-qq-cart-side .mini_cart_item:last-child { border-bottom: none; }
		.diy-qq-cart-side .mini_cart_item img { width: 40px; height: 40px; object-fit: cover; border-radius: 3px; }
		.diy-qq-overlay {
			display: none;
			position: fixed;
			inset: 0;
			background: rgba(0,0,0,0.45);
			z-index: 9999;
		}
	' );

	wp_register_script( 'diy-qq-cart-side', false, [ 'jquery' ], null, true );
	wp_enqueue_script( 'diy-qq-cart-side' );

	wp_localize_script( 'diy-qq-cart-side', 'diyQQSide', [
		'count'   => $count,
		'ajaxUrl' => admin_url( 'admin-ajax.php' ),
		'nonce'   => wp_create_nonce( 'diy_qq_nonce' ),
	] );

	wp_add_inline_script( 'diy-qq-cart-side', "
(function($){

	\$(document).on('click', '.diy-qq-cart-opener', function(e){
		e.preventDefault();
		\$('.diy-wc-cart-side').removeClass('wd-opened');
		\$('.diy-qq-cart-side').addClass('wd-opened');
		\$('.diy-qq-overlay').fadeIn(200);
	});

	\$(document).on('click', '.close-diy-qq-side, .close-diy-wc-side, .diy-qq-overlay', function(e){
		e.preventDefault();
		\$('.diy-qq-cart-side, .diy-wc-cart-side').removeClass('wd-opened');
		\$('.diy-qq-overlay').fadeOut(200);
	});

	\$(document).on('click', '.diy-qq-clear-btn', function(e){
		e.preventDefault();
		\$.post(diyQQSide.ajaxUrl, {
			action: 'diy_qq_clear_cart',
			nonce:  diyQQSide.nonce,
		}, function(res){
			if (res.success && res.data.fragments && window.diyQQApplyFragments) {
				window.diyQQApplyFragments(res.data.fragments);
			}
		});
	});

	window.diyQQApplyFragments = function(fragments) {
		if ( ! fragments ) return;
		\$.each(fragments, function(selector, html) {
			if ( typeof selector === 'string' && selector.charAt(0) === '.' ) {
				\$(selector).replaceWith(html);
			}
		});
	};

})(jQuery);
" );
}
