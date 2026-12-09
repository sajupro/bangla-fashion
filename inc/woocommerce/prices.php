<?php
/**
 * Optional Bangla digits in prices (৳১,২৫০ instead of ৳1,250).
 *
 * WooCommerce formats prices in PHP for shop pages, product pages, the
 * classic cart and checkout, and emails, so this covers those. The
 * block-based Cart and Checkout format prices in the browser and keep
 * English digits.
 *
 * Admin screens keep English digits so prices stay easy to compare and
 * edit, except inside emails that are sent from the admin.
 *
 * @package BanglaFashion
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether an email is being rendered right now.
 *
 * @param bool|null $set Pass true/false to change the state.
 * @return bool
 */
function bangla_fashion_rendering_email( $set = null ) {
	static $rendering = false;
	if ( null !== $set ) {
		$rendering = (bool) $set;
	}
	return $rendering;
}

add_action(
	'woocommerce_email_header',
	function () {
		bangla_fashion_rendering_email( true );
	},
	1
);
add_action(
	'woocommerce_email_footer',
	function () {
		bangla_fashion_rendering_email( false );
	},
	99
);

add_filter( 'formatted_woocommerce_price', 'bangla_fashion_bangla_price_digits', 20 );

/**
 * Convert the digits of a formatted price.
 *
 * @param string $formatted Number already formatted with separators.
 * @return string
 */
function bangla_fashion_bangla_price_digits( $formatted ) {
	if ( ! bangla_fashion_option( 'bf_bangla_digits' ) ) {
		return $formatted;
	}
	if ( is_admin() && ! wp_doing_ajax() && ! bangla_fashion_rendering_email() ) {
		return $formatted;
	}
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return $formatted;
	}
	return bangla_fashion_to_bangla_digits( $formatted );
}
