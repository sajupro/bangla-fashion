<?php
/**
 * Bangla Fashion: a GeneratePress child theme for WooCommerce clothing
 * stores in Bangladesh.
 *
 * Each feature lives in its own file under inc/ and can be switched off
 * from Appearance → Customize → Bangla Fashion.
 *
 * @package BanglaFashion
 */

defined( 'ABSPATH' ) || exit;

define( 'BANGLA_FASHION_VERSION', wp_get_theme( get_stylesheet() )->get( 'Version' ) ?: '0.1.0' );
define( 'BANGLA_FASHION_DIR', get_stylesheet_directory() );
define( 'BANGLA_FASHION_URI', get_stylesheet_directory_uri() );
define( 'BANGLA_FASHION_REPO', 'sajupro/bangla-fashion' );

require_once BANGLA_FASHION_DIR . '/inc/helpers.php';
require_once BANGLA_FASHION_DIR . '/inc/customizer.php';
require_once BANGLA_FASHION_DIR . '/inc/setup.php';
require_once BANGLA_FASHION_DIR . '/inc/fonts.php';
require_once BANGLA_FASHION_DIR . '/inc/footer.php';
require_once BANGLA_FASHION_DIR . '/inc/whatsapp.php';
require_once BANGLA_FASHION_DIR . '/inc/updater.php';
require_once BANGLA_FASHION_DIR . '/inc/storefront/common.php';
require_once BANGLA_FASHION_DIR . '/inc/storefront/labels.php';
require_once BANGLA_FASHION_DIR . '/inc/storefront/customizer.php';
require_once BANGLA_FASHION_DIR . '/inc/storefront/header.php';
require_once BANGLA_FASHION_DIR . '/inc/storefront/footer.php';

/**
 * WooCommerce features load only when WooCommerce is active, so the theme
 * also works on a site without a shop.
 */
add_action(
	'after_setup_theme',
	function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		require_once BANGLA_FASHION_DIR . '/inc/woocommerce/districts.php';
		require_once BANGLA_FASHION_DIR . '/inc/woocommerce/checkout.php';
		require_once BANGLA_FASHION_DIR . '/inc/woocommerce/prices.php';
		require_once BANGLA_FASHION_DIR . '/inc/woocommerce/product.php';
		require_once BANGLA_FASHION_DIR . '/inc/woocommerce/delivery-zones.php';
		require_once BANGLA_FASHION_DIR . '/inc/storefront/products.php';
		require_once BANGLA_FASHION_DIR . '/inc/storefront/home.php';
		require_once BANGLA_FASHION_DIR . '/inc/storefront/archive.php';
		require_once BANGLA_FASHION_DIR . '/inc/storefront/search-panel.php';
		require_once BANGLA_FASHION_DIR . '/inc/storefront/cart-drawer.php';
	},
	5
);
