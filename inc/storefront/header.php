<?php
/**
 * Storefront header: a top bar with an announcement, then the logo, a
 * product search, account and cart, then a bar of product categories.
 * On phones the categories and menu move into a drawer.
 *
 * @package BanglaFashion
 */

defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', 'bangla_fashion_register_menus', 20 );

/**
 * Menu locations used by the storefront header and footer.
 */
function bangla_fashion_register_menus() {
	register_nav_menus(
		array(
			'bf_topbar'     => __( 'Top bar links (Bangla Fashion header)', 'bangla-fashion' ),
			'bf_categories' => __( 'Category bar (Bangla Fashion header)', 'bangla-fashion' ),
			'bf_footer_1'   => __( 'Footer: Shop column', 'bangla-fashion' ),
			'bf_footer_2'   => __( 'Footer: Help column', 'bangla-fashion' ),
		)
	);
}

add_action( 'wp', 'bangla_fashion_replace_header', 20 );

/**
 * Swap the GeneratePress header and navigation for the storefront header.
 */
function bangla_fashion_replace_header() {
	if ( ! bangla_fashion_storefront( 'header' ) ) {
		return;
	}
	remove_action( 'generate_header', 'generate_construct_header' );
	remove_action( 'generate_before_header', 'generate_top_bar', 5 );
	remove_action( 'generate_before_header', 'generate_add_navigation_before_header', 5 );
	remove_action( 'generate_after_header', 'generate_add_navigation_after_header', 5 );
	remove_action( 'generate_after_header', 'generate_menu_plus_mobile_header', 5 );
	remove_action( 'wp_footer', 'generate_slideout_navigation', 0 );
	add_action( 'generate_header', 'bangla_fashion_header' );
}

/**
 * Number of items in the cart.
 *
 * @return int
 */
function bangla_fashion_cart_count() {
	return ( function_exists( 'WC' ) && WC()->cart ) ? (int) WC()->cart->get_cart_contents_count() : 0;
}

/**
 * Cart count badge, also sent as a WooCommerce cart fragment.
 *
 * @return string
 */
function bangla_fashion_cart_count_html() {
	$count = bangla_fashion_cart_count();
	$shown = bangla_fashion_option( 'bf_bangla_digits' ) ? bangla_fashion_to_bangla_digits( (string) $count ) : (string) $count;
	return sprintf(
		'<span class="bf-cart-count%1$s" aria-hidden="true">%2$s</span>',
		$count ? '' : ' is-empty',
		esc_html( $shown )
	);
}

add_filter( 'woocommerce_add_to_cart_fragments', 'bangla_fashion_cart_fragment' );

/**
 * Update the cart badge after an AJAX add to cart.
 *
 * @param array $fragments Fragments keyed by selector.
 * @return array
 */
function bangla_fashion_cart_fragment( $fragments ) {
	$fragments['span.bf-cart-count'] = bangla_fashion_cart_count_html();
	return $fragments;
}

/**
 * The shop logo. Uses the "Header logo" from the Customizer (the brand's
 * horizontal logo), then the Site Identity logo, then the site name. The
 * logo file is shown as uploaded: never resized out of proportion,
 * recoloured or retyped.
 *
 * @param string $context header or footer.
 */
function bangla_fashion_logo( $context = 'header' ) {
	$id = absint( bangla_fashion_option( 'bf_header_logo' ) );
	if ( ! $id ) {
		$id = absint( get_theme_mod( 'custom_logo' ) );
	}
	if ( $id && wp_attachment_is_image( $id ) ) {
		printf(
			'<a class="bf-logo-link" href="%1$s" rel="home">%2$s</a>',
			esc_url( home_url( '/' ) ),
			wp_get_attachment_image( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core markup.
				$id,
				'medium_large',
				false,
				array(
					'class'         => 'bf-logo-img',
					'alt'           => get_bloginfo( 'name' ),
					'loading'       => 'header' === $context ? 'eager' : 'lazy',
					'fetchpriority' => 'header' === $context ? 'high' : 'auto',
					'sizes'         => '240px',
				)
			)
		);
		return;
	}
	printf(
		'<a class="bf-logo-text" href="%1$s" rel="home">%2$s</a>',
		esc_url( home_url( '/' ) ),
		esc_html( get_bloginfo( 'name' ) )
	);
}

/**
 * Category links: the "Category bar" menu when one is assigned, otherwise
 * the shop's own categories.
 *
 * @param string $context bar or drawer.
 */
function bangla_fashion_category_links( $context ) {
	if ( has_nav_menu( 'bf_categories' ) ) {
		wp_nav_menu(
			array(
				'theme_location' => 'bf_categories',
				'container'      => false,
				'menu_class'     => 'bf-cat-menu bf-cat-menu--' . $context,
				'depth'          => 'bar' === $context ? 2 : 1,
				'fallback_cb'    => false,
			)
		);
		return;
	}

	$current = is_product_category() ? get_queried_object_id() : 0;
	echo '<ul class="bf-cat-menu bf-cat-menu--' . esc_attr( $context ) . '">';
	printf(
		'<li class="%1$s"><a href="%2$s">%3$s</a></li>',
		( function_exists( 'is_shop' ) && is_shop() ) ? 'current-menu-item' : '',
		esc_url( bangla_fashion_shop_url() ),
		esc_html__( 'All products', 'bangla-fashion' )
	);
	foreach ( bangla_fashion_nav_categories() as $term ) {
		printf(
			'<li class="%1$s"><a href="%2$s">%3$s</a></li>',
			$current === $term->term_id ? 'current-menu-item' : '',
			esc_url( get_term_link( $term ) ),
			esc_html( $term->name )
		);
	}
	echo '</ul>';
}

/**
 * The primary menu (About, Contact and so on).
 *
 * @param string $context bar or drawer.
 */
function bangla_fashion_primary_links( $context ) {
	if ( ! has_nav_menu( 'primary' ) ) {
		return;
	}
	wp_nav_menu(
		array(
			'theme_location' => 'primary',
			'container'      => false,
			'menu_class'     => 'bf-page-menu bf-page-menu--' . $context,
			'depth'          => 1,
			'fallback_cb'    => false,
		)
	);
}

/**
 * Top bar links: the "Top bar" menu, or a phone and WhatsApp link.
 */
function bangla_fashion_topbar_links() {
	if ( has_nav_menu( 'bf_topbar' ) ) {
		wp_nav_menu(
			array(
				'theme_location' => 'bf_topbar',
				'container'      => false,
				'menu_class'     => 'bf-topbar__menu',
				'depth'          => 1,
				'fallback_cb'    => false,
			)
		);
		return;
	}
	$phone = trim( (string) bangla_fashion_option( 'bf_topbar_phone' ) );
	if ( '' === $phone ) {
		$phone = trim( (string) bangla_fashion_option( 'bf_whatsapp_number' ) );
	}
	echo '<ul class="bf-topbar__menu">';
	if ( '' !== $phone ) {
		printf(
			'<li><a href="%1$s">%2$s<span>%3$s</span></a></li>',
			esc_url( 'tel:' . preg_replace( '/[^\d+]/', '', bangla_fashion_to_western_digits( $phone ) ) ),
			bangla_fashion_icon( 'phone', 14 ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
			esc_html( bangla_fashion_option( 'bf_bangla_digits' ) ? bangla_fashion_to_bangla_digits( $phone ) : $phone )
		);
	}
	$whatsapp = function_exists( 'bangla_fashion_whatsapp_link' ) ? bangla_fashion_whatsapp_link() : '';
	if ( '' !== $whatsapp ) {
		printf( '<li><a href="%1$s" target="_blank" rel="noopener">%2$s</a></li>', esc_url( $whatsapp ), esc_html__( 'Help', 'bangla-fashion' ) );
	}
	echo '</ul>';
}

/**
 * Product search with a category picker.
 *
 * @param string $id Unique id for the input.
 */
function bangla_fashion_search_form( $id ) {
	$terms   = class_exists( 'WooCommerce' ) ? bangla_fashion_nav_categories( 20 ) : array();
	$current = isset( $_GET['product_cat'] ) ? sanitize_title( wp_unslash( $_GET['product_cat'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only search.
	?>
	<form role="search" method="get" class="bf-search<?php echo $terms ? ' bf-search--cats' : ''; ?>" action="<?php echo esc_url( home_url( '/' ) ); ?>">
		<?php if ( $terms ) : ?>
			<label class="screen-reader-text" for="<?php echo esc_attr( $id ); ?>-cat"><?php esc_html_e( 'Category', 'bangla-fashion' ); ?></label>
			<select class="bf-search__cat" id="<?php echo esc_attr( $id ); ?>-cat" name="product_cat">
				<option value=""><?php esc_html_e( 'All categories', 'bangla-fashion' ); ?></option>
				<?php foreach ( $terms as $term ) : ?>
					<option value="<?php echo esc_attr( $term->slug ); ?>" <?php selected( $current, $term->slug ); ?>><?php echo esc_html( $term->name ); ?></option>
				<?php endforeach; ?>
			</select>
		<?php endif; ?>
		<label class="screen-reader-text" for="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Search products', 'bangla-fashion' ); ?></label>
		<input type="search" id="<?php echo esc_attr( $id ); ?>" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'What are you looking for?', 'bangla-fashion' ); ?>" autocomplete="off">
		<button type="button" class="bf-search__clear" data-bf-search-clear hidden><?php esc_html_e( 'Clear', 'bangla-fashion' ); ?></button>
		<input type="hidden" name="post_type" value="product">
		<button type="submit" aria-label="<?php esc_attr_e( 'Search', 'bangla-fashion' ); ?>"><?php echo bangla_fashion_icon( 'search', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></button>
	</form>
	<?php
}

/**
 * Link to the shop filtered to products on sale.
 *
 * @return string
 */
function bangla_fashion_sale_url() {
	return add_query_arg( 'bf_sale', '1', bangla_fashion_shop_url() );
}

add_action( 'woocommerce_product_query', 'bangla_fashion_sale_query' );

/**
 * Show only products on sale when the shop URL carries bf_sale=1.
 *
 * @param WP_Query $query Product query.
 */
function bangla_fashion_sale_query( $query ) {
	if ( empty( $_GET['bf_sale'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filter.
		return;
	}
	$ids = wc_get_product_ids_on_sale();
	$query->set( 'post__in', $ids ? array_map( 'absint', $ids ) : array( 0 ) );
}

/**
 * Print the storefront header: top bar, main row, navigation row.
 */
function bangla_fashion_header() {
	$announcement = trim( (string) bangla_fashion_option( 'bf_announcement' ) );
	$store_url    = trim( (string) bangla_fashion_option( 'bf_store_url' ) );
	$store_label  = trim( (string) bangla_fashion_option( 'bf_store_label' ) );
	$sale_label   = trim( (string) bangla_fashion_option( 'bf_sale_label' ) );
	$social       = function_exists( 'bangla_fashion_social_links' ) ? bangla_fashion_social_links() : array();
	$has_wc       = class_exists( 'WooCommerce' );
	?>
	<div class="bf-topbar">
		<div class="bf-wrap bf-topbar__inner">
			<div class="bf-topbar__left"><?php bangla_fashion_topbar_links(); ?></div>
			<p class="bf-topbar__note"><?php echo esc_html( $announcement ); ?></p>
			<div class="bf-topbar__right">
				<?php foreach ( $social as $network => $url ) : ?>
					<a class="bf-topbar__social" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php echo bangla_fashion_icon( $network, 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span class="screen-reader-text"><?php echo esc_html( ucfirst( $network ) ); ?></span></a>
				<?php endforeach; ?>
			</div>
		</div>
	</div>

	<header id="masthead" class="site-header bf-header" itemtype="https://schema.org/WPHeader" itemscope>
		<div class="bf-wrap bf-header__main">
			<button type="button" class="bf-icon-button bf-menu-toggle" aria-controls="bf-drawer" aria-expanded="false">
				<span class="bf-menu-toggle__open"><?php echo bangla_fashion_icon( 'menu' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></span>
				<span class="bf-menu-toggle__close"><?php echo bangla_fashion_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></span>
				<span class="screen-reader-text"><?php esc_html_e( 'Menu', 'bangla-fashion' ); ?></span>
			</button>

			<div class="bf-logo site-branding"><?php bangla_fashion_logo(); ?></div>

			<div class="bf-header__search">
				<?php bangla_fashion_search_form( 'bf-search-header' ); ?>
				<button type="button" class="bf-search-close" data-bf-search-close hidden>
					<?php echo bangla_fashion_icon( 'close', 24 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
					<span class="screen-reader-text"><?php esc_html_e( 'Close search', 'bangla-fashion' ); ?></span>
				</button>
			</div>

			<div class="bf-header__actions">
				<?php if ( '' !== $store_url ) : ?>
					<a class="bf-action bf-action--store" href="<?php echo esc_url( $store_url ); ?>" target="_blank" rel="noopener"><?php echo bangla_fashion_icon( 'pin', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span class="bf-action-label"><?php echo esc_html( $store_label ); ?></span></a>
				<?php endif; ?>
				<?php if ( $has_wc ) : ?>
					<a class="bf-action bf-account" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><?php echo bangla_fashion_icon( 'user', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span class="bf-action-label"><?php echo is_user_logged_in() ? esc_html__( 'Account', 'bangla-fashion' ) : esc_html__( 'Sign in / Register', 'bangla-fashion' ); ?></span></a>
					<a class="bf-cart" href="<?php echo esc_url( wc_get_cart_url() ); ?>">
						<?php echo bangla_fashion_icon( 'bag', 24 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
						<?php echo bangla_fashion_cart_count_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
						<span class="screen-reader-text"><?php esc_html_e( 'Cart', 'bangla-fashion' ); ?></span>
					</a>
				<?php endif; ?>
			</div>
		</div>

		<nav class="bf-catbar" aria-label="<?php esc_attr_e( 'Shop categories', 'bangla-fashion' ); ?>">
			<div class="bf-wrap bf-catbar__inner">
				<?php
				if ( $has_wc ) {
					bangla_fashion_category_links( 'bar' );
				}
				bangla_fashion_primary_links( 'bar' );
				if ( $has_wc && '' !== $sale_label && wc_get_product_ids_on_sale() ) {
					printf( '<a class="bf-catbar__sale" href="%1$s">%2$s</a>', esc_url( bangla_fashion_sale_url() ), esc_html( $sale_label ) );
				}
				?>
			</div>
		</nav>
		<?php
		if ( function_exists( 'bangla_fashion_search_panel' ) ) {
			bangla_fashion_search_panel();
		}
		?>
	</header>

	<div id="bf-drawer" class="bf-drawer" hidden>
		<div class="bf-drawer__backdrop" data-bf-close></div>
		<div class="bf-drawer__panel" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Menu', 'bangla-fashion' ); ?>">
			<div class="bf-drawer__head">
				<span class="bf-drawer__title"><?php esc_html_e( 'Menu', 'bangla-fashion' ); ?></span>
				<button type="button" class="bf-icon-button" data-bf-close>
					<?php echo bangla_fashion_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
					<span class="screen-reader-text"><?php esc_html_e( 'Close menu', 'bangla-fashion' ); ?></span>
				</button>
			</div>
			<?php
			bangla_fashion_search_form( 'bf-search-drawer' );
			if ( $has_wc ) {
				bangla_fashion_category_links( 'drawer' );
			}
			bangla_fashion_primary_links( 'drawer' );
			?>
		</div>
	</div>
	<?php
}
