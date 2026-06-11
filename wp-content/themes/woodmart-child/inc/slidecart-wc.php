<?php
defined( 'ABSPATH' ) || exit;

add_action( 'wp_ajax_diy_wc_clear_cart',        'diy_ajax_wc_clear_cart' );
add_action( 'wp_ajax_nopriv_diy_wc_clear_cart', 'diy_ajax_wc_clear_cart' );

function diy_ajax_wc_clear_cart() {
	check_ajax_referer( 'diy_wc_clear_nonce', 'nonce' );
	WC()->cart->empty_cart();

	ob_start();
	woocommerce_mini_cart();
	$mini_cart = ob_get_clean();

	wp_send_json_success( [
		'fragments' => [
			'div.widget_shopping_cart_content' => '<div class="widget_shopping_cart_content">' . $mini_cart . '</div>',
		],
	] );
}

/* add_action( 'wp_loaded', 'diy_override_wc_mini_cart_buttons' );

function diy_override_wc_mini_cart_buttons() {
	remove_action( 'woocommerce_widget_shopping_cart_buttons', 'woocommerce_widget_shopping_cart_button_view_cart', 10 );
	add_action( 'woocommerce_widget_shopping_cart_buttons', function () {
		echo '<a href="' . esc_url( wc_get_cart_url() ) . '" class="button wc-forward">' . esc_html__( 'View Shopping Cart', 'woocommerce' ) . '</a>';
	}, 10 );

	if ( class_exists( 'YITH_YWRAQ_Frontend' ) ) {
		$yith = YITH_YWRAQ_Frontend::get_instance();
		foreach ( [ 'add_button_on_widget_cart', 'show_view_request_list_link', 'show_request_a_quote_button_in_cart_widget' ] as $method ) {
			remove_action( 'woocommerce_widget_shopping_cart_buttons', [ $yith, $method ] );
		}
	}
} */

add_action( 'wp_footer', 'diy_render_wc_cart_side' );

function diy_render_wc_cart_side() {
	if ( ! function_exists( 'woocommerce_mini_cart' ) ) return;
	?>
	<div class="diy-wc-cart-side wd-side-hidden wd-right"
		role="complementary"
		aria-label="<?php esc_attr_e( 'Shopping Cart', 'woocommerce' ); ?>">

		<div class="diy-wc-cart-header">
			<span class="diy-wc-cart-title"><?php esc_html_e( 'Shopping Cart', 'woocommerce' ); ?></span>
			<a href="#" class="close-diy-wc-side" rel="nofollow" aria-label="Close">&#10005;</a>
		</div>

		<div class="diy-wc-cart-body">
			<div class="widget_shopping_cart_content">
				<?php woocommerce_mini_cart(); ?>
			</div>
		</div>

		<div class="minicart-footer text-center" style="padding: 12px 20px; border-top: 1px solid #eee;">
			<a href="#" class="diy-wc-clear-btn diy-clear-link"><?php esc_html_e( 'Clear Cart', 'woocommerce' ); ?></a>
		</div>
	</div>
	<?php
}

add_action( 'wp_enqueue_scripts', 'diy_enqueue_wc_cart_side_ui' );

function diy_enqueue_wc_cart_side_ui() {
	wp_add_inline_style( 'child-style', '
		.diy-wc-cart-side {
			z-index: 10001 !important;
			background: #fff;
			box-shadow: -4px 0 24px rgba(0,0,0,0.18);
			display: flex !important;
			flex-direction: column;
		}
		.diy-wc-cart-header {
			display: flex;
			justify-content: space-between;
			align-items: center;
			padding: 16px 20px;
			background: #1a2e3b;
			flex-shrink: 0;
		}
		.diy-wc-cart-title {
			font-size: 16px;
			font-weight: 600;
			color: #fff;
			letter-spacing: 0.02em;
		}
		.close-diy-wc-side {
			color: rgba(255,255,255,0.7);
			font-size: 16px;
			line-height: 1;
			text-decoration: none;
			transition: color 0.15s;
		}
		.close-diy-wc-side:hover { color: #fff; }
		.diy-wc-cart-body {
			flex: 1;
			overflow-y: auto;
			display: flex;
			flex-direction: column;
		}
		.diy-wc-cart-body .widget_shopping_cart_content {
			flex: 1;
			display: flex;
			flex-direction: column;
		}
		.diy-wc-cart-body .woocommerce-mini-cart {
			flex: 1;
			padding: 12px 20px;
			margin: 0;
			list-style: none;
		}
		.diy-wc-cart-body .woocommerce-mini-cart__empty-message {
			padding: 24px 20px;
			color: #888;
			margin: 0;
		}
		.diy-wc-cart-body .woocommerce-mini-cart__total {
			padding: 12px 20px;
			border-top: 1px solid #eee;
			font-weight: 600;
			display: flex;
			justify-content: space-between;
		}
		.diy-wc-cart-body .woocommerce-mini-cart__buttons {
			padding: 14px 20px;
			border-top: 1px solid #eee;
			display: flex;
			flex-direction: column;
			gap: 8px;
			margin: 0;
		}
		.diy-wc-cart-body .woocommerce-mini-cart__buttons .button {
			display: block;
			width: 100%;
			text-align: center;
			box-sizing: border-box;
		}
		.diy-wc-cart-body .woocommerce-mini-cart__buttons .checkout {
			background: #1a2e3b;
			color: #fff;
			border-color: #1a2e3b;
		}
		.diy-wc-cart-body .woocommerce-mini-cart__buttons .checkout:hover {
			background: #2d4a5f;
			border-color: #2d4a5f;
			color: #fff;
		}
	' );

	wp_register_script( 'diy-wc-cart-side', false, [ 'jquery' ], null, true );
	wp_enqueue_script( 'diy-wc-cart-side' );

	wp_localize_script( 'diy-wc-cart-side', 'diyWCSide', [
		'ajaxUrl' => admin_url( 'admin-ajax.php' ),
		'nonce'   => wp_create_nonce( 'diy_wc_clear_nonce' ),
	] );

	wp_add_inline_script( 'diy-wc-cart-side', "
(function($){
	\$(document).on('click', '.close-diy-wc-side', function(e){
		e.preventDefault();
		\$('.diy-wc-cart-side').removeClass('wd-opened');
		\$('.diy-qq-overlay').fadeOut(200);
	});

	\$(document).on('click', '.diy-wc-clear-btn', function(e){
		e.preventDefault();
		\$.post(diyWCSide.ajaxUrl, {
			action: 'diy_wc_clear_cart',
			nonce:  diyWCSide.nonce,
		}, function(res){
			if (!res.success) return;
			if (res.data.fragments) {
				\$.each(res.data.fragments, function(key, value){
					\$(key).replaceWith(value);
				});
			}
			\$(document.body).trigger('wc_fragment_refresh');
		});
	});
})(jQuery);
" );
}
