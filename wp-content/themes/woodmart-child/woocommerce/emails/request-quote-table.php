<?php
/**
 * Overridden YITH Quote Email Template
 * Full compatibility + POS importable table with required IDs
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$show_price        = true;
$show_total_column = true;
$show_taxes        = true;
$email_type        = isset( $email_type ) ? $email_type : 'ywraq_email';
$total             = 0;
$total_tax         = 0;

$quote_number     = apply_filters( 'ywraq_quote_number', $raq_data['order_id'] );
$tax_display_list = apply_filters( 'ywraq_tax_display_list', get_option( 'woocommerce_tax_display_cart' ) );
$text_align       = is_rtl() ? 'right' : 'left';
$in_email         = true;

$show_image = ( get_option( 'ywraq_show_preview' ) === 'yes' ) || in_array( 'images', get_option( 'ywraq_product_table_show' ), true );
$show_permalinks = apply_filters( 'ywraq_list_show_product_permalinks', true, 'email_request_quote_table' );
$colspan         = 1;

if ( 'ywraq_email' !== $email_type || apply_filters( 'ywraq_hide_prices_email_admin', false ) ) {
	$show_price        = ! ( 'yes' === get_option( 'ywraq_quote_my_account_hide_price_new_quote', 'yes' ) || 'yes' === get_option( 'ywraq_hide_price' ) );
	$show_total_column = $show_price && ywraq_show_element_on_list( 'line_total' );
	$show_taxes        = ywraq_show_taxes_on_quote_list();
}

if ( ! empty( $raq_data['raq_content'] ) ) : ?>

	<h2 class="quote-title">
		<?php
		if ( get_option( 'ywraq_enable_order_creation', 'yes' ) === 'yes' && ! empty( $quote_number ) ) {
			printf(
				'%s #%s',
				esc_html__( 'Request a Quote', 'yith-woocommerce-request-a-quote' ),
				esc_html( $quote_number )
			);
		} else {
			esc_html_e( 'Quote request', 'yith-woocommerce-request-a-quote' );
		}
		?>
	</h2>

	<?php do_action( 'yith_ywraq_email_before_raq_table', $raq_data, $in_email ); ?>

	<table cellspacing="0" cellpadding="6" style="width: 100%; border: 1px solid #eee; border-collapse: collapse;">
		<thead>
			<tr>
				<th id="productProduct" scope="col" style="text-align:<?php echo esc_attr( $text_align ); ?>; border: 1px solid #eee;"><?php esc_html_e( 'Product', 'yith-woocommerce-request-a-quote' ); ?></th>
				<th id="productPrice" scope="col" style="text-align:<?php echo esc_attr( $text_align ); ?>; border: 1px solid #eee;">Cost per m<sup>2</sup></th>
				<th id="productBoxes" scope="col" style="text-align:<?php echo esc_attr( $text_align ); ?>; border: 1px solid #eee;"><?php esc_html_e( 'Quantity (boxes)', 'yith-woocommerce-request-a-quote' ); ?></th>
				<th id="productM2" scope="col" style="text-align:<?php echo esc_attr( $text_align ); ?>; border: 1px solid #eee;">Total m<sup>2</sup></th>
				<th id="productTotalWeight" scope="col" style="text-align:<?php echo esc_attr( $text_align ); ?>; border: 1px solid #eee;">Total Weight (kg)</th>
				<th id="productTotalPrice" scope="col" style="text-align:<?php echo esc_attr( $text_align ); ?>; border: 1px solid #eee;">Total</th>	
			</tr>
		</thead>
		<tbody>

		<?php
		$total_quote_price = 0;
		$total_weight_accumulated = 0;
		$i = 0;

		foreach ( $raq_data['raq_content'] as $key => $item ) :

			$_product_id = isset( $item['variation_id'] ) && $item['variation_id'] ? $item['variation_id'] : $item['product_id'];
			$_product = wc_get_product( $_product_id );

			if ( ! $_product ) continue;

			$title = $_product->get_name();
			$sku   = $_product->get_sku();
			if ( $sku && ywraq_show_element_on_list( 'sku' ) ) {
				$title .= ' <small>(' . esc_html( $sku ) . ')</small>';
			}

			$area = isset( $item['covered_area'] ) ? (float) $item['covered_area'] : 0;
			$qty  = isset( $item['quantity'] ) ? (int) $item['quantity'] : 1;

			$price_per_m2 = (float) $_product->get_regular_price();
			$total_m2_price = $price_per_m2 * $area;
			$weight_kg = (float) $_product->get_weight();
			$total_weight = $qty * $weight_kg;

			$total_quote_price += $total_m2_price;
			$total_weight_accumulated += $total_weight;
		?>

			<tr id="productRow-<?php echo esc_attr( $i ); ?>">
				<td style="text-align:<?php echo esc_attr( $text_align ); ?>; border: 1px solid #eee;">
					<a href="<?php echo esc_url( $_product->get_permalink() ); ?>" target="_blank">
						<?php echo wp_kses_post( $title ); ?>
					</a>
				</td>
				<td style="border: 1px solid #eee; text-align:<?php echo esc_attr( $text_align ); ?>;">
					<?php echo wc_price( $price_per_m2 ); ?>
				</td>
				<td style="border: 1px solid #eee; text-align:<?php echo esc_attr( $text_align ); ?>;">
					<?php echo esc_html( $qty ); ?>
				</td>
				<td style="border: 1px solid #eee; text-align:<?php echo esc_attr( $text_align ); ?>;">
					<?php echo esc_html( $area ); ?> m<sup>2</sup>
				</td>
				<td style="border: 1px solid #eee; text-align:<?php echo esc_attr( $text_align ); ?>;">
					<?php echo number_format( $total_weight, 2 ); ?>
				</td>
				<td style="border: 1px solid #eee; text-align:<?php echo esc_attr( $text_align ); ?>;">
					<?php echo wc_price( $total_m2_price ); ?>
				</td>
			</tr>

		<?php
			$i++;
			endforeach;
		?>

		<tr class="taxt-total" id="quoteTotalAmount">
			<th colspan="5" style="text-align:right; border: 1px solid #eee;"><?php esc_html_e( 'Quote Total Amount', 'yith-woocommerce-request-a-quote' ); ?></th>
			<td style="text-align:<?php echo esc_attr( $text_align ); ?>; border: 1px solid #eee;"><?php echo wc_price( $total_quote_price ); ?></td>
		</tr>

		<tr class="taxt-total" id="quoteTotalWeight">
			<th colspan="5" style="text-align:right; border: 1px solid #eee;"><?php esc_html_e( 'Quote Total Weight (Kg)', 'yith-woocommerce-request-a-quote' ); ?></th>
			<td style="text-align:<?php echo esc_attr( $text_align ); ?>; border: 1px solid #eee;"><?php echo number_format( $total_weight_accumulated, 2 ); ?></td>
		</tr>

		</tbody>
	</table>

	<?php do_action( 'yith_ywraq_email_after_raq_table', $raq_data ); ?>

<?php endif; ?>