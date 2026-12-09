<?php
/**
 * Shop and category pages: five-column grid, a toolbar with a Filter
 * button, product count and a "Sort by" pill, a filter drawer (category,
 * price, colour, size, on sale) and colour swatches on product cards.
 *
 * Filters use WooCommerce's own query arguments (min_price, max_price,
 * filter_<attribute>), so no widget or plugin is needed.
 *
 * @package BanglaFashion
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'loop_shop_columns', 'bangla_fashion_shop_columns', 99 );
add_filter( 'loop_shop_per_page', 'bangla_fashion_shop_per_page', 99 );
add_filter( 'generate_sidebar_layout', 'bangla_fashion_shop_sidebar', 99 );
add_action( 'wp', 'bangla_fashion_shop_toolbar_hooks', 30 );
add_action( 'woocommerce_after_shop_loop_item_title', 'bangla_fashion_card_swatches', 15 );

/**
 * Whether this is a product archive (shop, category, tag, attribute).
 *
 * @return bool
 */
function bangla_fashion_is_product_archive() {
	return function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() );
}

/**
 * Five columns on product archives.
 *
 * @param int $columns Columns.
 * @return int
 */
function bangla_fashion_shop_columns( $columns ) {
	return bangla_fashion_is_product_archive() ? 5 : $columns;
}

/**
 * Four rows of five.
 *
 * @param int $per_page Products per page.
 * @return int
 */
function bangla_fashion_shop_per_page( $per_page ) {
	return bangla_fashion_is_product_archive() ? 20 : $per_page;
}

/**
 * Full width product archives; filters live in the drawer.
 *
 * @param string $layout Layout.
 * @return string
 */
function bangla_fashion_shop_sidebar( $layout ) {
	return bangla_fashion_is_product_archive() ? 'no-sidebar' : $layout;
}

/**
 * Swap WooCommerce's result count and ordering for the toolbar.
 */
function bangla_fashion_shop_toolbar_hooks() {
	if ( ! bangla_fashion_is_product_archive() ) {
		return;
	}
	remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );
	remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );
	add_action( 'woocommerce_before_shop_loop', 'bangla_fashion_shop_toolbar', 20 );
	add_action( 'wp_footer', 'bangla_fashion_filter_drawer' );
}

/**
 * Number of active filters in the URL.
 *
 * @return int
 */
function bangla_fashion_active_filters() {
	$count = 0;
	foreach ( array_keys( $_GET ) as $key ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only.
		if ( in_array( $key, array( 'min_price', 'max_price', 'bf_sale' ), true ) || 0 === strpos( $key, 'filter_' ) ) {
			++$count;
		}
	}
	return $count;
}

/**
 * Toolbar above the product grid.
 */
function bangla_fashion_shop_toolbar() {
	$total  = (int) wc_get_loop_prop( 'total' );
	$active = bangla_fashion_active_filters();
	/* translators: %s: number of products. */
	$count = sprintf( _n( '%s product', '%s products', $total, 'bangla-fashion' ), number_format_i18n( $total ) );
	if ( bangla_fashion_option( 'bf_bangla_digits' ) ) {
		$count = bangla_fashion_to_bangla_digits( $count );
	}
	?>
	<div class="bf-shopbar">
		<div class="bf-shopbar__left">
			<button type="button" class="bf-filter-button" data-bf-open="bf-filter" aria-controls="bf-filter" aria-expanded="false">
				<?php echo bangla_fashion_icon( 'filter', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
				<span><?php esc_html_e( 'Filter', 'bangla-fashion' ); ?></span>
				<?php if ( $active ) : ?>
					<span class="bf-filter-button__count"><?php echo esc_html( bangla_fashion_option( 'bf_bangla_digits' ) ? bangla_fashion_to_bangla_digits( (string) $active ) : (string) $active ); ?></span>
				<?php endif; ?>
			</button>
			<p class="bf-shopbar__count" role="status"><?php echo esc_html( $count ); ?></p>
		</div>
		<div class="bf-shopbar__right">
			<span class="bf-shopbar__label" aria-hidden="true"><?php esc_html_e( 'Sort by:', 'bangla-fashion' ); ?></span>
			<?php woocommerce_catalog_ordering(); ?>
		</div>
	</div>
	<?php
}

/**
 * Hidden inputs that keep the current sort order and search when the
 * filter form is sent.
 */
function bangla_fashion_filter_keep_fields() {
	foreach ( array( 'orderby', 's', 'post_type' ) as $key ) {
		if ( isset( $_GET[ $key ] ) && '' !== $_GET[ $key ] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only.
			printf( '<input type="hidden" name="%1$s" value="%2$s">', esc_attr( $key ), esc_attr( sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
	}
}

/**
 * URL of the current archive without query arguments.
 *
 * @return string
 */
function bangla_fashion_archive_base_url() {
	if ( is_product_taxonomy() ) {
		$link = get_term_link( get_queried_object() );
		if ( is_string( $link ) ) {
			return $link;
		}
	}
	return bangla_fashion_shop_url();
}

/**
 * Filter drawer, printed in the footer.
 */
function bangla_fashion_filter_drawer() {
	$base    = bangla_fashion_archive_base_url();
	$current = is_product_category() ? get_queried_object_id() : 0;
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only filters.
	$min = isset( $_GET['min_price'] ) ? absint( $_GET['min_price'] ) : '';
	$max = isset( $_GET['max_price'] ) ? absint( $_GET['max_price'] ) : '';
	// phpcs:enable
	$attributes = array();
	foreach ( wc_get_attribute_taxonomies() as $tax ) {
		$name  = wc_attribute_taxonomy_name( $tax->attribute_name );
		$terms = get_terms(
			array(
				'taxonomy'   => $name,
				'hide_empty' => true,
			)
		);
		if ( is_array( $terms ) && $terms ) {
			$attributes[ $tax->attribute_name ] = array( $tax->attribute_label, $terms );
		}
	}
	?>
	<div id="bf-filter" class="bf-drawer bf-drawer--filter" hidden>
		<div class="bf-drawer__backdrop" data-bf-close></div>
		<div class="bf-drawer__panel" role="dialog" aria-modal="true" aria-labelledby="bf-filter-title">
			<div class="bf-drawer__head">
				<span class="bf-drawer__title" id="bf-filter-title"><?php esc_html_e( 'Filter', 'bangla-fashion' ); ?></span>
				<button type="button" class="bf-icon-button" data-bf-close>
					<?php echo bangla_fashion_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
					<span class="screen-reader-text"><?php esc_html_e( 'Close', 'bangla-fashion' ); ?></span>
				</button>
			</div>

			<?php $cats = bangla_fashion_nav_categories( 30 ); ?>
			<?php if ( $cats ) : ?>
				<div class="bf-filter__group">
					<h3 class="bf-filter__title"><?php esc_html_e( 'Category', 'bangla-fashion' ); ?></h3>
					<ul class="bf-filter__cats">
						<li><a href="<?php echo esc_url( bangla_fashion_shop_url() ); ?>"<?php echo is_shop() ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'All products', 'bangla-fashion' ); ?></a></li>
						<?php foreach ( $cats as $term ) : ?>
							<li><a href="<?php echo esc_url( get_term_link( $term ) ); ?>"<?php echo $current === $term->term_id ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $term->name ); ?> <span>(<?php echo esc_html( number_format_i18n( $term->count ) ); ?>)</span></a></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>

			<form class="bf-filter__form" method="get" action="<?php echo esc_url( $base ); ?>">
				<?php bangla_fashion_filter_keep_fields(); ?>
				<div class="bf-filter__group">
					<h3 class="bf-filter__title"><?php esc_html_e( 'Price', 'bangla-fashion' ); ?></h3>
					<div class="bf-filter__price">
						<label><span class="screen-reader-text"><?php esc_html_e( 'Minimum price', 'bangla-fashion' ); ?></span><input type="number" name="min_price" min="0" inputmode="numeric" value="<?php echo esc_attr( $min ); ?>" placeholder="<?php esc_attr_e( 'Min', 'bangla-fashion' ); ?>"></label>
						<span aria-hidden="true">–</span>
						<label><span class="screen-reader-text"><?php esc_html_e( 'Maximum price', 'bangla-fashion' ); ?></span><input type="number" name="max_price" min="0" inputmode="numeric" value="<?php echo esc_attr( $max ); ?>" placeholder="<?php esc_attr_e( 'Max', 'bangla-fashion' ); ?>"></label>
					</div>
				</div>

				<?php foreach ( $attributes as $slug => $attribute ) : ?>
					<?php
					$key    = 'filter_' . $slug;
					$chosen = isset( $_GET[ $key ] ) ? array_map( 'sanitize_title', explode( ',', sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
					?>
					<fieldset class="bf-filter__group">
						<legend class="bf-filter__title"><?php echo esc_html( $attribute[0] ); ?></legend>
						<div class="bf-filter__chips" data-bf-join="<?php echo esc_attr( $key ); ?>">
							<?php foreach ( $attribute[1] as $term ) : ?>
								<?php $color = 'color' === $slug || 'colour' === $slug ? bangla_fashion_swatch_color( $term ) : ''; ?>
								<label class="bf-chip">
									<input type="checkbox" value="<?php echo esc_attr( $term->slug ); ?>" <?php checked( in_array( $term->slug, $chosen, true ) ); ?>>
									<span>
										<?php if ( $color ) : ?>
											<i class="bf-swatch" style="--bf-swatch: <?php echo esc_attr( $color ); ?>"></i>
										<?php endif; ?>
										<?php echo esc_html( $term->name ); ?>
									</span>
								</label>
							<?php endforeach; ?>
							<input type="hidden" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( implode( ',', $chosen ) ); ?>" disabled>
						</div>
					</fieldset>
				<?php endforeach; ?>

				<div class="bf-filter__group">
					<label class="bf-chip">
						<input type="checkbox" name="bf_sale" value="1" <?php checked( ! empty( $_GET['bf_sale'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>>
						<span><?php esc_html_e( 'On sale', 'bangla-fashion' ); ?></span>
					</label>
				</div>

				<div class="bf-filter__actions">
					<a class="bf-button bf-button--outline" href="<?php echo esc_url( $base ); ?>"><?php esc_html_e( 'Clear', 'bangla-fashion' ); ?></a>
					<button type="submit" class="bf-button"><?php esc_html_e( 'Show products', 'bangla-fashion' ); ?></button>
				</div>
			</form>
		</div>
	</div>
	<?php
}

/**
 * CSS colour for a colour term: term meta "color" or "bf_color" when set,
 * otherwise a common colour name or a hex slug.
 *
 * @param WP_Term $term Colour term.
 * @return string Colour, or ''.
 */
function bangla_fashion_swatch_color( $term ) {
	foreach ( array( 'bf_color', 'color', 'product_attribute_color' ) as $meta ) {
		$value = sanitize_hex_color( (string) get_term_meta( $term->term_id, $meta, true ) );
		if ( $value ) {
			return $value;
		}
	}
	$names = array(
		'black'  => '#222222',
		'white'  => '#ffffff',
		'red'    => '#de4038',
		'maroon' => '#7a1f1f',
		'pink'   => '#f4a7b9',
		'orange' => '#f08a3c',
		'yellow' => '#f2c94c',
		'green'  => '#5b8c5a',
		'olive'  => '#7a7a52',
		'blue'   => '#4f74b8',
		'navy'   => '#283a5e',
		'purple' => '#7d5ba6',
		'brown'  => '#8a5a3b',
		'beige'  => '#e6d5b8',
		'cream'  => '#fff8f6',
		'gray'   => '#9a9a98',
		'grey'   => '#9a9a98',
		'silver' => '#c8c8c8',
		'gold'   => '#c9a227',
	);
	$slug = strtolower( $term->slug );
	if ( isset( $names[ $slug ] ) ) {
		return $names[ $slug ];
	}
	$hex = sanitize_hex_color( '#' . ltrim( $slug, '#' ) );
	return $hex ? $hex : '';
}

/**
 * Colour swatches under the price on product cards: up to four, then +N.
 */
function bangla_fashion_card_swatches() {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return;
	}
	$terms = array();
	foreach ( array( 'pa_color', 'pa_colour' ) as $taxonomy ) {
		if ( taxonomy_exists( $taxonomy ) ) {
			$found = wc_get_product_terms( $product->get_id(), $taxonomy, array( 'fields' => 'all' ) );
			if ( $found ) {
				$terms = $found;
				break;
			}
		}
	}
	$colors = array();
	foreach ( $terms as $term ) {
		$color = bangla_fashion_swatch_color( $term );
		if ( $color ) {
			$colors[ $term->name ] = $color;
		}
	}
	if ( ! $colors ) {
		return;
	}
	$extra = count( $colors ) - 4;
	echo '<span class="bf-swatches">';
	foreach ( array_slice( $colors, 0, 4, true ) as $name => $color ) {
		printf( '<i class="bf-swatch" style="--bf-swatch: %1$s" title="%2$s"></i>', esc_attr( $color ), esc_attr( $name ) );
	}
	if ( $extra > 0 ) {
		printf( '<span class="bf-swatches__more">+%s</span>', esc_html( number_format_i18n( $extra ) ) );
	}
	printf( '<span class="screen-reader-text">%s</span>', esc_html( implode( ', ', array_keys( $colors ) ) ) );
	echo '</span>';
}
