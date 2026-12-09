<?php
/**
 * Shared helpers: settings with defaults, Bangla digits, phone numbers.
 *
 * @package BanglaFashion
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default value of every theme setting.
 *
 * @return array<string, mixed>
 */
function bangla_fashion_defaults() {
	return array(
		'bf_font'                    => 'noto-sans-bengali',
		'bf_bangla_digits'           => false,
		'bf_district_names'          => 'both',
		'bf_simplify_checkout'       => true,
		'bf_validate_phone'          => true,
		'bf_whatsapp_number'         => '',
		'bf_whatsapp_product_button' => true,
		'bf_whatsapp_floating'       => false,
		'bf_whatsapp_message'        => __( 'আসসালামু আলাইকুম, আমি এই পণ্যটি অর্ডার করতে চাই: {product} — {url}', 'bangla-fashion' ),
		'bf_size_guide_page'         => 0,
		'bf_footer_text'             => '© {year} {site}',
	) + bangla_fashion_storefront_defaults();
}

/**
 * Defaults of the storefront design settings (header, homepage, footer).
 *
 * @return array<string, mixed>
 */
function bangla_fashion_storefront_defaults() {
	$defaults = array(
		// Header.
		'bf_sf_header'        => true,
		'bf_header_logo'      => 0,
		'bf_labels'           => 'en',
		'bf_announcement'     => __( 'Cash on delivery all over Bangladesh', 'bangla-fashion' ),
		'bf_topbar_phone'     => '',
		'bf_store_url'        => '',
		'bf_store_label'      => __( 'Find our store', 'bangla-fashion' ),
		'bf_search_keywords'  => '',
		'bf_free_shipping_min' => 0,
		'bf_sale_label'       => __( 'On sale', 'bangla-fashion' ),
		// Homepage.
		'bf_sf_home'          => true,
		'bf_promo_heading'    => __( 'Last chance', 'bangla-fashion' ),
		'bf_promo_text'       => '',
		'bf_promo_code'       => '',
		'bf_promo_end'        => '',
		'bf_tabs_heading'     => __( 'Our latest collection', 'bangla-fashion' ),
		'bf_cats_heading'     => __( 'Shop by category', 'bangla-fashion' ),
		'bf_values_heading'   => __( 'Quality cloth, honest prices and care you can trust', 'bangla-fashion' ),
		'bf_look_image'       => 0,
		'bf_look_heading'     => __( 'Shop the look', 'bangla-fashion' ),
		'bf_look_text'        => __( 'Pieces our customers keep coming back for, picked to wear together.', 'bangla-fashion' ),
		'bf_reviews_heading'  => __( 'What our customers say', 'bangla-fashion' ),
		'bf_help_heading'     => __( 'Not sure about the size?', 'bangla-fashion' ),
		'bf_help_text'        => __( 'Send us a message on WhatsApp with your height and usual size, and we will help you choose before you order.', 'bangla-fashion' ),
		'bf_new_badge_days'   => 30,
		// Footer.
		'bf_sf_footer'        => true,
		'bf_footer_about'     => __( 'Everyday clothing for Bangladesh, delivered to your door. Pay cash when your order arrives.', 'bangla-fashion' ),
		'bf_footer_email'     => '',
		'bf_footer_address'   => '',
		'bf_social_facebook'  => '',
		'bf_social_instagram' => '',
		'bf_social_tiktok'    => '',
		'bf_social_youtube'   => '',
	);

	$slides = array(
		1 => array(
			'heading' => __( 'New season, made for everyday', 'bangla-fashion' ),
			'text'    => __( 'Fresh styles every week, with home delivery across Bangladesh.', 'bangla-fashion' ),
			'button'  => __( 'Shop now', 'bangla-fashion' ),
		),
		2 => array(
			'heading' => '',
			'text'    => '',
			'button'  => '',
		),
		3 => array(
			'heading' => '',
			'text'    => '',
			'button'  => '',
		),
	);
	foreach ( $slides as $n => $slide ) {
		$defaults[ "bf_hero{$n}_image" ]   = 0;
		$defaults[ "bf_hero{$n}_heading" ] = $slide['heading'];
		$defaults[ "bf_hero{$n}_text" ]    = $slide['text'];
		$defaults[ "bf_hero{$n}_button" ]  = $slide['button'];
		$defaults[ "bf_hero{$n}_link" ]    = '';
	}

	$values = array(
		1 => array( __( 'Cash on delivery', 'bangla-fashion' ), __( 'Pay when your order reaches your door.', 'bangla-fashion' ) ),
		2 => array( __( 'Delivery across Bangladesh', 'bangla-fashion' ), __( 'Inside and outside Dhaka, to all 64 districts.', 'bangla-fashion' ) ),
		3 => array( __( 'Help on WhatsApp', 'bangla-fashion' ), __( 'Questions about size or fabric? Message us any time.', 'bangla-fashion' ) ),
	);
	foreach ( $values as $n => $value ) {
		$defaults[ "bf_value{$n}_title" ] = $value[0];
		$defaults[ "bf_value{$n}_text" ]  = $value[1];
	}

	return $defaults;
}

/**
 * Read a theme setting, falling back to its default.
 *
 * @param string $key Setting key, e.g. 'bf_font'.
 * @return mixed
 */
function bangla_fashion_option( $key ) {
	$defaults = bangla_fashion_defaults();
	$default  = array_key_exists( $key, $defaults ) ? $defaults[ $key ] : null;
	return get_theme_mod( $key, $default );
}

/**
 * Convert Western digits (0-9) to Bangla digits (০-৯).
 *
 * Only the digits change; HTML tags and entities are left alone, so this
 * is safe to run on formatted price markup.
 *
 * @param string $text Text that may contain digits.
 * @return string
 */
function bangla_fashion_to_bangla_digits( $text ) {
	$text = (string) $text;
	if ( '' === $text ) {
		return $text;
	}
	$map   = array( '০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯' );
	$parts = preg_split( '/(<[^>]*>|&#?[a-z0-9]+;)/i', $text, -1, PREG_SPLIT_DELIM_CAPTURE );
	if ( false === $parts ) {
		return $text;
	}
	foreach ( $parts as $i => $part ) {
		if ( '' === $part || '<' === $part[0] || '&' === $part[0] ) {
			continue;
		}
		$parts[ $i ] = strtr( $part, array_combine( range( 0, 9 ), $map ) );
	}
	return implode( '', $parts );
}

/**
 * Convert Bangla digits (০-৯) to Western digits.
 *
 * @param string $text Text that may contain Bangla digits.
 * @return string
 */
function bangla_fashion_to_western_digits( $text ) {
	return strtr(
		(string) $text,
		array(
			'০' => '0',
			'১' => '1',
			'২' => '2',
			'৩' => '3',
			'৪' => '4',
			'৫' => '5',
			'৬' => '6',
			'৭' => '7',
			'৮' => '8',
			'৯' => '9',
		)
	);
}

/**
 * Normalise a Bangladeshi mobile number to the 11-digit local form
 * (01XXXXXXXXX). Accepts Bangla digits, spaces, dashes, brackets and the
 * +880 / 880 / 0088 country prefixes.
 *
 * @param string $phone Raw phone number.
 * @return string|false Normalised number, or false if it is not a valid
 *                      Bangladeshi mobile number.
 */
function bangla_fashion_normalize_bd_mobile( $phone ) {
	$digits = preg_replace( '/\D+/', '', bangla_fashion_to_western_digits( $phone ) );
	if ( null === $digits || '' === $digits ) {
		return false;
	}
	if ( 0 === strpos( $digits, '0088' ) ) {
		$digits = substr( $digits, 4 );
	} elseif ( 0 === strpos( $digits, '880' ) ) {
		$digits = substr( $digits, 3 );
	} elseif ( 0 === strpos( $digits, '88' ) && 13 === strlen( $digits ) ) {
		$digits = substr( $digits, 2 );
	}
	if ( 10 === strlen( $digits ) && '1' === $digits[0] ) {
		$digits = '0' . $digits;
	}
	return preg_match( '/^01[3-9]\d{8}$/', $digits ) ? $digits : false;
}

/**
 * The store's WhatsApp number in international form without '+'
 * (8801XXXXXXXXX), as wa.me expects, or '' when none is set or it is not
 * a valid Bangladeshi mobile number.
 *
 * @return string
 */
function bangla_fashion_whatsapp_number() {
	$raw = (string) bangla_fashion_option( 'bf_whatsapp_number' );
	if ( '' === trim( $raw ) ) {
		return '';
	}
	$local = bangla_fashion_normalize_bd_mobile( $raw );
	if ( false !== $local ) {
		return '88' . $local;
	}
	// Allow a non-Bangladeshi number given in international form.
	$digits = preg_replace( '/\D+/', '', bangla_fashion_to_western_digits( $raw ) );
	return ( $digits && strlen( $digits ) >= 8 && strlen( $digits ) <= 15 ) ? $digits : '';
}

/**
 * Build a wa.me link with a pre-filled message.
 *
 * @param string $message Message text.
 * @return string Empty string when no WhatsApp number is set.
 */
function bangla_fashion_whatsapp_link( $message = '' ) {
	$number = bangla_fashion_whatsapp_number();
	if ( '' === $number ) {
		return '';
	}
	$url = 'https://wa.me/' . $number;
	if ( '' !== $message ) {
		$url .= '?text=' . rawurlencode( $message );
	}
	return $url;
}
