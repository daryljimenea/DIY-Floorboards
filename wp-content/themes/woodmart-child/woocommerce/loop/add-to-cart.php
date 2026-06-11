<?php
/**
 * Loop Add to Cart
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/loop/add-to-cart.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see 	    https://docs.woocommerce.com/document/template-structure/
 * @author 		WooThemes
 * @package 	WooCommerce/Templates
 * @version     3.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $product;

// echo apply_filters( 'woocommerce_loop_add_to_cart_link', 
// 	sprintf( '<a href="%s" data-quantity="%s" class="%s add-to-cart-loop" %s><span>%s</span></a>',
// 		esc_url( $product->add_to_cart_url() ),
// 		esc_attr( isset( $args['quantity'] ) ? $args['quantity'] : 1 ),
// 		esc_attr( isset( $args['class'] ) ? $args['class'] : 'button' ),
// 		isset( $args['attributes'] ) ? wc_implode_html_attributes( $args['attributes'] ) : '',
// 		esc_html( $product->add_to_cart_text() )
// 	),
// $product, $args );

echo '<div class="custom yith-ywraq-add-to-quote add-to-quote-'.$product->get_id().'">
		<div class="yith-ywraq-add-button show" style="display:block" data-product_id="'.$product->get_id().'">
				<a href="'.get_permalink( $product->get_id() ).'" class="add-request-quote-button-main buttonbtn">
				Quick Quote	</a>
			</div>
	<div class="yith_ywraq_add_item_product-response-'.$product->get_id().' yith_ywraq_add_item_product_message hide hide-when-removed" style="display:none" data-product_id="'.$product->get_id().'"></div>
	<div class="yith_ywraq_add_item_response-'.$product->get_id().' yith_ywraq_add_item_response_message hide hide-when-removed" data-product_id="'.$product->get_id().'" style="display:none">
		<a href="'.get_permalink( $product->get_id() ).'" class="add-request-quote-button-main buttonbtn">
				Quick Quote	</a>
				</div>
</div>';