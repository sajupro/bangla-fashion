<?php
/**
 * Search panel: when the header search is focused, a panel drops under
 * the header with popular products and popular keywords.
 *
 * Popular products are the best sellers (or featured, then newest);
 * keywords come from the Customizer, or the shop's categories.
 *
 * @package BanglaFashion
 */

defined( 'ABSPATH' ) || exit;

/**
 * Products for the panel, cached for an hour.
 *
 * @return WC_Product[]
 */
function bangla_fashion_search_panel_products() {
	$ids = get_transient( 'bangla_fashion_search_panel' );
	if ( ! is_array( $ids ) ) {
		$products = bangla_fashion_home_query( 'best', 5 );
		if ( count( $products ) < 5 ) {
			$products = bangla_fashion_home_query( 'featured', 5 );
		}
		if ( count( $products ) < 5 ) {
			$products = bangla_fashion_home_query( 'new', 5 );
		}
		$ids = array_map(
			function ( $item ) {
				return $item->get_id();
			},
			$products
		);
		set_transient( 'bangla_fashion_search_panel', $ids, HOUR_IN_SECONDS );
	}
	return array_values( array_filter( array_map( 'wc_get_product', $ids ) ) );
}

add_action( 'save_post_product', 'bangla_fashion_search_panel_flush' );
add_action( 'woocommerce_order_status_completed', 'bangla_fashion_search_panel_flush' );

/**
 * Refresh the panel's products after product or order changes.
 */
function bangla_fashion_search_panel_flush() {
	delete_transient( 'bangla_fashion_search_panel' );
}

/**
 * Keywords: the Customizer list (comma separated), or category names.
 *
 * @return string[]
 */
function bangla_fashion_search_keywords() {
	$list = trim( (string) bangla_fashion_option( 'bf_search_keywords' ) );
	if ( '' !== $list ) {
		return array_slice( array_filter( array_map( 'trim', explode( ',', $list ) ) ), 0, 8 );
	}
	return array_map(
		function ( $term ) {
			return $term->name;
		},
		bangla_fashion_nav_categories( 6 )
	);
}

/**
 * Print the panel (inside the header, hidden until the search is focused).
 */
function bangla_fashion_search_panel() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}
	$products = bangla_fashion_search_panel_products();
	$keywords = bangla_fashion_search_keywords();
	if ( ! $products && ! $keywords ) {
		return;
	}
	global $product;
	$saved = $product;
	?>
	<div class="bf-search-panel" id="bf-search-panel" hidden>
		<div class="bf-wrap bf-search-panel__inner">
			<?php if ( $products ) : ?>
				<div class="bf-search-panel__products">
					<h2 class="bf-search-panel__title"><?php esc_html_e( 'Most searched products', 'bangla-fashion' ); ?></h2>
					<ul class="bf-search-panel__grid">
						<?php foreach ( $products as $item ) : ?>
							<?php $product = $item; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- restored below. ?>
							<li>
								<a class="bf-sp-card" href="<?php echo esc_url( $item->get_permalink() ); ?>">
									<span class="bf-card-media">
										<?php
										if ( $item->is_on_sale() ) {
											echo bangla_fashion_sale_flash( '', null, $item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
										} else {
											bangla_fashion_card_badge();
										}
										echo $item->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core markup.
										?>
									</span>
									<span class="bf-sp-card__title"><?php echo esc_html( $item->get_name() ); ?></span>
									<span class="bf-sp-card__price price"><?php echo wp_kses_post( $item->get_price_html() ); ?></span>
								</a>
								<?php bangla_fashion_card_swatches(); ?>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>
			<?php if ( $keywords ) : ?>
				<div class="bf-search-panel__keywords">
					<h2 class="bf-search-panel__title"><?php esc_html_e( 'Most searched keywords', 'bangla-fashion' ); ?></h2>
					<ul>
						<?php foreach ( $keywords as $word ) : ?>
							<li><a href="<?php echo esc_url( add_query_arg( array( 's' => $word, 'post_type' => 'product' ), home_url( '/' ) ) ); ?>"><?php echo esc_html( $word ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>
		</div>
	</div>
	<?php
	$product = $saved; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
}
