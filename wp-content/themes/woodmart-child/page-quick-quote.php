<?php
/**
 * Template Name: Quick Quote
 * Template Post Type: page
 */

get_header();

$classes = '';
$style   = '';

if ( woodmart_has_sidebar_in_page() ) {
	$classes .= ' wd-grid-col';
	$style    = ' style="' . woodmart_get_content_inline_style() . '"';
}

if ( 'sidebar-left' === woodmart_get_page_layout() ) {
	get_sidebar();
}
?>
<style>
.wd-page-content {
	background-color: #f5f5f5;
}
.diy-qq-layout {
	display: grid;
	grid-template-columns: 1fr 1fr;
	gap: 20px;
	align-items: stretch;
}
.diy-qq-layout .diy-qq-summary,
.diy-qq-layout .diy-qq-form {
	height: 100%;
}
@media (max-width: 1200px) {
	.diy-qq-layout {
		grid-template-columns: 1fr;
	}
}
.diy-qq-form,.diy-qq-summary {
	background: #fff;
	border-radius: 10px;
	box-shadow: 0px 0px 10px rgba(0,0,0,.05);
	margin-bottom: 0;
	padding: 0;
	overflow: hidden;
}
.diy-qq-header {
	background: #2c4658;
	color: #fff;
	padding: 10px 20px;
}
.diy-qq-header h2 {
	color: #fff;
	margin: 0 !important;
}
.diy-qq-content {
	padding: 20px;
}
@media screen and (min-width: 1400px) {
	.container, .container-fluid {
		width: 100%;
		max-width: 1900px;
	}
}
</style>
<div class="qq-wrap wd-content-area site-content<?php echo esc_attr( $classes ); ?>"<?php echo wp_kses( $style, true ); ?>>
	<?php while ( have_posts() ) : the_post(); ?>
		<div class="qq-wrap">
			<article id="post-<?php the_ID(); ?>" <?php post_class( 'entry-content' ); ?>>
				<div class="diy-qq-intro">
					<h1>DIY Floorboards Quick Quote</h1>
					<p>Thanks for choosing DIY Floorboards for your next project! We're committed to providing the best products, advice and price no matter the size of your job!</p>
				</div>
			<?php if ( ! diy_qq_is_empty() ) : ?>
				<?php diy_quick_quote_cart_summary(); ?>
			<?php else : ?>
				<?php diy_quick_quote_empty_state(); ?>
			<?php endif; ?>
			</article>
		</div>
	<?php endwhile; ?>
</div>

<?php
if ( 'sidebar-left' !== woodmart_get_page_layout() ) {
	get_sidebar();
}

get_footer();

function diy_quick_quote_empty_state() {
	$icon_url = get_stylesheet_directory_uri() . '/empty-quote.svg';
	?>
	<style>
		.diy-qq-empty-state {
			text-align: center;
			padding: 48px 24px;
		}
		.diy-qq-empty-state img {
			display: block;
			margin: 0 auto 24px;
			width: 101px;
			height: 83px;
		}
		.diy-qq-list-empty-message {
			margin-bottom: 24px;
			color: #555;
		}
		.diy-qq-empty-state .return-to-shop {
			margin: 0;
		}
	</style>
	<div class="diy-qq-empty-state">
		<img src="<?php echo esc_url( $icon_url ); ?>" alt="" width="101" height="83">
		<p class="diy-qq-list-empty-message">Your list is empty, add products to the list to send a request</p>
		<p class="return-to-shop"><a class="button wc-backward" href="<?php echo esc_url( home_url( '/shop/' ) ); ?>">Browse more flooring</a></p>
	</div>
	<?php
}

function diy_quick_quote_cart_summary() {
	if ( diy_qq_is_empty() ) return;

	$cart_items = diy_qq_get_cart();
	?>

	<style>
		.diy-qq-summary { margin-bottom: 40px; }
		.diy-qq-summary h2 { margin-bottom: 16px; }
		.diy-qq-table { width: 100%; border-collapse: collapse; font-size: 15px; }
		.diy-qq-table thead th {
			background: #f5f5f5;
			padding: 15px 12px;
			text-align: left;
			border-bottom: 2px solid #ddd;
			font-weight: 600;
		}
		.diy-qq-table tbody tr:last-child td { border-bottom: none; }
		.diy-qq-product { display: flex; align-items: center; gap: 12px; }
		.diy-qq-product img { width: 60px; height: 60px; object-fit: cover; border-radius: 4px; flex-shrink: 0; }
		.diy-qq-product-info { display: flex; flex-direction: column; gap: 2px; }
		.diy-qq-product-name { font-weight: 600; }
		.diy-qq-product-sku { color: #888; font-size: 12px; }
		.diy-qq-empty {
			padding: 24px;
			background: #fffbe6;
			border: 1px solid #ffe58f;
			border-radius: 4px;
			margin-bottom: 32px;
			color: #555;
		}
		.diy-qq-remove-btn {
			background: none;
			border: none;
			cursor: pointer;
			font-size: 18px;
			line-height: 1;
			color: #aaa;
			padding: 4px 8px;
			border-radius: 50%;
			transition: color 0.15s, background 0.15s;
			width: 35px;
			height: 25px;
		}
		.diy-qq-remove-btn:hover { color: #c0392b; background: #fdecea; }
		.diy-qq-remove-btn:disabled { opacity: 0.4; cursor: not-allowed; }
		@media ( max-width: 600px ) {
			.diy-qq-table thead { display: none; }
			.diy-qq-table,
			.diy-qq-table tbody { display: block; width: 100%; }
			.diy-qq-table tbody tr {
				display: flex;
				flex-wrap: wrap;
				align-items: flex-start;
				position: relative;
				padding: 0;
				border-bottom: 2px solid #eee;
				gap: 10px;
			}
			.diy-qq-table tbody tr:last-child td { border-bottom: 1px solid #eee; }
			.diy-qq-table tbody td {
				padding: 0;
				border: none;
			}
			.diy-qq-table tbody tr > td:first-child {
				position: absolute;
				top: 12px;
				right: 8px;
				width: auto;
				padding: 20px 0;
				border: 0;
			}
			.diy-qq-table td[data-label="Product"] {
				width: 100%;
			}
			.diy-qq-table td[data-label="Number of Boxes"] {
				display: flex;
				align-items: center;
				gap: 8px;
				width: 100%!important;
			}
			.diy-qq-table td[data-label="Number of Boxes"]::before {
				content: 'Boxes:';
				font-weight: 600;
				white-space: nowrap;
				font-size: 13px;
			}
			.diy-qq-table td.diy-qq-details {
				width: 100%;
				font-size: 16px;
				color: #555;
			}
		}
		.diy-qq-summary.diy-your-quote-items .diy-qq-content {
			padding: 0;
		}
		.diy-qq-table.shop_table {
			margin: 0;
		}
		.diy-qq-table tbody td {
			color: #333;
			border-bottom: 1px solid #eee;
			vertical-align: middle;
			padding: 25px 15px;
			font-size: 16px;
		}
	</style>

	<div class="diy-qq-layout">
	<div class="diy-qq-summary diy-your-quote-items">
		<div class="diy-qq-header">
			<h2>Your Quote Items</h2>
		</div>

		<div class="diy-qq-content">
			<table class="diy-qq-table shop_table">
				<thead>
					<tr>
						<th></th>
						<th>Product</th>
						<th>Boxes</th>
						<th>Details</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $cart_items as $cart_item_key => $item ) :
						$product  = wc_get_product( $item['product_id'] );
						if ( ! $product ) continue;
						$qty      = (int) $item['quantity'];
						$area     = $item['area']               ?? '';
						$waste    = $item['waste_tile_percent'] ?? '';
						$covered  = $item['covered_area']       ?? '';
						$sku       = $product->get_sku();
						$thumb     = $product->get_image( [ 60, 60 ], [ 'class' => '' ] );
						$m_per_box = ( $qty > 0 && $covered !== '' )
							? round( (float) $covered / $qty, 4 )
							: (float) $product->get_attribute( 'pa_m-per-pack-box' );
					?>
					<tr>
						<td style="width:40px;text-align:center;">
							<button class="diy-qq-remove-btn"
								data-cart-key="<?php echo esc_attr( $cart_item_key ); ?>"
								title="Remove item"
								aria-label="Remove <?php echo esc_attr( $product->get_name() ); ?>">
								&times;
							</button>
						</td>
						<td data-label="Product">
							<div class="diy-qq-product">
								<a href="<?php echo esc_url( $product->get_permalink() ); ?>">
									<?php echo $thumb; // phpcs:ignore ?>
								</a>
								<div class="diy-qq-product-info">
									<a class="diy-qq-product-name" href="<?php echo esc_url( $product->get_permalink() ); ?>"><?php echo esc_html( $product->get_name() ); ?></a>
									<?php if ( $sku ) : ?>
										<span class="diy-qq-product-sku">SKU: <?php echo esc_html( $sku ); ?></span>
									<?php endif; ?>
								</div>
							</div>
						</td>
						<td data-label="Number of Boxes" style="width:130px;">
							<input type="number"
								class="diy-qq-qty-input"
								min="1"
								step="1"
								value="<?php echo esc_attr( $qty ); ?>"
								data-cart-key="<?php echo esc_attr( $cart_item_key ); ?>"
								data-m-per-box="<?php echo esc_attr( $m_per_box ); ?>"
								data-waste="<?php echo esc_attr( $waste ); ?>"
								data-area="<?php echo esc_attr( $area ); ?>"
								style="width:80px;padding:6px 8px;border:1px solid #ddd;border-radius:4px;font-size:14px;"
							>
						</td>
						<td data-label="Details" class="diy-qq-details">
							<?php if ( $qty && $area ) : ?>
								<?php echo esc_html( $qty ); ?> box<?php echo ( $qty !== 1 ) ? 'es' : ''; ?> of this product will cover <?php echo esc_html( $area ); ?>m²<?php echo $waste ? ' including ' . esc_html( $waste ) . '% wastage' : ''; ?>
								<?php if ( $covered ) : ?>
									<br><small><strong>Note:</strong> <?php echo esc_html( $qty ); ?> box<?php echo ( $qty !== 1 ) ? 'es' : ''; ?> = <?php echo esc_html( $covered ); ?>m²</small>
								<?php endif; ?>
							<?php else : ?>
								<?php echo esc_html( $qty ); ?> box<?php echo ( $qty !== 1 ) ? 'es' : ''; ?>
							<?php endif; ?>
						</td>
					</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>
	<div class="diy-qq-form">
		<div class="diy-qq-header">
			<h2>Quick Quote</h2>
		</div>
		<div class="diy-qq-content">
			<?php echo do_shortcode('[gravityform id="1" title="false"]'); ?>
		</div>
	</div>
	</div>

	<?php
}
