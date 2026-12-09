<?php
/**
 * Locally hosted Noto Sans Bengali (SIL Open Font License 1.1).
 *
 * Three variable-weight subsets (Bengali, Latin, Latin Extended) are
 * loaded with unicode-range, so a page only downloads the parts it uses.
 * Nothing is requested from Google.
 *
 * @package BanglaFashion
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether the bundled Bangla font is turned on.
 *
 * @return bool
 */
function bangla_fashion_uses_bundled_font() {
	return 'noto-sans-bengali' === bangla_fashion_option( 'bf_font' );
}

/**
 * The @font-face rules for the bundled font.
 *
 * @return string
 */
function bangla_fashion_font_face_css() {
	$base    = BANGLA_FASHION_URI . '/assets/fonts/';
	$subsets = array(
		'bengali'   => 'U+0951-0952,U+0964-0965,U+0980-09FE,U+1CD0,U+1CD2,U+1CD5-1CD6,U+1CD8,U+1CE1,U+1CEA,U+1CED,U+1CF2,U+1CF5-1CF7,U+200C-200D,U+20B9,U+25CC,U+A8F1',
		'latin-ext' => 'U+0100-02BA,U+02BD-02C5,U+02C7-02CC,U+02CE-02D7,U+02DD-02FF,U+0304,U+0308,U+0329,U+1D00-1DBF,U+1E00-1E9F,U+1EF2-1EFF,U+2020,U+20A0-20AB,U+20AD-20C0,U+2113,U+2C60-2C7F,U+A720-A7FF',
		'latin'     => 'U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD',
	);
	$css = '';
	foreach ( $subsets as $subset => $range ) {
		$url  = esc_url( $base . 'noto-sans-bengali-' . $subset . '-wght-normal.woff2?ver=' . BANGLA_FASHION_VERSION );
		$css .= "@font-face{font-family:'Noto Sans Bengali';font-style:normal;font-display:swap;font-weight:100 900;src:url('{$url}') format('woff2');unicode-range:{$range};}\n";
	}
	return $css;
}

add_action( 'wp_enqueue_scripts', 'bangla_fashion_enqueue_font', 20 );

/**
 * Print the font rules on the front end and set the site-wide font stack.
 */
function bangla_fashion_enqueue_font() {
	if ( ! bangla_fashion_uses_bundled_font() ) {
		return;
	}
	$stack = "'Noto Sans Bengali', -apple-system, system-ui, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif";
	$css   = bangla_fashion_font_face_css();
	$css  .= ":root{--bf-font:{$stack};}\n";
	$css  .= 'body,button,input,select,textarea,.main-title,.main-navigation a,h1,h2,h3,h4,h5,h6,.wc-block-components-text-input input,.wc-block-components-combobox .wc-block-components-combobox-control input,.wc-block-components-button{font-family:var(--bf-font);}' . "\n";
	wp_add_inline_style( 'bangla-fashion', $css );
}

add_action( 'wp_head', 'bangla_fashion_preload_font', 2 );

/**
 * Preload the Bengali subset: it is used on almost every page of a Bangla
 * site and is the largest file.
 */
function bangla_fashion_preload_font() {
	if ( ! bangla_fashion_uses_bundled_font() ) {
		return;
	}
	printf(
		'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
		esc_url( BANGLA_FASHION_URI . '/assets/fonts/noto-sans-bengali-bengali-wght-normal.woff2?ver=' . BANGLA_FASHION_VERSION )
	);
}

add_filter( 'block_editor_settings_all', 'bangla_fashion_editor_font' );

/**
 * Use the same font inside the block editor canvas, so content looks as it
 * will on the site. Styles passed here are loaded into the editor iframe.
 *
 * @param array $settings Block editor settings.
 * @return array
 */
function bangla_fashion_editor_font( $settings ) {
	if ( ! bangla_fashion_uses_bundled_font() ) {
		return $settings;
	}
	$settings['styles']   = isset( $settings['styles'] ) && is_array( $settings['styles'] ) ? $settings['styles'] : array();
	$settings['styles'][] = array(
		'css' => bangla_fashion_font_face_css() . "body{font-family:'Noto Sans Bengali',system-ui,sans-serif;line-height:1.75;}",
	);
	return $settings;
}
