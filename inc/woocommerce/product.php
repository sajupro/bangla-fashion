<?php
/**
 * Product details for clothing: fabric, care instructions and a size guide.
 *
 * @package BanglaFashion
 */

defined( 'ABSPATH' ) || exit;

const BANGLA_FASHION_META_FABRIC = '_bangla_fashion_fabric';
const BANGLA_FASHION_META_CARE   = '_bangla_fashion_care';

add_action( 'woocommerce_product_options_general_product_data', 'bangla_fashion_product_fields' );

/**
 * Fabric and care fields in Product data → General.
 */
function bangla_fashion_product_fields() {
	echo '<div class="options_group bangla-fashion-fields">';
	woocommerce_wp_text_input(
		array(
			'id'          => BANGLA_FASHION_META_FABRIC,
			'label'       => __( 'Fabric', 'bangla-fashion' ),
			'placeholder' => __( 'e.g. 100% cotton, Jamdani, georgette', 'bangla-fashion' ),
			'desc_tip'    => true,
			'description' => __( 'Shown in the "Fabric & care" tab on the product page.', 'bangla-fashion' ),
		)
	);
	woocommerce_wp_textarea_input(
		array(
			'id'          => BANGLA_FASHION_META_CARE,
			'label'       => __( 'Care instructions', 'bangla-fashion' ),
			'placeholder' => __( 'e.g. Hand wash in cold water. Dry in shade. Iron on medium heat.', 'bangla-fashion' ),
			'desc_tip'    => true,
			'description' => __( 'One instruction per line.', 'bangla-fashion' ),
			'rows'        => 4,
		)
	);
	echo '</div>';
}

add_action( 'woocommerce_admin_process_product_object', 'bangla_fashion_save_product_fields' );

/**
 * Save the fabric and care fields. WooCommerce has already checked the
 * nonce and the user's permission before this action runs.
 *
 * @param WC_Product $product Product being saved.
 */
function bangla_fashion_save_product_fields( $product ) {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified by WooCommerce.
	if ( isset( $_POST[ BANGLA_FASHION_META_FABRIC ] ) ) {
		$product->update_meta_data( BANGLA_FASHION_META_FABRIC, sanitize_text_field( wp_unslash( $_POST[ BANGLA_FASHION_META_FABRIC ] ) ) );
	}
	if ( isset( $_POST[ BANGLA_FASHION_META_CARE ] ) ) {
		$care = sanitize_textarea_field( wp_unslash( $_POST[ BANGLA_FASHION_META_CARE ] ) );
		$product->update_meta_data( BANGLA_FASHION_META_CARE, str_replace( array( "\r\n", "\r" ), "\n", $care ) );
	}
	// phpcs:enable
}

add_filter( 'woocommerce_product_tabs', 'bangla_fashion_product_tabs' );

/**
 * Add "Fabric & care" and "Size guide" tabs when there is something to show.
 *
 * @param array $tabs Product tabs.
 * @return array
 */
function bangla_fashion_product_tabs( $tabs ) {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return $tabs;
	}

	if ( '' !== (string) $product->get_meta( BANGLA_FASHION_META_FABRIC ) || '' !== (string) $product->get_meta( BANGLA_FASHION_META_CARE ) ) {
		$tabs['bangla_fashion_fabric'] = array(
			'title'    => __( 'Fabric & care', 'bangla-fashion' ),
			'priority' => 15,
			'callback' => 'bangla_fashion_fabric_tab',
		);
	}

	if ( bangla_fashion_size_guide_page() ) {
		$tabs['bangla_fashion_size_guide'] = array(
			'title'    => __( 'Size guide', 'bangla-fashion' ),
			'priority' => 25,
			'callback' => 'bangla_fashion_size_guide_tab',
		);
	}

	return $tabs;
}

/**
 * Contents of the "Fabric & care" tab.
 */
function bangla_fashion_fabric_tab() {
	global $product;
	$fabric = (string) $product->get_meta( BANGLA_FASHION_META_FABRIC );
	$care   = (string) $product->get_meta( BANGLA_FASHION_META_CARE );

	echo '<h2>' . esc_html__( 'Fabric & care', 'bangla-fashion' ) . '</h2>';
	if ( '' !== $fabric ) {
		printf(
			'<p class="bf-fabric"><strong>%1$s</strong> %2$s</p>',
			esc_html__( 'Fabric:', 'bangla-fashion' ),
			esc_html( $fabric )
		);
	}
	$lines = array_filter( array_map( 'trim', preg_split( '/\R/', $care ) ) );
	if ( $lines ) {
		echo '<ul class="bf-care">';
		foreach ( $lines as $line ) {
			echo '<li>' . esc_html( $line ) . '</li>';
		}
		echo '</ul>';
	}
}

/**
 * The published page chosen as the size guide, if any.
 *
 * @return WP_Post|null
 */
function bangla_fashion_size_guide_page() {
	$page_id = absint( bangla_fashion_option( 'bf_size_guide_page' ) );
	if ( ! $page_id ) {
		return null;
	}
	$page = get_post( $page_id );
	return ( $page && 'publish' === $page->post_status && '' !== trim( $page->post_content ) ) ? $page : null;
}

/**
 * Contents of the "Size guide" tab.
 */
function bangla_fashion_size_guide_tab() {
	$page = bangla_fashion_size_guide_page();
	if ( ! $page ) {
		return;
	}
	echo '<h2>' . esc_html( get_the_title( $page ) ) . '</h2>';
	echo '<div class="bf-size-guide">';
	echo apply_filters( 'the_content', $page->post_content ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- page content filtered like any post.
	echo '</div>';
}
