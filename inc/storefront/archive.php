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
		if ( in_array( $key, array( 'min_price', 'max_price', 'bf_sale', 'bf_stock', 'product_brand' ), true ) || 0 === strpos( $key, 'filter_' ) ) {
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
 * Product IDs query args limited to the current category, for counts.
 *
 * @return array<int, array<string, mixed>>
 */
function bangla_fashion_filter_tax_scope() {
	if ( is_product_category() ) {
		return array(
			array(
				'taxonomy' => 'product_cat',
				'field'    => 'term_id',
				'terms'    => array( get_queried_object_id() ),
			),
		);
	}
	return array();
}

/**
 * Number of products with a stock status in the current scope.
 *
 * @param string $status instock or outofstock.
 * @return int
 */
function bangla_fashion_stock_count( $status ) {
	$query = new WP_Query(
		array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'tax_query'      => bangla_fashion_filter_tax_scope(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- count only.
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- count only.
				array(
					'key'   => '_stock_status',
					'value' => $status,
				),
			),
		)
	);
	return (int) $query->found_posts;
}

/**
 * Highest product price in the shop, rounded up.
 *
 * @return int
 */
function bangla_fashion_highest_price() {
	global $wpdb;
	$max = wp_cache_get( 'bf_highest_price', 'bangla_fashion' );
	if ( false === $max ) {
		$max = (float) $wpdb->get_var( "SELECT MAX(max_price) FROM {$wpdb->wc_product_meta_lookup}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- cached below.
		wp_cache_set( 'bf_highest_price', $max, 'bangla_fashion', HOUR_IN_SECONDS );
	}
	return (int) ceil( (float) $max );
}

add_action( 'woocommerce_product_query', 'bangla_fashion_stock_query' );

/**
 * bf_stock=instock,outofstock limits the shop to those stock statuses.
 *
 * @param WP_Query $query Product query.
 */
function bangla_fashion_stock_query( $query ) {
	if ( empty( $_GET['bf_stock'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filter.
		return;
	}
	$wanted = array_intersect( array( 'instock', 'outofstock' ), explode( ',', sanitize_text_field( wp_unslash( $_GET['bf_stock'] ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! $wanted ) {
		return;
	}
	$meta   = (array) $query->get( 'meta_query' );
	$meta[] = array(
		'key'     => '_stock_status',
		'value'   => array_values( $wanted ),
		'compare' => 'IN',
	);
	$query->set( 'meta_query', $meta );
}

/**
 * Values chosen for a comma-list filter in the URL.
 *
 * @param string $key Query key.
 * @return string[]
 */
function bangla_fashion_chosen( $key ) {
	if ( empty( $_GET[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only.
		return array();
	}
	return array_map( 'sanitize_title', explode( ',', sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
}

/**
 * Filter drawer, printed in the footer: accordion sections for
 * availability, price, category, colour, size and brand.
 */
function bangla_fashion_filter_drawer() {
	$base    = bangla_fashion_archive_base_url();
	$current = is_product_category() ? get_queried_object_id() : 0;
	$digits  = bangla_fashion_option( 'bf_bangla_digits' );
	$num     = function ( $n ) use ( $digits ) {
		$text = number_format_i18n( $n );
		return $digits ? bangla_fashion_to_bangla_digits( $text ) : $text;
	};
	$high   = max( 1, bangla_fashion_highest_price() );
	$symbol = html_entity_decode( get_woocommerce_currency_symbol() );
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only filters.
	$min = isset( $_GET['min_price'] ) ? absint( $_GET['min_price'] ) : 0;
	$max = isset( $_GET['max_price'] ) ? min( $high, absint( $_GET['max_price'] ) ) : $high;
	$on_sale = ! empty( $_GET['bf_sale'] );
	// phpcs:enable
	$stock = bangla_fashion_chosen( 'bf_stock' );

	$sections = array();
	foreach ( wc_get_attribute_taxonomies() as $tax ) {
		$terms = get_terms(
			array(
				'taxonomy'   => wc_attribute_taxonomy_name( $tax->attribute_name ),
				'hide_empty' => true,
			)
		);
		if ( is_array( $terms ) && $terms ) {
			$sections[] = array( 'filter_' . $tax->attribute_name, $tax->attribute_label, $terms, in_array( $tax->attribute_name, array( 'color', 'colour' ), true ) );
		}
	}
	if ( taxonomy_exists( 'product_brand' ) ) {
		$brands = get_terms(
			array(
				'taxonomy'   => 'product_brand',
				'hide_empty' => true,
			)
		);
		if ( is_array( $brands ) && $brands ) {
			$sections[] = array( 'product_brand', __( 'Brand', 'bangla-fashion' ), $brands, false );
		}
	}
	$cats = bangla_fashion_nav_categories( 30 );
	$plus = '<span class="bf-acc__sign" aria-hidden="true"></span>';
	?>
	<div id="bf-filter" class="bf-drawer bf-drawer--filter" hidden>
		<div class="bf-drawer__backdrop" data-bf-close></div>
		<div class="bf-drawer__panel" role="dialog" aria-modal="true" aria-labelledby="bf-filter-title">
			<div class="bf-drawer__head">
				<span class="bf-drawer__title" id="bf-filter-title"><?php esc_html_e( 'Filter', 'bangla-fashion' ); ?></span>
				<?php if ( bangla_fashion_active_filters() ) : ?>
					<a class="bf-filter__clear" href="<?php echo esc_url( $base ); ?>"><?php esc_html_e( 'Clear all', 'bangla-fashion' ); ?></a>
				<?php endif; ?>
				<button type="button" class="bf-icon-button" data-bf-close>
					<?php echo bangla_fashion_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
					<span class="screen-reader-text"><?php esc_html_e( 'Close', 'bangla-fashion' ); ?></span>
				</button>
			</div>

			<form class="bf-filter__form" method="get" action="<?php echo esc_url( $base ); ?>">
				<?php bangla_fashion_filter_keep_fields(); ?>
				<div class="bf-filter__body">
					<details class="bf-acc" open>
						<summary><?php esc_html_e( 'Availability', 'bangla-fashion' ); ?><?php echo $plus; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static. ?></summary>
						<div class="bf-acc__body" data-bf-join="bf_stock">
							<?php foreach ( array( 'instock' => __( 'In stock', 'bangla-fashion' ), 'outofstock' => __( 'Out of stock', 'bangla-fashion' ) ) as $status => $label ) : ?>
								<label class="bf-check"><input type="checkbox" value="<?php echo esc_attr( $status ); ?>" <?php checked( in_array( $status, $stock, true ) ); ?>><span class="bf-check__label"><?php echo esc_html( $label ); ?></span><span class="bf-check__count"><?php echo esc_html( $num( bangla_fashion_stock_count( $status ) ) ); ?></span></label>
							<?php endforeach; ?>
							<input type="hidden" name="bf_stock" value="<?php echo esc_attr( implode( ',', $stock ) ); ?>" disabled>
							<label class="bf-check"><input type="checkbox" name="bf_sale" value="1" <?php checked( $on_sale ); ?>><span class="bf-check__label"><?php esc_html_e( 'On sale', 'bangla-fashion' ); ?></span></label>
						</div>
					</details>

					<details class="bf-acc" open>
						<summary><?php esc_html_e( 'Price', 'bangla-fashion' ); ?><?php echo $plus; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static. ?></summary>
						<div class="bf-acc__body bf-price" data-bf-price data-max="<?php echo esc_attr( $high ); ?>">
							<p class="bf-price__note">
								<?php
								/* translators: %s: highest price. */
								echo esc_html( sprintf( __( 'The highest price is %s', 'bangla-fashion' ), $symbol . $num( $high ) ) );
								?>
							</p>
							<div class="bf-price__range">
								<input type="range" min="0" max="<?php echo esc_attr( $high ); ?>" step="1" value="<?php echo esc_attr( $min ); ?>" data-bf-range="min" aria-label="<?php esc_attr_e( 'Minimum price', 'bangla-fashion' ); ?>">
								<input type="range" min="0" max="<?php echo esc_attr( $high ); ?>" step="1" value="<?php echo esc_attr( $max ); ?>" data-bf-range="max" aria-label="<?php esc_attr_e( 'Maximum price', 'bangla-fashion' ); ?>">
							</div>
							<div class="bf-price__fields">
								<label><span aria-hidden="true"><?php echo esc_html( $symbol ); ?></span><span class="screen-reader-text"><?php esc_html_e( 'Minimum price', 'bangla-fashion' ); ?></span><input type="number" name="min_price" min="0" max="<?php echo esc_attr( $high ); ?>" inputmode="numeric" value="<?php echo esc_attr( $min ); ?>" data-bf-field="min"></label>
								<label><span aria-hidden="true"><?php echo esc_html( $symbol ); ?></span><span class="screen-reader-text"><?php esc_html_e( 'Maximum price', 'bangla-fashion' ); ?></span><input type="number" name="max_price" min="0" max="<?php echo esc_attr( $high ); ?>" inputmode="numeric" value="<?php echo esc_attr( $max ); ?>" data-bf-field="max"></label>
							</div>
						</div>
					</details>

					<?php if ( $cats ) : ?>
						<details class="bf-acc"<?php echo $current ? ' open' : ''; ?>>
							<summary><?php esc_html_e( 'Category', 'bangla-fashion' ); ?><?php echo $plus; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static. ?></summary>
							<ul class="bf-acc__body bf-filter__cats">
								<li><a href="<?php echo esc_url( bangla_fashion_shop_url() ); ?>"<?php echo is_shop() ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'All products', 'bangla-fashion' ); ?></a></li>
								<?php foreach ( $cats as $term ) : ?>
									<li><a href="<?php echo esc_url( get_term_link( $term ) ); ?>"<?php echo $current === $term->term_id ? ' aria-current="page"' : ''; ?>><span><?php echo esc_html( $term->name ); ?></span><span class="bf-check__count"><?php echo esc_html( $num( $term->count ) ); ?></span></a></li>
								<?php endforeach; ?>
							</ul>
						</details>
					<?php endif; ?>

					<?php foreach ( $sections as $section ) : ?>
						<?php
						list( $key, $label, $terms, $is_color ) = $section;
						$chosen = bangla_fashion_chosen( $key );
						?>
						<details class="bf-acc"<?php echo $chosen ? ' open' : ''; ?>>
							<summary><?php echo esc_html( $label ); ?><?php echo $plus; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static. ?></summary>
							<div class="bf-acc__body" data-bf-join="<?php echo esc_attr( $key ); ?>">
								<?php foreach ( $terms as $term ) : ?>
									<?php $color = $is_color ? bangla_fashion_swatch_color( $term ) : ''; ?>
									<label class="bf-check">
										<input type="checkbox" value="<?php echo esc_attr( $term->slug ); ?>" <?php checked( in_array( $term->slug, $chosen, true ) ); ?>>
										<span class="bf-check__label">
											<?php if ( $color ) : ?>
												<i class="bf-swatch" style="--bf-swatch: <?php echo esc_attr( $color ); ?>"></i>
											<?php endif; ?>
											<?php echo esc_html( $term->name ); ?>
										</span>
										<span class="bf-check__count"><?php echo esc_html( $num( $term->count ) ); ?></span>
									</label>
								<?php endforeach; ?>
								<input type="hidden" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( implode( ',', $chosen ) ); ?>" disabled>
							</div>
						</details>
					<?php endforeach; ?>
				</div>

				<div class="bf-filter__actions">
					<button type="submit" class="bf-button"><?php esc_html_e( 'Apply', 'bangla-fashion' ); ?></button>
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
