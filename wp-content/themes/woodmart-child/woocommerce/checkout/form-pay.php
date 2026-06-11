<?php
/**
 * Pay for order form
 *
 * Overrides: woocommerce/templates/checkout/form-pay.php
 * WooCommerce version: 8.2.0
 */

defined( 'ABSPATH' ) || exit;

$totals = $order->get_order_item_totals();

$first_name = $order->get_billing_first_name();
$last_name  = $order->get_billing_last_name();
$email      = $order->get_billing_email();
$phone      = $order->get_billing_phone();
$address_1  = $order->get_billing_address_1();
$city       = $order->get_billing_city();
$postcode   = $order->get_billing_postcode();
$state      = $order->get_billing_state();
?>

<style>
.diy-pay-customer-details, .woocommerce-order-pay #order_review {
	background: #fff;
	border: none;
	border-radius: 8px;
	padding: 20px 24px;
	margin: 0 auto 28px;
	box-shadow: 0px 0px 10px rgba(0,0,0,.05);
	max-width: 600px;
}
.diy-pay-customer-details h3 {
	margin: 0 0 16px;
	font-size: 16px;
	font-weight: 700;
	color: #2c4658;
	border-bottom: 1px solid #e5e5e5;
	padding-bottom: 10px;
}
.diy-pay-customer-grid {
	display: grid;
	grid-template-columns: repeat(2, 1fr);
	gap: 12px 24px;
}
.diy-pay-customer-field label {
	display: block;
	font-size: 11px;
	font-weight: 700;
	text-transform: uppercase;
	letter-spacing: 0.05em;
	color: #888;
	margin-bottom: 2px;
}
.diy-pay-customer-field span {
	font-size: 15px;
	color: #333;
}
@media (max-width: 600px) {
	.diy-pay-customer-grid {
		grid-template-columns: 1fr;
	}
}
.wd-page-content {
	min-height: 50vh;
	background-color: #f5f5f5;
}
</style>

<div class="diy-pay-customer-details">
	<h3>Customer Details</h3>
	<div class="diy-pay-customer-grid">
		<?php if ( $first_name || $last_name ) : ?>
		<div class="diy-pay-customer-field">
			<label>Name</label>
			<span><?php echo esc_html( trim( $first_name . ' ' . $last_name ) ); ?></span>
		</div>
		<?php endif; ?>
		<?php if ( $email ) : ?>
		<div class="diy-pay-customer-field">
			<label>Email</label>
			<span><?php echo esc_html( $email ); ?></span>
		</div>
		<?php endif; ?>
		<?php if ( $phone ) : ?>
		<div class="diy-pay-customer-field">
			<label>Phone</label>
			<span><?php echo esc_html( $phone ); ?></span>
		</div>
		<?php endif; ?>
		<?php if ( $address_1 || $city || $postcode ) : ?>
		<div class="diy-pay-customer-field">
			<label>Address</label>
			<span><?php echo esc_html( implode( ', ', array_filter( [ $address_1, $city, $state, $postcode ] ) ) ); ?></span>
		</div>
		<?php endif; ?>
	</div>
</div>

<form id="order_review" method="post">

	<table class="shop_table">
		<thead>
			<tr>
				<th class="product-name"><?php esc_html_e( 'Product', 'woocommerce' ); ?></th>
				<th class="product-quantity"><?php esc_html_e( 'Qty', 'woocommerce' ); ?></th>
				<th class="product-total"><?php esc_html_e( 'Totals', 'woocommerce' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php if ( count( $order->get_items() ) > 0 ) : ?>
				<?php foreach ( $order->get_items() as $item_id => $item ) : ?>
					<?php if ( ! apply_filters( 'woocommerce_order_item_visible', true, $item ) ) continue; ?>
					<tr class="<?php echo esc_attr( apply_filters( 'woocommerce_order_item_class', 'order_item', $item, $order ) ); ?>">
						<td class="product-name">
							<?php
							echo wp_kses_post( apply_filters( 'woocommerce_order_item_name', $item->get_name(), $item, false ) );
							do_action( 'woocommerce_order_item_meta_start', $item_id, $item, $order, false );
							wc_display_item_meta( $item );
							do_action( 'woocommerce_order_item_meta_end', $item_id, $item, $order, false );
							?>
						</td>
						<td class="product-quantity"><?php echo apply_filters( 'woocommerce_order_item_quantity_html', ' <strong class="product-quantity">' . sprintf( '&times;&nbsp;%s', esc_html( $item->get_quantity() ) ) . '</strong>', $item ); // phpcs:ignore ?></td>
						<td class="product-subtotal"><?php echo $order->get_formatted_line_subtotal( $item ); // phpcs:ignore ?></td>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>
		</tbody>
		<tfoot>
			<?php if ( $totals ) : ?>
				<?php foreach ( $totals as $total ) : ?>
					<tr>
						<th scope="row" colspan="2"><?php echo $total['label']; // phpcs:ignore ?></th>
						<td class="product-total"><?php echo $total['value']; // phpcs:ignore ?></td>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>
		</tfoot>
	</table>

	<?php do_action( 'woocommerce_pay_order_before_payment' ); ?>

	<div id="payment">
		<?php if ( $order->needs_payment() ) : ?>
			<ul class="wc_payment_methods payment_methods methods">
				<?php
				if ( ! empty( $available_gateways ) ) {
					foreach ( $available_gateways as $gateway ) {
						wc_get_template( 'checkout/payment-method.php', array( 'gateway' => $gateway ) );
					}
				} else {
					echo '<li>';
					wc_print_notice( apply_filters( 'woocommerce_no_available_payment_methods_message', esc_html__( 'Sorry, it seems that there are no available payment methods for your location. Please contact us if you require assistance or wish to make alternate arrangements.', 'woocommerce' ) ), 'notice' ); // phpcs:ignore
					echo '</li>';
				}
				?>
			</ul>
		<?php endif; ?>
		<div class="form-row">
			<input type="hidden" name="woocommerce_pay" value="1" />
			<?php wc_get_template( 'checkout/terms.php' ); ?>
			<?php do_action( 'woocommerce_pay_order_before_submit' ); ?>
			<?php echo apply_filters( 'woocommerce_pay_order_button_html', '<button type="submit" class="button alt' . esc_attr( wc_wp_theme_get_element_class_name( 'button' ) ? ' ' . wc_wp_theme_get_element_class_name( 'button' ) : '' ) . '" id="place_order" value="' . esc_attr( $order_button_text ) . '" data-value="' . esc_attr( $order_button_text ) . '">' . esc_html( $order_button_text ) . '</button>' ); // phpcs:ignore ?>
			<?php do_action( 'woocommerce_pay_order_after_submit' ); ?>
			<?php wp_nonce_field( 'woocommerce-pay', 'woocommerce-pay-nonce' ); ?>
		</div>
	</div>
</form>
