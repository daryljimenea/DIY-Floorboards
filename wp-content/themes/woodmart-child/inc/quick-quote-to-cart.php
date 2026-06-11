<?php
defined( 'ABSPATH' ) || exit;

add_action( 'wp_loaded', function () {
	if ( ! class_exists( 'YITH_YWRAQ_Frontend' ) ) return;

	$frontend = YITH_YWRAQ_Frontend::get_instance();

	remove_action( 'woocommerce_after_add_to_cart_button',  [ $frontend, 'add_button_single_page' ], 15 );
	remove_action( 'woocommerce_after_single_variation',    [ $frontend, 'add_button_single_page' ], 15 );
	remove_action( 'woocommerce_single_product_summary',    [ $frontend, 'add_button_single_page' ], 35 );
	remove_action( 'woocommerce_before_single_product',     [ $frontend, 'show_button_single_page' ], 0 );
	remove_filter( 'woocommerce_loop_add_to_cart_link',     [ $frontend, 'hide_add_to_cart_loop' ], 99 );
} );

add_action( 'wp_enqueue_scripts', 'diy_enqueue_quick_quote_to_cart' );

function diy_enqueue_quick_quote_to_cart() {
	if ( ! is_product() ) return;

	wp_enqueue_script(
		'diy-quick-quote-to-cart',
		get_stylesheet_directory_uri() . '/js/quick-quote-to-cart.js',
		[ 'jquery' ],
		filemtime( get_stylesheet_directory() . '/js/quick-quote-to-cart.js' ),
		true
	);

	wp_localize_script( 'diy-quick-quote-to-cart', 'diyQQ', [
		'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
		'nonce'          => wp_create_nonce( 'diy_qq_nonce' ),
		'wcAddToCartUrl' => add_query_arg( 'wc-ajax', 'add_to_cart', home_url( '/' ) ),
	] );
}

add_action( 'woocommerce_after_add_to_cart_button', 'diy_output_qq_single_button' );

function diy_output_qq_single_button() {
	global $product;
	if ( ! $product ) return;
	echo '<button type="button" class="button alt qq-button" data-product_id="' . esc_attr( $product->get_id() ) . '">Add to Quick Quote</button>';
}

add_action( 'woocommerce_after_add_to_cart_button', 'diy_output_get_sample_button', 15 );

function diy_output_get_sample_button() {
	global $product;
	if ( ! $product || ! $product->is_purchasable() || ! $product->is_in_stock() ) return;
	if ( ! $product->is_type( 'simple' ) ) return;

	printf(
		'<a href="%s" data-product_id="%d" rel="nofollow" class="button alt get-a-sample-btn">Get a Sample</a>',
		esc_url( $product->add_to_cart_url() ),
		$product->get_id()
	);
}

add_filter( 'woocommerce_loop_add_to_cart_args', function( $args, $product ) {
	$args['class'] = isset( $args['class'] ) ? $args['class'] . ' qq-button' : 'qq-button';
	return $args;
}, 10, 2 );

add_action( 'wp_enqueue_scripts', 'diy_enqueue_quick_quote_loop' );

function diy_enqueue_quick_quote_loop() {
	if ( ! is_shop() && ! is_product_category() && ! is_product_tag() && ! is_archive() ) return;

	wp_enqueue_script(
		'diy-quick-quote-to-cart',
		get_stylesheet_directory_uri() . '/js/quick-quote-to-cart.js',
		[ 'jquery' ],
		filemtime( get_stylesheet_directory() . '/js/quick-quote-to-cart.js' ),
		true
	);

	wp_localize_script( 'diy-quick-quote-to-cart', 'diyQQ', [
		'ajaxUrl' => admin_url( 'admin-ajax.php' ),
		'nonce'   => wp_create_nonce( 'diy_qq_nonce' ),
	] );
}
