<?php
/**
 * Customer invoice email
 *
 * Overrides: woocommerce/templates/emails/customer-invoice.php
 * WooCommerce version: 10.4.0
 */

use Automattic\WooCommerce\Enums\OrderStatus;
use Automattic\WooCommerce\Utilities\FeaturesUtil;

defined( 'ABSPATH' ) || exit;

$email_improvements_enabled = FeaturesUtil::feature_is_enabled( 'email_improvements' );

do_action( 'woocommerce_email_header', $email_heading, $email ); ?>

<?php echo $email_improvements_enabled ? '<div class="email-introduction">' : ''; ?>
<p>
<?php
if ( ! empty( $order->get_billing_first_name() ) ) {
	printf( esc_html__( 'Hi %s,', 'woocommerce' ), esc_html( $order->get_billing_first_name() ) );
} else {
	printf( esc_html__( 'Hi,', 'woocommerce' ) );
}
?>
</p>
<?php if ( $order->needs_payment() ) { ?>
	<p>
	<?php
	if ( $order->has_status( OrderStatus::FAILED ) ) {
		printf(
			esc_html__( 'Sorry, your order on %s was unsuccessful. Your order details are below. Use the button below to try your payment again.', 'woocommerce' ),
			esc_html( get_bloginfo( 'name', 'display' ) )
		);
	} else {
		printf(
			esc_html__( 'An order has been created for you on %s. Your order details are below. Use the button below to make payment when you\'re ready.', 'woocommerce' ),
			esc_html( get_bloginfo( 'name', 'display' ) )
		);
	}
	?>
	</p>
	<table border="0" cellpadding="0" cellspacing="0" role="presentation" style="margin:0 0 20px 0;width:100%;">
		<tr>
			<td align="left">
				<a href="<?php echo esc_url( $order->get_checkout_payment_url() ); ?>"
					style="display:inline-block;padding:10px 20px;font-family:Arial,Helvetica,sans-serif;font-size:15px;font-weight:700;color:#ffffff;text-decoration:none;border-radius:6px;background:#64b337;width:200px;text-align:center;border-radius:6px;margin:auto;display:block;">
					Pay for this order
				</a>
			</td>
		</tr>
	</table>

<?php } else { ?>
	<p>
	<?php
	printf( esc_html__( 'Here are the details of your order placed on %s:', 'woocommerce' ), esc_html( wc_format_datetime( $order->get_date_created() ) ) );
	?>
	</p>
	<?php
}
?>
<?php echo $email_improvements_enabled ? '</div>' : ''; ?>

<?php
do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email );
do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email );
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email );

if ( $additional_content ) {
	echo $email_improvements_enabled ? '<table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation"><tr><td class="email-additional-content">' : '';
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
	echo $email_improvements_enabled ? '</td></tr></table>' : '';
}

do_action( 'woocommerce_email_footer', $email );
