<?php
/**
 * Customizer settings for the storefront design.
 *
 * @package BanglaFashion
 */

defined( 'ABSPATH' ) || exit;

add_action( 'customize_register', 'bangla_fashion_storefront_customize_register', 20 );

/**
 * Add the Header, Homepage and storefront Footer settings to the Bangla
 * Fashion panel.
 *
 * @param WP_Customize_Manager $wp_customize Customizer manager.
 */
function bangla_fashion_storefront_customize_register( $wp_customize ) {
	$defaults = bangla_fashion_storefront_defaults();

	$sections = array(
		'bangla_fashion_header'   => __( 'Header', 'bangla-fashion' ),
		'bangla_fashion_home'     => __( 'Homepage', 'bangla-fashion' ),
		'bangla_fashion_hero'     => __( 'Homepage: hero slides', 'bangla-fashion' ),
		'bangla_fashion_benefits' => __( 'Benefits strip', 'bangla-fashion' ),
	);
	$priority = 5;
	foreach ( $sections as $id => $title ) {
		$wp_customize->add_section(
			$id,
			array(
				'title'    => $title,
				'panel'    => 'bangla_fashion',
				'priority' => $priority++,
			)
		);
	}

	$add = function ( $id, $section, $control, $sanitize ) use ( $wp_customize, $defaults ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $defaults[ $id ],
				'sanitize_callback' => $sanitize,
			)
		);
		if ( isset( $control['type'] ) && 'media' === $control['type'] ) {
			unset( $control['type'] );
			$wp_customize->add_control(
				new WP_Customize_Media_Control(
					$wp_customize,
					$id,
					array_merge(
						array(
							'section'   => $section,
							'mime_type' => 'image',
						),
						$control
					)
				)
			);
			return;
		}
		$wp_customize->add_control( $id, array_merge( array( 'section' => $section ), $control ) );
	};

	$checkbox = 'bangla_fashion_sanitize_checkbox';
	$text     = 'sanitize_text_field';
	$textarea = 'sanitize_textarea_field';

	// Header.
	$add(
		'bf_sf_header',
		'bangla_fashion_header',
		array(
			'label'       => __( 'Use the Bangla Fashion header', 'bangla-fashion' ),
			'description' => __( 'Logo, product search, account and cart, with a category bar below. Turn off to use the GeneratePress header instead.', 'bangla-fashion' ),
			'type'        => 'checkbox',
		),
		$checkbox
	);
	$add(
		'bf_header_logo',
		'bangla_fashion_header',
		array(
			'label'       => __( 'Header logo', 'bangla-fashion' ),
			'description' => __( 'Your horizontal logo (symbol with the shop name), shown in the header and footer. Keep it at least 140 px wide on screen. Leave empty to use the Site Identity logo.', 'bangla-fashion' ),
			'type'        => 'media',
		),
		'absint'
	);
	$add(
		'bf_labels',
		'bangla_fashion_header',
		array(
			'label'       => __( 'Storefront labels', 'bangla-fashion' ),
			'description' => __( 'Language of the theme\'s own buttons and labels in the header, homepage, product cards and footer (Search, Cart, View all, Add to cart and so on). Your own text in these settings is shown as you type it.', 'bangla-fashion' ),
			'type'        => 'radio',
			'choices'     => array(
				'bn' => __( 'Bangla', 'bangla-fashion' ),
				'en' => __( 'English', 'bangla-fashion' ),
			),
		),
		'bangla_fashion_sanitize_labels'
	);
	$add(
		'bf_announcement',
		'bangla_fashion_header',
		array(
			'label'       => __( 'Announcement', 'bangla-fashion' ),
			'description' => __( 'Short line in the bar above the header. Leave empty to hide it.', 'bangla-fashion' ),
			'type'        => 'text',
		),
		$text
	);
	$add(
		'bf_topbar_phone',
		'bangla_fashion_header',
		array(
			'label'       => __( 'Phone number', 'bangla-fashion' ),
			'description' => __( 'Shown in the top bar and footer. Leave empty to use the WhatsApp number.', 'bangla-fashion' ),
			'type'        => 'text',
		),
		$text
	);

	$add( 'bf_store_url', 'bangla_fashion_header', array( 'label' => __( 'Store location link', 'bangla-fashion' ), 'description' => __( 'For example a Google Maps link. Leave empty to hide "Find our store".', 'bangla-fashion' ), 'type' => 'url' ), 'esc_url_raw' );
	$add( 'bf_store_label', 'bangla_fashion_header', array( 'label' => __( 'Store link text', 'bangla-fashion' ), 'type' => 'text' ), $text );
	$add( 'bf_search_keywords', 'bangla_fashion_header', array( 'label' => __( 'Popular search keywords', 'bangla-fashion' ), 'description' => __( 'Comma separated. Shown beside popular products when someone clicks the search box. Leave empty to show your categories.', 'bangla-fashion' ), 'type' => 'text' ), $text );
	$add( 'bf_free_shipping_min', 'bangla_fashion_header', array( 'label' => __( 'Free delivery from (amount)', 'bangla-fashion' ), 'description' => __( 'Shows a progress bar in the cart drawer. Leave 0 to use your WooCommerce free shipping minimum, if any.', 'bangla-fashion' ), 'type' => 'number' ), 'absint' );
	$add( 'bf_sale_label', 'bangla_fashion_header', array( 'label' => __( 'Sale link text', 'bangla-fashion' ), 'description' => __( 'Highlighted at the end of the category bar while products are on sale. Leave empty to hide it.', 'bangla-fashion' ), 'type' => 'text' ), $text );

	// Homepage.
	$add(
		'bf_sf_home',
		'bangla_fashion_home',
		array(
			'label'       => __( 'Use the Bangla Fashion homepage', 'bangla-fashion' ),
			'description' => __( 'Shows hero slides, categories, products, benefits and more on your front page. Turn off to show the front page\'s own content instead.', 'bangla-fashion' ),
			'type'        => 'checkbox',
		),
		$checkbox
	);
	$add( 'bf_promo_code', 'bangla_fashion_home', array( 'label' => __( 'Promo code', 'bangla-fashion' ), 'description' => __( 'A coupon code to show in a band under the hero, with a copy button. Leave empty to hide the band.', 'bangla-fashion' ), 'type' => 'text' ), $text );
	$add( 'bf_promo_heading', 'bangla_fashion_home', array( 'label' => __( 'Promo heading', 'bangla-fashion' ), 'type' => 'text' ), $text );
	$add( 'bf_promo_text', 'bangla_fashion_home', array( 'label' => __( 'Promo text', 'bangla-fashion' ), 'type' => 'text' ), $text );
	$add( 'bf_promo_end', 'bangla_fashion_home', array( 'label' => __( 'Promo ends', 'bangla-fashion' ), 'description' => __( 'Shows a countdown, and hides the band once this time has passed. Leave empty for no countdown.', 'bangla-fashion' ), 'type' => 'datetime-local' ), 'bangla_fashion_sanitize_datetime' );
	$add( 'bf_cats_heading', 'bangla_fashion_home', array( 'label' => __( 'Categories heading', 'bangla-fashion' ), 'type' => 'text' ), $text );
	$add( 'bf_values_heading', 'bangla_fashion_home', array( 'label' => __( 'Values heading', 'bangla-fashion' ), 'type' => 'text' ), $text );
	$add( 'bf_tabs_heading', 'bangla_fashion_home', array( 'label' => __( 'Products heading', 'bangla-fashion' ), 'type' => 'text' ), $text );
	$add( 'bf_look_image', 'bangla_fashion_home', array( 'label' => __( '"Shop the look" photo', 'bangla-fashion' ), 'description' => __( 'A tall photo works best. Without one, the first featured product\'s photo is used.', 'bangla-fashion' ), 'type' => 'media' ), 'absint' );
	$add( 'bf_look_heading', 'bangla_fashion_home', array( 'label' => __( '"Shop the look" heading', 'bangla-fashion' ), 'type' => 'text' ), $text );
	$add( 'bf_look_text', 'bangla_fashion_home', array( 'label' => __( '"Shop the look" text', 'bangla-fashion' ), 'type' => 'textarea' ), $textarea );
	$add( 'bf_reviews_heading', 'bangla_fashion_home', array( 'label' => __( 'Reviews heading', 'bangla-fashion' ), 'description' => __( 'The reviews section appears once your products have at least two 4- or 5-star reviews.', 'bangla-fashion' ), 'type' => 'text' ), $text );
	$add( 'bf_help_heading', 'bangla_fashion_home', array( 'label' => __( 'WhatsApp band heading', 'bangla-fashion' ), 'type' => 'text' ), $text );
	$add( 'bf_help_text', 'bangla_fashion_home', array( 'label' => __( 'WhatsApp band text', 'bangla-fashion' ), 'type' => 'textarea' ), $textarea );
	$add( 'bf_new_badge_days', 'bangla_fashion_home', array( 'label' => __( '"New" badge for products added in the last … days', 'bangla-fashion' ), 'description' => __( '0 turns the badge off.', 'bangla-fashion' ), 'type' => 'number', 'input_attrs' => array( 'min' => 0, 'max' => 365 ) ), 'absint' );

	// Hero slides.
	for ( $n = 1; $n <= 3; $n++ ) {
		/* translators: %d: slide number. */
		$slide = sprintf( __( 'Slide %d', 'bangla-fashion' ), $n );
		$add( "bf_hero{$n}_image", 'bangla_fashion_hero', array( 'label' => $slide . ': ' . __( 'photo', 'bangla-fashion' ), 'description' => 1 === $n ? __( 'Portrait or square photos work best. A slide without a photo shows a collage of your product photos. A slide with neither a photo nor a heading is skipped.', 'bangla-fashion' ) : '', 'type' => 'media' ), 'absint' );
		$add( "bf_hero{$n}_heading", 'bangla_fashion_hero', array( 'label' => $slide . ': ' . __( 'heading', 'bangla-fashion' ), 'type' => 'text' ), $text );
		$add( "bf_hero{$n}_text", 'bangla_fashion_hero', array( 'label' => $slide . ': ' . __( 'text', 'bangla-fashion' ), 'type' => 'textarea' ), $textarea );
		$add( "bf_hero{$n}_button", 'bangla_fashion_hero', array( 'label' => $slide . ': ' . __( 'button label', 'bangla-fashion' ), 'type' => 'text' ), $text );
		$add( "bf_hero{$n}_link", 'bangla_fashion_hero', array( 'label' => $slide . ': ' . __( 'button link', 'bangla-fashion' ), 'description' => __( 'Leave empty to link to the shop.', 'bangla-fashion' ), 'type' => 'url' ), 'esc_url_raw' );
	}

	// Benefits.
	for ( $n = 1; $n <= 3; $n++ ) {
		/* translators: %d: item number. */
		$item = sprintf( __( 'Item %d', 'bangla-fashion' ), $n );
		$add( "bf_value{$n}_title", 'bangla_fashion_benefits', array( 'label' => $item . ': ' . __( 'title', 'bangla-fashion' ), 'description' => 1 === $n ? __( 'Shown on the homepage, and above the footer on other pages. Leave a title empty to hide that item.', 'bangla-fashion' ) : '', 'type' => 'text' ), $text );
		$add( "bf_value{$n}_text", 'bangla_fashion_benefits', array( 'label' => $item . ': ' . __( 'text', 'bangla-fashion' ), 'type' => 'text' ), $text );
	}

	// Footer (section created in inc/customizer.php).
	$add(
		'bf_sf_footer',
		'bangla_fashion_footer',
		array(
			'label'       => __( 'Use the Bangla Fashion footer', 'bangla-fashion' ),
			'description' => __( 'Columns for your shop, help pages and contact details. Turn off to use GeneratePress footer widgets instead. Assign menus to "Footer: Shop column" and "Footer: Help column" under Menus to choose the links.', 'bangla-fashion' ),
			'type'        => 'checkbox',
		),
		$checkbox
	);
	$add( 'bf_footer_about', 'bangla_fashion_footer', array( 'label' => __( 'About the shop', 'bangla-fashion' ), 'type' => 'textarea' ), $textarea );
	$add( 'bf_footer_email', 'bangla_fashion_footer', array( 'label' => __( 'Email address', 'bangla-fashion' ), 'type' => 'email' ), 'sanitize_email' );
	$add( 'bf_footer_address', 'bangla_fashion_footer', array( 'label' => __( 'Address', 'bangla-fashion' ), 'type' => 'textarea' ), $textarea );
	foreach ( array( 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'tiktok' => 'TikTok', 'youtube' => 'YouTube' ) as $network => $name ) {
		/* translators: %s: social network name. */
		$add( 'bf_social_' . $network, 'bangla_fashion_footer', array( 'label' => sprintf( __( '%s link', 'bangla-fashion' ), $name ), 'type' => 'url' ), 'esc_url_raw' );
	}
}

/**
 * Keep a datetime-local value (YYYY-MM-DDTHH:MM) or nothing.
 *
 * @param string $value Raw value.
 * @return string
 */
function bangla_fashion_sanitize_datetime( $value ) {
	$value = trim( (string) $value );
	return preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $value ) ? $value : '';
}

/**
 * @param string $value Raw value.
 * @return string
 */
function bangla_fashion_sanitize_labels( $value ) {
	return 'bn' === $value ? 'bn' : 'en';
}
