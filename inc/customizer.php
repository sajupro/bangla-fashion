<?php
/**
 * Settings under Appearance → Customize → Bangla Fashion.
 *
 * @package BanglaFashion
 */

defined( 'ABSPATH' ) || exit;

add_action( 'customize_register', 'bangla_fashion_customize_register' );

/**
 * Register the Bangla Fashion panel and its settings.
 *
 * @param WP_Customize_Manager $wp_customize Customizer manager.
 */
function bangla_fashion_customize_register( $wp_customize ) {
	$defaults = bangla_fashion_defaults();

	$wp_customize->add_panel(
		'bangla_fashion',
		array(
			'title'       => __( 'Bangla Fashion', 'bangla-fashion' ),
			'description' => __( 'Settings for Bangladeshi shoppers: Bangla typography, checkout, prices and WhatsApp ordering.', 'bangla-fashion' ),
			'priority'    => 25,
		)
	);

	$sections = array(
		'bangla_fashion_typography' => __( 'Bangla typography', 'bangla-fashion' ),
		'bangla_fashion_shop'       => __( 'Shop and checkout', 'bangla-fashion' ),
		'bangla_fashion_whatsapp'   => __( 'WhatsApp ordering', 'bangla-fashion' ),
		'bangla_fashion_footer'     => __( 'Footer', 'bangla-fashion' ),
	);
	foreach ( $sections as $id => $title ) {
		$wp_customize->add_section(
			$id,
			array(
				'title' => $title,
				'panel' => 'bangla_fashion',
			)
		);
	}

	$add = function ( $id, $section, $control, $sanitize, $transport = 'refresh' ) use ( $wp_customize, $defaults ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $defaults[ $id ],
				'sanitize_callback' => $sanitize,
				'transport'         => $transport,
			)
		);
		$wp_customize->add_control( $id, array_merge( array( 'section' => $section ), $control ) );
	};

	// Typography.
	$add(
		'bf_font',
		'bangla_fashion_typography',
		array(
			'label'       => __( 'Site font', 'bangla-fashion' ),
			'description' => __( 'Noto Sans Bengali is hosted on your own server (no Google requests) and has clear Bangla numerals and the ৳ sign. Choose "Theme default" to use the fonts set in GeneratePress instead.', 'bangla-fashion' ),
			'type'        => 'radio',
			'choices'     => array(
				'noto-sans-bengali' => __( 'Noto Sans Bengali (recommended)', 'bangla-fashion' ),
				'theme'             => __( 'Theme default', 'bangla-fashion' ),
			),
		),
		'bangla_fashion_sanitize_font'
	);

	// Shop and checkout.
	$add(
		'bf_bangla_digits',
		'bangla_fashion_shop',
		array(
			'label'       => __( 'Show prices with Bangla digits (৳১,২৫০)', 'bangla-fashion' ),
			'description' => __( 'Applies to product pages, shop pages and emails. The block-based Cart and Checkout pages still show English digits, because WooCommerce formats prices there in the browser.', 'bangla-fashion' ),
			'type'        => 'checkbox',
		),
		'bangla_fashion_sanitize_checkbox'
	);
	$add(
		'bf_district_names',
		'bangla_fashion_shop',
		array(
			'label'   => __( 'District names at checkout', 'bangla-fashion' ),
			'type'    => 'select',
			'choices' => array(
				'both'    => __( 'English and Bangla: Dhaka (ঢাকা)', 'bangla-fashion' ),
				'bangla'  => __( 'Bangla only: ঢাকা', 'bangla-fashion' ),
				'english' => __( 'English only: Dhaka', 'bangla-fashion' ),
			),
		),
		'bangla_fashion_sanitize_district_names'
	);
	$add(
		'bf_simplify_checkout',
		'bangla_fashion_shop',
		array(
			'label'       => __( 'Simplify checkout for Bangladesh', 'bangla-fashion' ),
			'description' => __( 'Asks for one Full name instead of first and last name, hides company, second address line and postcode, asks for District before Area/Thana, and uses clearer labels.', 'bangla-fashion' ),
			'type'        => 'checkbox',
		),
		'bangla_fashion_sanitize_checkbox'
	);
	$add(
		'bf_validate_phone',
		'bangla_fashion_shop',
		array(
			'label'       => __( 'Require a valid Bangladeshi mobile number', 'bangla-fashion' ),
			'description' => __( 'Accepts 01XXXXXXXXX, +8801XXXXXXXXX and Bangla digits, and saves the number as 01XXXXXXXXX. Only applies to orders with a Bangladesh billing address. Has no effect if the phone field is set to hidden in the Checkout block.', 'bangla-fashion' ),
			'type'        => 'checkbox',
		),
		'bangla_fashion_sanitize_checkbox'
	);
	$add(
		'bf_size_guide_page',
		'bangla_fashion_shop',
		array(
			'label'       => __( 'Size guide page', 'bangla-fashion' ),
			'description' => __( 'Its content appears in a "Size guide" tab on every product page. Leave empty for no tab.', 'bangla-fashion' ),
			'type'        => 'dropdown-pages',
		),
		'absint'
	);

	// WhatsApp.
	$add(
		'bf_whatsapp_number',
		'bangla_fashion_whatsapp',
		array(
			'label'       => __( 'WhatsApp number', 'bangla-fashion' ),
			'description' => __( 'For example 01712345678 or +8801712345678. Leave empty to turn WhatsApp ordering off.', 'bangla-fashion' ),
			'type'        => 'text',
		),
		'sanitize_text_field'
	);
	$add(
		'bf_whatsapp_product_button',
		'bangla_fashion_whatsapp',
		array(
			'label' => __( 'Show "Order on WhatsApp" on product pages', 'bangla-fashion' ),
			'type'  => 'checkbox',
		),
		'bangla_fashion_sanitize_checkbox'
	);
	$add(
		'bf_whatsapp_floating',
		'bangla_fashion_whatsapp',
		array(
			'label' => __( 'Show a floating WhatsApp chat button on every page', 'bangla-fashion' ),
			'type'  => 'checkbox',
		),
		'bangla_fashion_sanitize_checkbox'
	);
	$add(
		'bf_whatsapp_message',
		'bangla_fashion_whatsapp',
		array(
			'label'       => __( 'Order message', 'bangla-fashion' ),
			'description' => __( '{product} becomes the product name and {url} its link. The selected size or colour is added automatically when the customer has chosen one.', 'bangla-fashion' ),
			'type'        => 'textarea',
		),
		'sanitize_textarea_field'
	);

	// Footer.
	$add(
		'bf_footer_text',
		'bangla_fashion_footer',
		array(
			'label'       => __( 'Footer text', 'bangla-fashion' ),
			'description' => __( 'Replaces "Built with GeneratePress". {year} becomes the current year and {site} your site title. Simple links are allowed.', 'bangla-fashion' ),
			'type'        => 'textarea',
		),
		'bangla_fashion_sanitize_footer_text'
	);
}

/**
 * @param mixed $value Raw value.
 * @return bool
 */
function bangla_fashion_sanitize_checkbox( $value ) {
	return (bool) $value;
}

/**
 * @param string $value Raw value.
 * @return string
 */
function bangla_fashion_sanitize_font( $value ) {
	return in_array( $value, array( 'noto-sans-bengali', 'theme' ), true ) ? $value : 'noto-sans-bengali';
}

/**
 * @param string $value Raw value.
 * @return string
 */
function bangla_fashion_sanitize_district_names( $value ) {
	return in_array( $value, array( 'both', 'bangla', 'english' ), true ) ? $value : 'both';
}

/**
 * @param string $value Raw value.
 * @return string
 */
function bangla_fashion_sanitize_footer_text( $value ) {
	return wp_kses(
		$value,
		array(
			'a'      => array(
				'href'   => true,
				'rel'    => true,
				'target' => true,
			),
			'strong' => array(),
			'em'     => array(),
			'br'     => array(),
			'span'   => array( 'class' => true ),
		)
	);
}
