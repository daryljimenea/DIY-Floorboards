<?php
defined( 'ABSPATH' ) || exit;

/**
 * Custom Quick Quote cart stored in WooCommerce session.
 * Completely separate from the WC cart so it never appears at checkout.
 */

// ─── Session helpers ─────────────────────────────────────────────────────────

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

// ─── AJAX: Add to QQ cart ────────────────────────────────────────────────────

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

	// Force session persistence so the data survives to the next page load.
	WC()->session->save_data();

	wp_send_json_success( [
		'key'       => $key,
		'count'     => diy_qq_count(),
		'fragments' => diy_qq_build_fragments(),
	] );
}

// ─── AJAX: Update item quantity ──────────────────────────────────────────────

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
		$m_per_box                  = (float) $cart[ $key ]['covered_area'] / $old_qty;
		$cart[ $key ]['covered_area'] = round( $m_per_box * $qty, 3 );
	}

	$cart[ $key ]['quantity'] = $qty;
	diy_qq_set_cart( $cart );
	WC()->session->save_data();

	wp_send_json_success( [
		'count'     => diy_qq_count(),
		'fragments' => diy_qq_build_fragments(),
	] );
}

// ─── WC fragments: inject QQ count + mini cart content ───────────────────────

add_filter( 'woocommerce_add_to_cart_fragments', 'diy_qq_fragments_filter' );

function diy_qq_fragments_filter( $fragments ) {
	return array_merge( $fragments, diy_qq_build_fragments() );
}

function diy_qq_build_fragments() {
	$count = diy_qq_count();

	ob_start();
	echo '<span class="woodmart-cart-count">' . $count . '</span>';
	$count_html = ob_get_clean();

	ob_start();
	diy_render_qq_mini_cart();
	$mini_cart_html = ob_get_clean();

	return [
		'span.woodmart-cart-count'         => $count_html,
		'div.widget_shopping_cart_content' => $mini_cart_html,
	];
}

function diy_render_qq_mini_cart() {
	$cart = diy_qq_get_cart();
	?>
	<div class="widget_shopping_cart_content">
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
