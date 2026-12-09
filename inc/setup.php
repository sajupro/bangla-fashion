<?php
/**
 * Theme setup and front-end assets.
 *
 * @package BanglaFashion
 */

defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', 'bangla_fashion_setup' );

/**
 * Load translations.
 */
function bangla_fashion_setup() {
	load_child_theme_textdomain( 'bangla-fashion', BANGLA_FASHION_DIR . '/languages' );
}

add_action( 'wp_enqueue_scripts', 'bangla_fashion_enqueue_assets', 15 );

/**
 * Enqueue the theme stylesheet after GeneratePress's own styles.
 */
function bangla_fashion_enqueue_assets() {
	$deps = array( 'generate-style' );
	if ( wp_style_is( 'woocommerce-general', 'registered' ) ) {
		$deps[] = 'woocommerce-general';
	}
	wp_enqueue_style(
		'bangla-fashion',
		BANGLA_FASHION_URI . '/assets/css/theme.css',
		$deps,
		BANGLA_FASHION_VERSION
	);
}

/*
 * The child stylesheet (style.css) only holds the theme header, so there is
 * no need for GeneratePress to load it on every page.
 */
add_filter( 'generate_load_child_theme_stylesheet', '__return_false' );
