<?php
/**
 * Checkout tuned for Bangladesh.
 *
 * Works with both the block-based Checkout and the classic [woocommerce_checkout]
 * shortcode: field rules go through the Bangladesh country locale, which both
 * read, and phone validation hooks into both checkout paths.
 *
 * @package BanglaFashion
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'woocommerce_get_country_locale', 'bangla_fashion_bd_locale', 20 );

/**
 * Bangladesh-specific address field rules.
 *
 * @param array $locales Locale rules keyed by country code.
 * @return array
 */
function bangla_fashion_bd_locale( $locales ) {
	if ( ! bangla_fashion_option( 'bf_simplify_checkout' ) ) {
		return $locales;
	}
	$bd = isset( $locales['BD'] ) && is_array( $locales['BD'] ) ? $locales['BD'] : array();

	$rules = array(
		// One "Full name" field, as Bangladeshi names often have no separate
		// surname. Block checkout checks a merely optional last name against
		// WooCommerce's global "required" rule, so hide it instead.
		'first_name' => array(
			'label' => __( 'Full name', 'bangla-fashion' ),
		),
		'last_name'  => array(
			'required' => false,
			'hidden'   => true,
		),
		'company'   => array(
			'required' => false,
			'hidden'   => true,
		),
		'address_1' => array(
			'label'       => __( 'Full address', 'bangla-fashion' ),
			'placeholder' => __( 'House, road, block or village', 'bangla-fashion' ),
			'priority'    => 75,
		),
		'address_2' => array(
			'required' => false,
			'hidden'   => true,
		),
		'state'     => array(
			'label'    => __( 'District', 'bangla-fashion' ),
			'required' => true,
			'priority' => 65,
		),
		'city'      => array(
			'label'    => __( 'Area / Thana', 'bangla-fashion' ),
			'priority' => 70,
		),
		'postcode'  => array(
			'required' => false,
			'hidden'   => true,
		),
		'phone'     => array(
			'label' => __( 'Mobile number', 'bangla-fashion' ),
		),
	);

	foreach ( $rules as $field => $rule ) {
		$bd[ $field ] = isset( $bd[ $field ] ) && is_array( $bd[ $field ] ) ? array_merge( $bd[ $field ], $rule ) : $rule;
	}
	$locales['BD'] = $bd;
	return $locales;
}

add_filter( 'woocommerce_billing_fields', 'bangla_fashion_classic_phone_field', 20 );

/**
 * Classic checkout: label the phone field "Mobile number" and move it up
 * next to the name, which is how Bangladeshi customers expect to be asked.
 *
 * @param array $fields Billing fields.
 * @return array
 */
function bangla_fashion_classic_phone_field( $fields ) {
	if ( ! bangla_fashion_option( 'bf_simplify_checkout' ) || ! isset( $fields['billing_phone'] ) ) {
		return $fields;
	}
	$fields['billing_phone']['label']       = __( 'Mobile number', 'bangla-fashion' );
	$fields['billing_phone']['placeholder'] = '01XXXXXXXXX';
	$fields['billing_phone']['priority']    = 25;
	return $fields;
}

/**
 * Whether the phone field is shown at checkout at all. If the store has
 * hidden it, requiring a valid number would block every order.
 *
 * @return bool
 */
function bangla_fashion_phone_field_visible() {
	return 'hidden' !== get_option( 'woocommerce_checkout_phone_field', 'optional' );
}

/**
 * Validate a billing phone for a Bangladesh address.
 *
 * @param string $country Billing country.
 * @param string $phone   Billing phone as entered.
 * @return string|true Error message, or true when valid or not applicable.
 */
function bangla_fashion_check_phone( $country, $phone ) {
	if ( ! bangla_fashion_option( 'bf_validate_phone' ) || 'BD' !== $country || ! bangla_fashion_phone_field_visible() ) {
		return true;
	}
	if ( '' === trim( (string) $phone ) ) {
		return __( 'Please enter your mobile number so we can confirm your order.', 'bangla-fashion' );
	}
	if ( false === bangla_fashion_normalize_bd_mobile( $phone ) ) {
		return __( 'Please enter a valid Bangladeshi mobile number, for example 01712345678.', 'bangla-fashion' );
	}
	return true;
}

add_action( 'woocommerce_after_checkout_validation', 'bangla_fashion_validate_classic_checkout', 10, 2 );

/**
 * Classic checkout validation.
 *
 * @param array    $data   Posted checkout data.
 * @param WP_Error $errors Errors.
 */
function bangla_fashion_validate_classic_checkout( $data, $errors ) {
	$result = bangla_fashion_check_phone(
		isset( $data['billing_country'] ) ? $data['billing_country'] : '',
		isset( $data['billing_phone'] ) ? $data['billing_phone'] : ''
	);
	if ( true !== $result ) {
		$errors->add( 'billing_phone_validation', $result, array( 'id' => 'billing_phone' ) );
	}
}

add_action( 'woocommerce_checkout_validate_order_before_payment', 'bangla_fashion_validate_block_checkout', 10, 2 );

/**
 * Block checkout (Store API) validation.
 *
 * @param WC_Order $order  Order being placed.
 * @param WP_Error $errors Errors.
 */
function bangla_fashion_validate_block_checkout( $order, $errors ) {
	if ( ! $order instanceof WC_Order ) {
		return;
	}
	$result = bangla_fashion_check_phone( $order->get_billing_country(), $order->get_billing_phone() );
	if ( true !== $result ) {
		$errors->add( 'bangla_fashion_billing_phone', $result );
	}
}

add_filter( 'woocommerce_checkout_posted_data', 'bangla_fashion_normalize_posted_phone' );

/**
 * Classic checkout: save the phone as 01XXXXXXXXX.
 *
 * @param array $data Posted checkout data.
 * @return array
 */
function bangla_fashion_normalize_posted_phone( $data ) {
	if ( ! bangla_fashion_option( 'bf_validate_phone' ) ) {
		return $data;
	}
	foreach ( array( 'billing', 'shipping' ) as $type ) {
		$key = $type . '_phone';
		if ( empty( $data[ $key ] ) || 'BD' !== ( isset( $data[ $type . '_country' ] ) ? $data[ $type . '_country' ] : '' ) ) {
			continue;
		}
		$normalized = bangla_fashion_normalize_bd_mobile( $data[ $key ] );
		if ( false !== $normalized ) {
			$data[ $key ] = $normalized;
		}
	}
	return $data;
}

add_action( 'woocommerce_store_api_checkout_update_order_from_request', 'bangla_fashion_normalize_order_phone', 20 );

/**
 * Block checkout: save the phone as 01XXXXXXXXX.
 *
 * @param WC_Order $order Order being placed.
 */
function bangla_fashion_normalize_order_phone( $order ) {
	if ( ! bangla_fashion_option( 'bf_validate_phone' ) || ! $order instanceof WC_Order ) {
		return;
	}
	if ( 'BD' === $order->get_billing_country() ) {
		$normalized = bangla_fashion_normalize_bd_mobile( $order->get_billing_phone() );
		if ( false !== $normalized ) {
			$order->set_billing_phone( $normalized );
		}
	}
	if ( 'BD' === $order->get_shipping_country() ) {
		$normalized = bangla_fashion_normalize_bd_mobile( $order->get_shipping_phone() );
		if ( false !== $normalized ) {
			$order->set_shipping_phone( $normalized );
		}
	}
}
