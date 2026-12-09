<?php
/**
 * Footer credit text.
 *
 * @package BanglaFashion
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'generate_copyright', 'bangla_fashion_copyright' );

/**
 * Replace "Built with GeneratePress" with the text set in the Customizer.
 *
 * @param string $copyright Default GeneratePress copyright markup.
 * @return string
 */
function bangla_fashion_copyright( $copyright ) {
	$text = (string) bangla_fashion_option( 'bf_footer_text' );
	if ( '' === trim( $text ) ) {
		return $copyright;
	}
	$text = strtr(
		$text,
		array(
			'{year}' => wp_date( 'Y' ),
			'{site}' => get_bloginfo( 'name' ),
		)
	);
	if ( bangla_fashion_option( 'bf_bangla_digits' ) ) {
		$text = bangla_fashion_to_bangla_digits( $text );
	}
	return '<span class="copyright">' . bangla_fashion_sanitize_footer_text( $text ) . '</span>';
}
