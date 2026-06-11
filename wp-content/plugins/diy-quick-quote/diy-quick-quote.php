<?php
/**
 * Plugin Name: DIY Quick Quote and Payment Deposit
 * Description: Quick Quote cart, WooCommerce order creation, and deposit payment management for DIY Floorboards.
 * Version:     1.0.0
 * Author:       Queenie
 * Author URI:   https://queenie.com.au/
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * WC requires at least: 8.0
 */

defined( 'ABSPATH' ) || exit;

define( 'DIY_QQ_VERSION', '1.0.0' );
define( 'DIY_QQ_DIR',     plugin_dir_path( __FILE__ ) );
define( 'DIY_QQ_URL',     plugin_dir_url( __FILE__ ) );

require_once DIY_QQ_DIR . 'inc/delivery-pricing.php';

register_activation_hook( __FILE__, 'diy_delivery_create_table' );

add_action( 'admin_init', 'diy_qq_run_migrations' );

function diy_qq_run_migrations() {
	global $wpdb;

	$table = $wpdb->prefix . 'gf_form_meta';
	if ( ! $wpdb->get_var( "SHOW TABLES LIKE '{$table}'" ) ) return; // GF not installed

	$row = $wpdb->get_row( "SELECT notifications FROM {$table} WHERE form_id = 1", ARRAY_A );
	if ( ! $row || empty( $row['notifications'] ) ) return;

	$data    = json_decode( $row['notifications'], true );
	if ( ! is_array( $data ) ) return;
	$changed = false;

	// Migration 1: old address fields (9,10,11) → field 20 sub-fields.
	$old_tags = [ '{Delivery Address:10}', '{Delivery Suburb:9}', '{Delivery Post Code:11}' ];
	foreach ( $data as &$n ) {
		foreach ( $old_tags as $tag ) {
			if ( strpos( $n['message'], $tag ) !== false ) {
				$n['message'] = str_replace(
					$old_tags,
					[ '{Delivery Address:20.1}', '{Delivery Address:20.3}', '{Delivery Address:20.5}' ],
					$n['message']
				);
				$changed = true;
				break;
			}
		}
	}
	unset( $n );

	// Migration 3: remove plain-text price/shipping append added by the old migration 2.
	// Check both actual newlines and literal \n sequences depending on how it was stored.
	$old_appends = [
		"\n\nProducts:\n{diy_cart_summary}\n\nShipping: {diy_shipping_summary}",
		'\n\nProducts:\n{diy_cart_summary}\n\nShipping: {diy_shipping_summary}',
	];
	foreach ( $data as &$n ) {
		foreach ( $old_appends as $old_append ) {
			if ( strpos( $n['message'], $old_append ) !== false ) {
				$n['message'] = str_replace( $old_append, '', $n['message'] );
				$changed      = true;
				break;
			}
		}
	}
	unset( $n );

	if ( $changed ) {
		$wpdb->update( $table, [ 'notifications' => wp_json_encode( $data ) ], [ 'form_id' => 1 ] );
	}
}

// ── Enrich Quick Quote email: inject cart price table + shipping cost ─────────

add_filter( 'gform_notification_1', 'diy_qq_enrich_notification', 20, 3 );

function diy_qq_enrich_notification( $notification, $form, $entry ) {
	if ( empty( $notification['message'] ) ) return $notification;

	$msg = $notification['message'];

	// Strip old plain-text append from migration 2 (both actual-newline and literal-\n variants).
	foreach ( [
		"\n\nProducts:\n{diy_cart_summary}\n\nShipping: {diy_shipping_summary}",
		'\n\nProducts:\n{diy_cart_summary}\n\nShipping: {diy_shipping_summary}',
	] as $stale ) {
		$msg = str_replace( $stale, '', $msg );
	}

	// Inject a Shipping Cost row into the Delivery Details table, after "How did you find us?".
	$shipping_value = diy_qq_shipping_cost_text( $entry );
	$label_td       = 'font-family: Arial,Helvetica,sans-serif; font-size: 12px; color: #888; padding: 7px 0; width: 40%; vertical-align: top;';
	$value_td       = 'font-family: Arial,Helvetica,sans-serif; font-size: 13px; color: #222; padding: 7px 0; font-weight: 600; vertical-align: top;';
	$shipping_row   = '<tr>' .
		'<td style="' . $label_td . '">Shipping Cost</td>' .
		'<td style="' . $value_td . '">' . esc_html( $shipping_value ) . '</td>' .
		'</tr>';

	// Find the "How did you find us?" anchor and insert the shipping row before the next </tbody>.
	$anchor_pos = strpos( $msg, '{How did you find us?:19}' );
	if ( $anchor_pos !== false ) {
		$tbody_pos = strpos( $msg, '</tbody>', $anchor_pos );
		if ( $tbody_pos !== false ) {
			$msg = substr( $msg, 0, $tbody_pos ) . $shipping_row . substr( $msg, $tbody_pos );
		}
	}

	$notification['message'] = $msg;
	return $notification;
}

function diy_qq_shipping_cost_text( $entry ) {
	$delivery_method = rgar( $entry, '12' );
	$postcode        = trim( rgar( $entry, '20.5' ) );

	$is_pickup = in_array( $delivery_method, [
		'Warehouse Pickup (Capital City)',
		'Depot Pickup (Regional)',
	], true );

	if ( $is_pickup ) return '$0.00 (Warehouse Pickup)';
	if ( ! $postcode ) return 'N/A';
	if ( ! function_exists( 'diy_get_delivery_zone' ) ) return 'N/A';

	$zone  = diy_get_delivery_zone( $postcode );
	$price = diy_price_for_zone( $zone );

	if ( $price !== null ) {
		return '$' . number_format( $price, 2 );
	}

	// Manual zone — show ACF delivery message
	$manual = function_exists( 'get_field' ) ? get_field( 'delivery_manual_message', 'option' ) : '';
	return $manual ?: 'To be quoted manually';
}

add_action( 'plugins_loaded', 'diy_qq_plugin_init' );

function diy_qq_plugin_init() {
	if ( ! class_exists( 'WooCommerce' ) ) return;
	require_once DIY_QQ_DIR . 'inc/slidecart.php';
	require_once DIY_QQ_DIR . 'inc/order-create.php';
}

add_filter( 'theme_page_templates', 'diy_qq_register_page_template' );

function diy_qq_register_page_template( $templates ) {
	$templates['page-quick-quote.php'] = 'Quick Quote';
	return $templates;
}

add_filter( 'template_include', 'diy_qq_load_page_template' );

function diy_qq_load_page_template( $template ) {
	if ( is_page() && 'page-quick-quote.php' === get_post_meta( get_the_ID(), '_wp_page_template', true ) ) {
		$plugin_tpl = DIY_QQ_DIR . 'templates/page-quick-quote.php';
		if ( file_exists( $plugin_tpl ) ) {
			return $plugin_tpl;
		}
	}
	return $template;
}
