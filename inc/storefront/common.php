<?php
/**
 * Storefront design: shared helpers and assets.
 *
 * The storefront design replaces the GeneratePress header, footer and
 * homepage with a fashion-shop layout. Each part can be switched off under
 * Appearance → Customize → Bangla Fashion, which brings back the
 * GeneratePress version.
 *
 * @package BanglaFashion
 */

defined( 'ABSPATH' ) || exit;

/**
 * Inline SVG icon. Outline icons on a 24px grid, drawn for this theme.
 *
 * @param string $name Icon name.
 * @param int    $size Width and height in pixels.
 * @return string
 */
function bangla_fashion_icon( $name, $size = 22 ) {
	$paths = array(
		'filter'    => '<path d="M3 5h18l-7 8v6l-4 2v-8z"/>',
		'search'    => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
		'user'      => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
		'bag'       => '<path d="M5 8h14l-1 13H6L5 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>',
		'menu'      => '<path d="M3 6h18M3 12h18M3 18h18"/>',
		'close'     => '<path d="M6 6l12 12M18 6 6 18"/>',
		'arrow'     => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'prev'      => '<path d="M15 6l-6 6 6 6"/>',
		'next'      => '<path d="M9 6l6 6-6 6"/>',
		'phone'     => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>',
		'mail'      => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
		'pin'       => '<path d="M12 21s-7-6.2-7-12a7 7 0 0 1 14 0c0 5.8-7 12-7 12z"/><circle cx="12" cy="9" r="2.5"/>',
		'cash'      => '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="3"/><path d="M6 9v.01M18 15v.01"/>',
		'truck'     => '<path d="M2 6h12v10H2zM14 10h4l3 3v3h-7"/><circle cx="6" cy="18" r="2"/><circle cx="17" cy="18" r="2"/>',
		'chat'      => '<path d="M21 11.5a8.4 8.4 0 0 1-12.3 7.5L3 21l2-5.5A8.4 8.4 0 1 1 21 11.5z"/>',
		'star'      => '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/>',
		'copy'      => '<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/>',
		'facebook'  => '<path d="M14 8h3V4h-3a4 4 0 0 0-4 4v3H7v4h3v6h4v-6h3l1-4h-4V8z"/>',
		'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><path d="M17.5 6.5v.01"/>',
		'tiktok'    => '<path d="M14 3v11.5a3.5 3.5 0 1 1-3.5-3.5"/><path d="M14 3c.5 3 2.5 5 6 5"/>',
		'youtube'   => '<rect x="2" y="5" width="20" height="14" rx="4"/><path d="m10 9 5 3-5 3z"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return sprintf(
		'<svg class="bf-icon bf-icon-%1$s" width="%2$d" height="%2$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%3$s</svg>',
		esc_attr( $name ),
		(int) $size,
		$paths[ $name ]
	);
}

/**
 * Cloth drape: three folds in blush, coral and red, as on the brand's
 * Facebook cover. Colours come from CSS (Global Colors).
 *
 * @param string $side left or right.
 * @return string
 */
function bangla_fashion_drape( $side = 'left' ) {
	return '<svg class="bf-drape bf-drape--' . esc_attr( $side ) . '" viewBox="0 0 120 600" preserveAspectRatio="none" aria-hidden="true" focusable="false">'
		. '<path class="bf-drape__fold-1" d="M0 0h120c-20 170 30 320-5 470-15 70 10 115 5 130H0z"/>'
		. '<path class="bf-drape__fold-2" d="M0 0h96c-30 160 30 310-10 460-15 70 10 120 18 140H0z"/>'
		. '<path class="bf-drape__fold-3" d="M0 0h66c-30 150 30 300-10 450-20 80 10 130 20 150H0z"/>'
		. '</svg>';
}

/**
 * Whether a storefront part is switched on.
 *
 * @param string $part header, home or footer.
 * @return bool
 */
function bangla_fashion_storefront( $part ) {
	return (bool) bangla_fashion_option( 'bf_sf_' . $part );
}

/**
 * Product categories for the navigation bar and homepage: the shallowest
 * level that has at least two categories with products. A shop whose
 * categories all sit under one "Clothing" parent shows its children.
 *
 * @param int $limit Most categories to return.
 * @return WP_Term[]
 */
function bangla_fashion_nav_categories( $limit = 8 ) {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return array();
	}
	$default = (int) get_option( 'default_product_cat' );
	$parent  = 0;
	for ( $depth = 0; $depth < 3; $depth++ ) {
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'parent'     => $parent,
				'hide_empty' => true,
				'exclude'    => $default ? array( $default ) : array(),
				'orderby'    => 'menu_order',
				'number'     => $limit,
			)
		);
		if ( is_wp_error( $terms ) || ! $terms ) {
			return array();
		}
		if ( 1 === count( $terms ) ) {
			$children = get_terms(
				array(
					'taxonomy'   => 'product_cat',
					'parent'     => $terms[0]->term_id,
					'hide_empty' => true,
					'fields'     => 'ids',
				)
			);
			if ( ! is_wp_error( $children ) && count( $children ) >= 2 ) {
				$parent = $terms[0]->term_id;
				continue;
			}
		}
		return $terms;
	}
	return array();
}

/**
 * Image for a product category: its own thumbnail, or else the image of
 * its newest product.
 *
 * @param WP_Term $term Category.
 * @return int Attachment ID, or 0.
 */
function bangla_fashion_category_image_id( $term ) {
	$id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
	if ( $id ) {
		return $id;
	}
	$products = wc_get_products(
		array(
			'status'   => 'publish',
			'limit'    => 1,
			'category' => array( $term->slug ),
			'orderby'  => 'date',
			'order'    => 'DESC',
		)
	);
	return $products ? (int) $products[0]->get_image_id() : 0;
}

/**
 * The shop page URL, or the home URL without WooCommerce.
 *
 * @return string
 */
function bangla_fashion_shop_url() {
	$url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : '';
	return $url ? $url : home_url( '/' );
}

add_action( 'wp_enqueue_scripts', 'bangla_fashion_enqueue_storefront', 16 );

/**
 * Storefront styles and the small script for the menu drawer, slider,
 * product tabs and promo code.
 */
function bangla_fashion_enqueue_storefront() {
	wp_enqueue_style(
		'bangla-fashion-storefront',
		BANGLA_FASHION_URI . '/assets/css/storefront.css',
		array( 'bangla-fashion' ),
		BANGLA_FASHION_VERSION
	);
	wp_enqueue_script(
		'bangla-fashion-storefront',
		BANGLA_FASHION_URI . '/assets/js/storefront.js',
		array(),
		BANGLA_FASHION_VERSION,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	wp_localize_script(
		'bangla-fashion-storefront',
		'bfStorefront',
		array(
			'copied' => __( 'Copied', 'bangla-fashion' ),
		)
	);
}

add_filter( 'body_class', 'bangla_fashion_storefront_body_class' );

/**
 * Body classes the storefront styles key off.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function bangla_fashion_storefront_body_class( $classes ) {
	$classes[] = 'bf-storefront';
	foreach ( array( 'header', 'footer' ) as $part ) {
		if ( bangla_fashion_storefront( $part ) ) {
			$classes[] = 'bf-sf-' . $part;
		}
	}
	if ( bangla_fashion_is_storefront_home() ) {
		$classes[] = 'bf-sf-home';
	}
	return $classes;
}

/**
 * Whether the current request shows the storefront homepage.
 *
 * @return bool
 */
function bangla_fashion_is_storefront_home() {
	return bangla_fashion_storefront( 'home' ) && is_front_page() && class_exists( 'WooCommerce' ) && ! is_paged();
}
