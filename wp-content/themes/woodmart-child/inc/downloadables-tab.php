<?php
defined( 'ABSPATH' ) || exit;

add_action( 'wp', 'diy_override_accordion_on_product' );

function diy_override_accordion_on_product() {
	if ( ! is_product() ) return;

	remove_shortcode( 'woodmart_accordion' );
	add_shortcode( 'woodmart_accordion', 'diy_accordion_as_download_list' );
}

function diy_accordion_as_download_list( $atts, $content = '' ) {
	$items = diy_parse_accordion_items( $content );

	if ( empty( $items ) ) {
		return do_shortcode( $content );
	}

	ob_start();
	?>
	<ul class="diy-downloads-list">
		<?php foreach ( $items as $item ) : ?>
			<li class="diy-downloads-list__item">
				<a class="diy-downloads-list__link"
				   href="<?php echo esc_url( $item['url'] ); ?>"
				   download
				   target="_blank"
				   rel="noopener">
					<span class="diy-downloads-list__icon" aria-hidden="true">
						<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="20" height="20" fill="currentColor">
							<path d="M5 20h14v-2H5v2zm7-18v10.17l-3.59-3.58L7 10l5 5 5-5-1.41-1.41L13 12.17V2h-1z"/>
						</svg>
					</span>
					<span class="diy-downloads-list__label"><?php echo esc_html( $item['title'] ); ?></span>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
	<?php
	return ob_get_clean();
}

add_filter( 'woocommerce_product_tabs', 'diy_replace_downloadables_tab', 99 );

function diy_replace_downloadables_tab( $tabs ) {
	foreach ( $tabs as $key => &$tab ) {
		if ( isset( $tab['title'] ) && 'Downloadables' === $tab['title'] ) {
			$tab['callback'] = 'diy_render_downloadables_list';
		}
	}
	return $tabs;
}

function diy_render_downloadables_list( $key, $tab ) {
	$post_id   = get_the_ID();
	$tab_index = isset( $tab['wd_tab_id'] ) ? (int) $tab['wd_tab_id'] : 1;
	$suffix    = ( 1 === $tab_index ) ? '' : '_' . $tab_index;

	$type = get_post_meta( $post_id, "_woodmart_product_custom_tab_content_type{$suffix}", true );

	if ( 'html_block' === $type ) {
		$block_id   = get_post_meta( $post_id, "_woodmart_product_custom_tab_html_block{$suffix}", true );
		$block_post = get_post( $block_id );
		$raw        = $block_post ? $block_post->post_content : '';
	} else {
		$raw = get_post_meta( $post_id, "_woodmart_product_custom_tab_content{$suffix}", true );
	}

	echo do_shortcode( $raw );
}

function diy_parse_accordion_items( $content ) {
	$items = [];

	preg_match_all(
		'/\[woodmart_accordion_item[^\]]*title=["\']([^"\']+)["\'][^\]]*\](.*?)\[\/woodmart_accordion_item\]/s',
		$content,
		$matches,
		PREG_SET_ORDER
	);

	foreach ( $matches as $match ) {
		$title = trim( $match[1] );
		$inner = $match[2];

		if ( preg_match( '/href=["\']([^"\']+)["\']/', $inner, $href ) ) {
			$items[] = [
				'title' => $title,
				'url'   => $href[1],
			];
		}
	}

	return $items;
}

add_action( 'wp_enqueue_scripts', 'diy_downloads_list_styles' );

function diy_downloads_list_styles() {
	if ( ! is_product() ) return;

	$css = '
.diy-downloads-list {
	list-style: none;
	margin: 0;
	padding: 0;
	display: flex;
	flex-direction: column;
	gap: 8px;
}
.diy-downloads-list__item {
	margin: 0;
}
.diy-downloads-list__link {
	display: inline-flex;
	align-items: center;
	gap: 10px;
	padding: 10px 16px;
	border: 1px solid #ddd;
	border-radius: 4px;
	text-decoration: none;
	color: inherit;
	font-weight: 500;
	transition: background 0.15s, border-color 0.15s;
	width: 100%;
	max-width: 400px;
	box-sizing: border-box;
}
.diy-downloads-list__link:hover {
	background: #f5f5f5;
	border-color: #999;
	color: inherit;
	text-decoration: none;
}
.diy-downloads-list__icon {
	flex-shrink: 0;
	color: #555;
	display: flex;
	align-items: center;
}
.diy-downloads-list__label {
	flex: 1;
}
	';

	wp_add_inline_style( 'child-style', $css );
}
