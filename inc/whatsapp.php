<?php
/**
 * WhatsApp ordering: a button on product pages and an optional floating
 * chat button.
 *
 * @package BanglaFashion
 */

defined( 'ABSPATH' ) || exit;

/**
 * Inline SVG of a generic chat bubble, used on both buttons.
 *
 * @return string
 */
function bangla_fashion_chat_icon() {
	return '<svg class="bf-wa-icon" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M21 11.5a8.4 8.4 0 0 1-12.3 7.5L3 21l2-5.5A8.4 8.4 0 1 1 21 11.5z"/><path fill="currentColor" d="M8.5 10.5h.01M12 10.5h.01M15.5 10.5h.01" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg>';
}

add_action( 'woocommerce_single_product_summary', 'bangla_fashion_product_whatsapp_button', 35 );

/**
 * "Order on WhatsApp" button below Add to cart.
 */
function bangla_fashion_product_whatsapp_button() {
	if ( ! bangla_fashion_option( 'bf_whatsapp_product_button' ) || '' === bangla_fashion_whatsapp_number() ) {
		return;
	}
	$product = wc_get_product( get_the_ID() );
	if ( ! $product ) {
		return;
	}
	$template = (string) bangla_fashion_option( 'bf_whatsapp_message' );
	$message  = strtr(
		$template,
		array(
			'{product}' => wp_strip_all_tags( $product->get_name() ),
			'{url}'     => get_permalink( $product->get_id() ),
		)
	);
	$url = bangla_fashion_whatsapp_link( $message );

	printf(
		'<p class="bf-wa-order"><a class="button bf-wa-button" href="%1$s" target="_blank" rel="noopener" data-bf-message="%2$s">%3$s<span>%4$s</span></a></p>',
		esc_url( $url ),
		esc_attr( $message ),
		bangla_fashion_chat_icon(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
		esc_html__( 'Order on WhatsApp', 'bangla-fashion' )
	);

	if ( $product->is_type( 'variable' ) ) {
		wp_enqueue_script(
			'bangla-fashion-whatsapp',
			BANGLA_FASHION_URI . '/assets/js/whatsapp.js',
			array(),
			BANGLA_FASHION_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}
}

add_action( 'wp_footer', 'bangla_fashion_floating_whatsapp' );

/**
 * Floating chat button.
 */
function bangla_fashion_floating_whatsapp() {
	if ( ! bangla_fashion_option( 'bf_whatsapp_floating' ) ) {
		return;
	}
	$url = bangla_fashion_whatsapp_link();
	if ( '' === $url ) {
		return;
	}
	printf(
		'<a class="bf-wa-float" href="%1$s" target="_blank" rel="noopener" aria-label="%2$s">%3$s</a>',
		esc_url( $url ),
		esc_attr__( 'Chat with us on WhatsApp', 'bangla-fashion' ),
		bangla_fashion_chat_icon() // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
	);
}
