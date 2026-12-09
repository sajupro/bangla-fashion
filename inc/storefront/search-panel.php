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
	?>
	<div class="bf-search-panel" id="bf-search-panel" hidden data-bf-endpoint="<?php echo esc_url( rest_url( 'bangla-fashion/v1/search' ) ); ?>">
		<div class="bf-wrap bf-search-panel__inner bf-search-panel__live" aria-live="polite" hidden></div>
		<div class="bf-wrap bf-search-panel__inner bf-search-panel__default">
			<?php if ( $products ) : ?>
				<div class="bf-search-panel__products">
					<h2 class="bf-search-panel__title"><?php esc_html_e( 'Most searched products', 'bangla-fashion' ); ?></h2>
					<ul class="bf-search-panel__grid">
						<?php foreach ( $products as $item ) : ?>
							<?php bangla_fashion_search_card( $item ); ?>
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
}

/**
 * One small product card for the search panel.
 *
 * @param WC_Product $item Product.
 */
function bangla_fashion_search_card( $item ) {
	global $product;
	$saved   = $product;
	$product = $item; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- restored below.
	?>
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
		<?php
		bangla_fashion_search_quick_add( $item );
		bangla_fashion_card_swatches();
		?>
	</li>
	<?php
	$product = $saved; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
}

/**
 * Round bag button on a search card: adds simple products straight to the
 * cart (WooCommerce AJAX, which opens the cart drawer), links others.
 *
 * @param WC_Product $item Product.
 */
function bangla_fashion_search_quick_add( $item ) {
	$label = sprintf(
		/* translators: %s: product name. */
		__( 'Add %s to cart', 'bangla-fashion' ),
		$item->get_name()
	);
	if ( $item->is_type( 'simple' ) && $item->is_purchasable() && $item->is_in_stock() ) {
		printf(
			'<a class="bf-sp-quick add_to_cart_button ajax_add_to_cart" href="%1$s" data-quantity="1" data-product_id="%2$d" data-product_sku="%3$s" aria-label="%4$s" rel="nofollow">%5$s</a>',
			esc_url( $item->add_to_cart_url() ),
			absint( $item->get_id() ),
			esc_attr( $item->get_sku() ),
			esc_attr( $label ),
			bangla_fashion_icon( 'bag', 20 ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
		);
		return;
	}
	printf(
		'<a class="bf-sp-quick" href="%1$s" aria-label="%2$s">%3$s</a>',
		esc_url( $item->get_permalink() ),
		esc_attr( $label ),
		bangla_fashion_icon( 'bag', 20 ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
	);
}

add_action( 'rest_api_init', 'bangla_fashion_search_route' );

/**
 * Live search endpoint: GET /wp-json/bangla-fashion/v1/search?q=…&cat=…
 */
function bangla_fashion_search_route() {
	register_rest_route(
		'bangla-fashion/v1',
		'/search',
		array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => 'bangla_fashion_live_search',
			'args'                => array(
				'q'   => array(
					'type'              => 'string',
					'required'          => true,
					'sanitize_callback' => function ( $value ) {
						return sanitize_text_field( (string) $value );
					},
				),
				'cat' => array(
					'type'              => 'string',
					'default'           => '',
					'sanitize_callback' => function ( $value ) {
						return sanitize_title( (string) $value );
					},
				),
			),
		)
	);
}

/**
 * Live search results as panel HTML.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function bangla_fashion_live_search( $request ) {
	$q   = trim( (string) $request['q'] );
	$cat = (string) $request['cat'];
	if ( function_exists( 'mb_substr' ) ) {
		$q = mb_substr( $q, 0, 80 );
	}
	$tax = array(
		array(
			'taxonomy' => 'product_visibility',
			'field'    => 'name',
			'terms'    => array( 'exclude-from-search' ),
			'operator' => 'NOT IN',
		),
	);
	if ( '' !== $cat ) {
		$tax[] = array(
			'taxonomy' => 'product_cat',
			'field'    => 'slug',
			'terms'    => array( $cat ),
		);
	}
	$query    = new WP_Query(
		array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			's'              => $q,
			'posts_per_page' => 5,
			'tax_query'      => $tax, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- five results.
			'no_found_rows'  => false,
		)
	);
	$products = array_filter( array_map( 'wc_get_product', $query->posts ) );

	$suggestions = array( $q );
	foreach ( $products as $item ) {
		$suggestions[] = $item->get_name();
	}
	$suggestions = array_slice( array_unique( $suggestions ), 0, 6 );
	$collections = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'name__like' => $q,
			'hide_empty' => true,
			'number'     => 4,
		)
	);
	if ( is_wp_error( $collections ) ) {
		$collections = array();
	}
	$all_url     = add_query_arg(
		array_filter(
			array(
				's'           => $q,
				'post_type'   => 'product',
				'product_cat' => $cat,
			)
		),
		home_url( '/' )
	);

	ob_start();
	?>
	<div class="bf-search-panel__products">
		<h2 class="bf-search-panel__title"><?php esc_html_e( 'Related products', 'bangla-fashion' ); ?></h2>
		<?php if ( $products ) : ?>
			<ul class="bf-search-panel__grid">
				<?php
				foreach ( $products as $item ) {
					bangla_fashion_search_card( $item );
				}
				?>
			</ul>
			<a class="bf-button bf-search-panel__all" href="<?php echo esc_url( $all_url ); ?>">
				<?php
				/* translators: %s: search words. */
				echo esc_html( sprintf( __( 'See all results for "%s"', 'bangla-fashion' ), $q ) );
				echo bangla_fashion_icon( 'arrow', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
				?>
			</a>
		<?php else : ?>
			<p class="bf-search-panel__empty"><?php esc_html_e( 'No products found. Try another word.', 'bangla-fashion' ); ?></p>
		<?php endif; ?>
	</div>
	<div class="bf-search-panel__keywords">
		<h2 class="bf-search-panel__title"><?php esc_html_e( 'Suggestions', 'bangla-fashion' ); ?></h2>
		<ul>
			<?php foreach ( $suggestions as $word ) : ?>
				<li><a class="bf-suggestion" href="<?php echo esc_url( add_query_arg( array( 's' => $word, 'post_type' => 'product' ), home_url( '/' ) ) ); ?>"><?php echo bangla_fashion_icon( 'search', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span><?php echo esc_html( $word ); ?></span></a></li>
			<?php endforeach; ?>
		</ul>
		<?php if ( $collections ) : ?>
			<h2 class="bf-search-panel__title"><?php esc_html_e( 'Collections', 'bangla-fashion' ); ?></h2>
			<ul>
				<?php foreach ( $collections as $term ) : ?>
					<li><a href="<?php echo esc_url( get_term_link( $term ) ); ?>"><?php echo esc_html( $term->name ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
	<?php
	$response = new WP_REST_Response( array( 'html' => ob_get_clean() ) );
	$response->header( 'Cache-Control', 'public, max-age=300' );
	return $response;
}
