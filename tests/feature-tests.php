<?php
/**
 * Feature tests for the Bangla Fashion theme.
 *
 * Runs inside a real WordPress + WooCommerce + GeneratePress install, with
 * this theme active. Use a throwaway test site: the tests create products,
 * pages and shipping zones, and delete every existing shipping zone.
 *
 *     WP_PATH=/path/to/wordpress php tests/feature-tests.php
 *
 * @package BanglaFashion
 */
$wp_path = getenv( 'WP_PATH' );
if ( ! $wp_path || ! file_exists( rtrim( $wp_path, '/' ) . '/wp-load.php' ) ) {
	fwrite( STDERR, "Set WP_PATH to the folder that contains wp-load.php.\n" );
	exit( 2 );
}
$_SERVER['HTTP_HOST']   = 'localhost';
$_SERVER['REQUEST_URI'] = '/';
require rtrim( $wp_path, '/' ) . '/wp-load.php';
if ( 'bangla-fashion' !== get_stylesheet() || ! class_exists( 'WooCommerce' ) ) {
	fwrite( STDERR, "Activate the Bangla Fashion theme and WooCommerce on the test site first.\n" );
	exit( 2 );
}
wp_set_current_user( 1 );

$pass = 0;
$fail = 0;
function check( $label, $cond, $extra = '' ) {
	global $pass, $fail;
	if ( $cond ) {
		$pass++;
		echo "  ok   $label\n";
	} else {
		$fail++;
		echo "  FAIL $label" . ( '' !== $extra ? " → $extra" : '' ) . "\n";
	}
}

// Start clean.
remove_theme_mods();
foreach ( WC_Shipping_Zones::get_zones() as $z ) { WC_Shipping_Zones::delete_zone( $z['id'] ); }
update_option( 'woocommerce_default_country', 'BD:BD-54' );
update_option( 'woocommerce_currency', 'BDT' );
update_option( 'woocommerce_checkout_phone_field', 'required' );

echo "Theme\n";
check( 'child theme active', 'bangla-fashion' === get_stylesheet() && 'generatepress' === get_template() );
check( 'version constant matches style.css', wp_get_theme()->get( 'Version' ) === BANGLA_FASHION_VERSION, BANGLA_FASHION_VERSION );
check( 'WooCommerce modules loaded', function_exists( 'bangla_fashion_bd_locale' ) && function_exists( 'bangla_fashion_create_zone' ) );

echo "Phone numbers\n";
$cases = array(
	'01712345678'      => '01712345678',
	'+8801712345678'   => '01712345678',
	'8801712345678'    => '01712345678',
	'008801712345678'  => '01712345678',
	'017-1234 5678'    => '01712345678',
	'০১৭১২৩৪৫৬৭৮'      => '01712345678',
	'+880 1912-345678' => '01912345678',
	'1712345678'       => '01712345678',
	'01212345678'      => false,
	'0171234567'       => false,
	'017123456789'     => false,
	'02-9123456'       => false,
	''                 => false,
	'hello'            => false,
);
foreach ( $cases as $in => $want ) {
	$got = bangla_fashion_normalize_bd_mobile( (string) $in );
	check( "normalize '$in'", $got === $want, var_export( $got, true ) );
}

echo "Bangla digits\n";
check( 'plain digits', '১,২৫০.০০' === bangla_fashion_to_bangla_digits( '1,250.00' ) );
check( 'markup and entities kept', '<span class="a1">&#2547;&nbsp;১২০</span>' === bangla_fashion_to_bangla_digits( '<span class="a1">&#2547;&nbsp;120</span>' ), bangla_fashion_to_bangla_digits( '<span class="a1">&#2547;&nbsp;120</span>' ) );
check( 'back to western', '0123456789' === bangla_fashion_to_western_digits( '০১২৩৪৫৬৭৮৯' ) );

echo "Districts\n";
$wc_states = include WC()->plugin_path() . '/i18n/states.php';
check( '64 BD districts in WooCommerce', 64 === count( $wc_states['BD'] ) );
check( 'Bangla name for every WooCommerce district', array() === array_diff_key( $wc_states['BD'], bangla_fashion_bangla_districts() ) && 64 === count( bangla_fashion_bangla_districts() ) );
set_theme_mod( 'bf_district_names', 'both' );
$states = apply_filters( 'woocommerce_states', $wc_states );
check( 'both: Dhaka (ঢাকা)', 'Dhaka (ঢাকা)' === $states['BD']['BD-13'], $states['BD']['BD-13'] );
check( 'both: trims WooCommerce trailing space', 'Faridpur (ফরিদপুর)' === $states['BD']['BD-15'], $states['BD']['BD-15'] );
set_theme_mod( 'bf_district_names', 'bangla' );
$states = apply_filters( 'woocommerce_states', $wc_states );
check( 'bangla: ঢাকা', 'ঢাকা' === $states['BD']['BD-13'] );
set_theme_mod( 'bf_district_names', 'english' );
$states = apply_filters( 'woocommerce_states', $wc_states );
check( 'english: unchanged', 'Dhaka' === $states['BD']['BD-13'] );
check( 'other countries untouched', $states['IN'] === $wc_states['IN'] );
remove_theme_mod( 'bf_district_names' );

echo "Checkout locale\n";
$locale = WC()->countries->get_country_locale();
$bd     = $locale['BD'];
check( 'postcode hidden + optional', ! empty( $bd['postcode']['hidden'] ) && false === $bd['postcode']['required'] );
check( 'company hidden', ! empty( $bd['company']['hidden'] ) );
check( 'address_2 hidden', ! empty( $bd['address_2']['hidden'] ) );
check( 'one Full name field', false === $bd['last_name']['required'] && ! empty( $bd['last_name']['hidden'] ) && 'Full name' === $bd['first_name']['label'] );
check( 'district before area', $bd['state']['priority'] < $bd['city']['priority'] );
check( 'labels', 'District' === $bd['state']['label'] && 'Area / Thana' === $bd['city']['label'] && 'Mobile number' === $bd['phone']['label'] );
check( 'other country untouched', empty( $locale['IN']['postcode']['hidden'] ) );
$fields = WC()->countries->get_address_fields( 'BD', 'billing_' );
check( 'classic billing: postcode hidden/optional', empty( $fields['billing_postcode']['required'] ), wp_json_encode( $fields['billing_postcode'] ?? null ) );
check( 'classic billing: phone labelled', isset( $fields['billing_phone'] ) && 'Mobile number' === $fields['billing_phone']['label'] );
set_theme_mod( 'bf_simplify_checkout', false );
$reset = function () { WC()->countries->locale = array(); };
$reset();
$locale_off = WC()->countries->get_country_locale();
check( 'switch off restores WooCommerce rules', empty( $locale_off['BD']['postcode']['hidden'] ) );
remove_theme_mod( 'bf_simplify_checkout' );
$reset();

echo "Phone validation\n";
$e = new WP_Error();
bangla_fashion_validate_classic_checkout( array( 'billing_country' => 'BD', 'billing_phone' => '12345' ), $e );
check( 'classic: invalid rejected', $e->has_errors() );
$e = new WP_Error();
bangla_fashion_validate_classic_checkout( array( 'billing_country' => 'BD', 'billing_phone' => '' ), $e );
check( 'classic: empty rejected', $e->has_errors() );
$e = new WP_Error();
bangla_fashion_validate_classic_checkout( array( 'billing_country' => 'BD', 'billing_phone' => '+880 1712-345678' ), $e );
check( 'classic: valid accepted', ! $e->has_errors() );
$e = new WP_Error();
bangla_fashion_validate_classic_checkout( array( 'billing_country' => 'IN', 'billing_phone' => '12345' ), $e );
check( 'classic: other country ignored', ! $e->has_errors() );
$posted = apply_filters( 'woocommerce_checkout_posted_data', array( 'billing_country' => 'BD', 'billing_phone' => '+880 1712-345678' ) );
check( 'classic: saved as 01XXXXXXXXX', '01712345678' === $posted['billing_phone'], $posted['billing_phone'] );

$order = new WC_Order();
$order->set_billing_country( 'BD' );
$order->set_billing_phone( '017123' );
$e = new WP_Error();
do_action( 'woocommerce_checkout_validate_order_before_payment', $order, $e );
check( 'blocks: invalid rejected via WooCommerce hook', $e->has_errors() );
$order->set_billing_phone( '+8801812345678' );
do_action( 'woocommerce_store_api_checkout_update_order_from_request', $order, new WP_REST_Request() );
check( 'blocks: saved as 01XXXXXXXXX', '01812345678' === $order->get_billing_phone(), $order->get_billing_phone() );
$e = new WP_Error();
do_action( 'woocommerce_checkout_validate_order_before_payment', $order, $e );
check( 'blocks: valid accepted', ! $e->has_errors() );
update_option( 'woocommerce_checkout_phone_field', 'hidden' );
$e = new WP_Error();
$order->set_billing_phone( '' );
do_action( 'woocommerce_checkout_validate_order_before_payment', $order, $e );
check( 'hidden phone field never blocks orders', ! $e->has_errors() );
update_option( 'woocommerce_checkout_phone_field', 'required' );

echo "Prices\n";
check( 'English digits by default', false !== strpos( wc_price( 1250 ), '1,250' ), wc_price( 1250 ) );
set_theme_mod( 'bf_bangla_digits', true );
$p = wc_price( 1250 );
check( 'Bangla digits when on', false !== strpos( $p, '১,২৫০' ) && false !== strpos( $p, '&#2547;' ), $p );
require_once ABSPATH . 'wp-admin/includes/screen.php';
require_once ABSPATH . 'wp-admin/includes/class-wp-screen.php';
set_current_screen( 'edit-product' );
check( 'admin screens keep English digits', false !== strpos( wc_price( 1250 ), '1,250' ) );
bangla_fashion_rendering_email( true );
check( 'emails sent from admin get Bangla digits', false !== strpos( wc_price( 1250 ), '১,২৫০' ) );
bangla_fashion_rendering_email( false );
$GLOBALS['current_screen'] = null;
remove_theme_mod( 'bf_bangla_digits' );

echo "Product tabs\n";
$product = new WC_Product_Simple();
$product->set_name( 'Jamdani Saree' );
$product->set_regular_price( '4500' );
$product->set_status( 'publish' );
$product->save();
$_POST = array(
	BANGLA_FASHION_META_FABRIC => 'Cotton Jamdani',
	BANGLA_FASHION_META_CARE   => "Dry clean only\r\nStore folded <b>in muslin</b>",
);
bangla_fashion_save_product_fields( $product );
$product->save();
$_POST   = array();
$product = wc_get_product( $product->get_id() );
check( 'fabric saved', 'Cotton Jamdani' === $product->get_meta( BANGLA_FASHION_META_FABRIC ) );
check( 'care saved and stripped of tags', "Dry clean only\nStore folded in muslin" === $product->get_meta( BANGLA_FASHION_META_CARE ), var_export( $product->get_meta( BANGLA_FASHION_META_CARE ), true ) );
$GLOBALS['product'] = $product;
$GLOBALS['post'] = get_post( $product->get_id() );
$tabs = apply_filters( 'woocommerce_product_tabs', array() );
check( 'fabric tab added', isset( $tabs['bangla_fashion_fabric'] ) );
check( 'no size tab without a page', ! isset( $tabs['bangla_fashion_size_guide'] ) );
$guide = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Size guide', 'post_content' => '<table><tr><th>Size</th><th>Chest</th></tr><tr><td>M</td><td>38</td></tr></table>' ) );
set_theme_mod( 'bf_size_guide_page', $guide );
$tabs = apply_filters( 'woocommerce_product_tabs', array() );
check( 'size tab added', isset( $tabs['bangla_fashion_size_guide'] ) );
ob_start();
bangla_fashion_fabric_tab();
bangla_fashion_size_guide_tab();
$html = ob_get_clean();
check( 'tab HTML', false !== strpos( $html, 'Cotton Jamdani' ) && false !== strpos( $html, '<li>Dry clean only</li>' ) && false !== strpos( $html, '<th>Chest</th>' ), $html );
wp_update_post( array( 'ID' => $guide, 'post_status' => 'draft' ) );
check( 'draft size page hidden', null === bangla_fashion_size_guide_page() );
wp_update_post( array( 'ID' => $guide, 'post_status' => 'publish' ) );

echo "WhatsApp\n";
check( 'no number, no link', '' === bangla_fashion_whatsapp_link( 'x' ) );
set_theme_mod( 'bf_whatsapp_number', '01712-345678' );
check( 'wa.me link', 'https://wa.me/8801712345678?text=hi%20there' === bangla_fashion_whatsapp_link( 'hi there' ), bangla_fashion_whatsapp_link( 'hi there' ) );
set_theme_mod( 'bf_whatsapp_number', '+44 7700 900123' );
check( 'international number allowed', 'https://wa.me/447700900123' === bangla_fashion_whatsapp_link() );
set_theme_mod( 'bf_whatsapp_number', '01712345678' );
$GLOBALS['post'] = get_post( $product->get_id() );
setup_postdata( $GLOBALS['post'] );
ob_start();
bangla_fashion_product_whatsapp_button();
$btn = ob_get_clean();
check( 'product button', false !== strpos( $btn, 'wa.me/8801712345678?text=' ) && false !== strpos( $btn, rawurlencode( 'Jamdani Saree' ) ), $btn );
wp_reset_postdata();

echo "Footer\n";
check( 'credit replaced', false !== strpos( apply_filters( 'generate_copyright', 'Built with GeneratePress' ), '© ' . wp_date( 'Y' ) . ' ' . get_bloginfo( 'name' ) ) );
set_theme_mod( 'bf_footer_text', '<script>x</script><a href="https://example.com" onclick="x()">Hi</a>' );
$f = apply_filters( 'generate_copyright', '' );
check( 'footer text sanitised', false === strpos( $f, '<script' ) && false === strpos( $f, 'onclick' ) && false !== strpos( $f, 'href="https://example.com"' ), $f );
remove_theme_mod( 'bf_footer_text' );

echo "Delivery zones\n";
$s = bangla_fashion_bd_zone_summary();
check( 'starts with no BD zones', ! $s['has_dhaka'] && ! $s['has_country'] );
// Like the live site: one zone for all of Bangladesh at ৳130.
bangla_fashion_create_zone( 'Bangladesh', 0, 'BD', 'country', 130 );
bangla_fashion_create_zone( 'India', 1, 'IN', 'country', 900 );
$s = bangla_fashion_bd_zone_summary();
check( 'country zone detected', $s['has_country'] && ! $s['has_dhaka'] );
check( 'adds Inside Dhaka', true === bangla_fashion_add_missing_zones( 70, 999 ) );
$s = bangla_fashion_bd_zone_summary();
check( 'Dhaka zone detected', $s['has_dhaka'] );
check( 'existing country zone kept, no Outside Dhaka added', 2 === count( $s['zones'] ) && 'Bangladesh' === $s['zones'][1]['name'], wp_json_encode( $s['zones'] ) );
$pkg  = array( 'destination' => array( 'country' => 'BD', 'state' => 'BD-13', 'postcode' => '', 'city' => '' ) );
$zone = WC_Shipping_Zones::get_zone_matching_package( $pkg );
check( 'Dhaka address matches Inside Dhaka', 'Inside Dhaka' === $zone->get_zone_name(), $zone->get_zone_name() );
$methods = $zone->get_shipping_methods( true );
$m       = reset( $methods );
check( 'Inside Dhaka charge ৳70', $m && '70' === (string) $m->get_option( 'cost' ) && 'Home delivery' === $m->get_title(), $m ? $m->get_option( 'cost' ) . ' / ' . $m->get_title() : 'none' );
$pkg['destination']['state'] = 'BD-54';
$zone = WC_Shipping_Zones::get_zone_matching_package( $pkg );
$methods = $zone->get_shipping_methods( true );
$m       = reset( $methods );
check( 'Rajshahi address still gets the ৳130 zone', 'Bangladesh' === $zone->get_zone_name() && '130' === (string) $m->get_option( 'cost' ), $zone->get_zone_name() );
$orders = wp_list_pluck( WC_Shipping_Zones::get_zones(), 'zone_order', 'zone_name' );
check( 'other zones keep their relative order', $orders['Inside Dhaka'] < $orders['Bangladesh'] && $orders['Bangladesh'] < $orders['India'], wp_json_encode( $orders ) );
check( 'running again changes nothing', false === bangla_fashion_add_missing_zones( 70, 130 ) && 3 === count( WC_Shipping_Zones::get_zones() ) );

// A fresh shop with no zones gets both.
foreach ( WC_Shipping_Zones::get_zones() as $z ) { WC_Shipping_Zones::delete_zone( $z['id'] ); }
bangla_fashion_add_missing_zones( 60, 120 );
$pkg['destination']['state'] = 'BD-13';
check( 'fresh shop: Dhaka → Inside Dhaka', 'Inside Dhaka' === WC_Shipping_Zones::get_zone_matching_package( $pkg )->get_zone_name() );
$pkg['destination']['state'] = 'BD-60';
$zone    = WC_Shipping_Zones::get_zone_matching_package( $pkg );
$methods = $zone->get_shipping_methods( true );
$m       = reset( $methods );
check( 'fresh shop: Sylhet → Outside Dhaka ৳120', 'Outside Dhaka' === $zone->get_zone_name() && '120' === (string) $m->get_option( 'cost' ), $zone->get_zone_name() );

echo "Updater\n";
$release = json_encode(
	array(
		'tag_name'   => 'v9.9.0',
		'draft'      => false,
		'prerelease' => false,
		'html_url'   => 'https://github.com/sajupro/bangla-fashion/releases/tag/v9.9.0',
		'assets'     => array(
			array( 'name' => 'other.zip', 'browser_download_url' => 'https://github.com/sajupro/bangla-fashion/releases/download/v9.9.0/other.zip' ),
			array( 'name' => 'bangla-fashion.zip', 'browser_download_url' => 'https://github.com/sajupro/bangla-fashion/releases/download/v9.9.0/bangla-fashion.zip' ),
		),
	)
);
$r = bangla_fashion_parse_release( 200, $release );
check( 'parses version and package', $r && '9.9.0' === $r['version'] && false !== strpos( $r['package'], '/v9.9.0/bangla-fashion.zip' ) );
check( 'rejects missing asset', null === bangla_fashion_parse_release( 200, str_replace( 'bangla-fashion.zip"', 'x.zip"', $release ) ) );
check( 'rejects foreign download URL', null === bangla_fashion_parse_release( 200, str_replace( 'https:\/\/github.com\/sajupro\/bangla-fashion\/releases\/download\/v9.9.0\/bangla-fashion.zip', 'https:\/\/evil.example\/b.zip', $release ) ) );
check( 'rejects prerelease', null === bangla_fashion_parse_release( 200, str_replace( '"prerelease":false', '"prerelease":true', $release ) ) );
check( 'rejects HTTP error', null === bangla_fashion_parse_release( 403, $release ) );

$requests = 0;
$mock     = function ( $pre, $args, $url ) use ( $release, &$requests ) {
	if ( 0 === strpos( $url, 'https://api.github.com/' ) ) {
		$requests++;
		return array(
			'headers'  => array(),
			'body'     => $release,
			'response' => array( 'code' => 200, 'message' => 'OK' ),
			'cookies'  => array(),
		);
	}
	return $pre;
};
add_filter( 'pre_http_request', $mock, 10, 3 );
delete_site_transient( BANGLA_FASHION_UPDATE_TRANSIENT );
$theme  = wp_get_theme( 'bangla-fashion' );
$update = apply_filters( 'update_themes_github.com', false, array( 'UpdateURI' => $theme->get( 'UpdateURI' ), 'RequiresPHP' => '7.4', 'RequiresWP' => '6.5' ), 'bangla-fashion' );
check( 'Update URI header read by WordPress', 'https://github.com/sajupro/bangla-fashion' === $theme->get( 'UpdateURI' ) );
check( 'offers update', is_array( $update ) && '9.9.0' === $update['version'] && 'bangla-fashion' === $update['theme'] );
apply_filters( 'update_themes_github.com', false, array( 'UpdateURI' => $theme->get( 'UpdateURI' ) ), 'bangla-fashion' );
check( 'second check served from cache', 1 === $requests, "$requests requests" );
check( 'ignores other GitHub themes', false === apply_filters( 'update_themes_github.com', false, array( 'UpdateURI' => 'https://github.com/someone/else' ), 'else' ) );

// Full WordPress update check, as wp-cron runs it.
delete_site_transient( 'update_themes' );
add_filter(
	'pre_http_request',
	function ( $pre, $args, $url ) {
		if ( false !== strpos( $url, 'api.wordpress.org/themes/update-check' ) ) {
			return array( 'headers' => array(), 'body' => wp_json_encode( array( 'themes' => array(), 'translations' => array(), 'no_update' => array() ) ), 'response' => array( 'code' => 200, 'message' => 'OK' ), 'cookies' => array() );
		}
		return $pre;
	},
	9,
	3
);
wp_update_themes();
$t = get_site_transient( 'update_themes' );
check( 'shows in Dashboard → Updates', isset( $t->response['bangla-fashion'] ) && '9.9.0' === $t->response['bangla-fashion']['new_version'] && false !== strpos( $t->response['bangla-fashion']['package'], 'bangla-fashion.zip' ), wp_json_encode( $t->response['bangla-fashion'] ?? null ) );

echo "Storefront design\n";
check( 'storefront modules loaded', function_exists( 'bangla_fashion_header' ) && function_exists( 'bangla_fashion_home_sections' ) && function_exists( 'bangla_fashion_card_badge' ) );
check( 'storefront on by default', bangla_fashion_storefront( 'header' ) && bangla_fashion_storefront( 'home' ) && bangla_fashion_storefront( 'footer' ) );
$sale = new WC_Product_Simple();
$sale->set_regular_price( '1000' );
$sale->set_sale_price( '750' );
check( 'discount percent', 25 === bangla_fashion_discount_percent( $sale ) );
check( 'datetime sanitiser', '2027-01-31T23:59' === bangla_fashion_sanitize_datetime( '2027-01-31T23:59' ) && '' === bangla_fashion_sanitize_datetime( 'soon' ) );
check( 'default hero slide', 1 === count( bangla_fashion_hero_slides() ) );
check( 'three benefits', 3 === count( bangla_fashion_values() ) );
ob_start();
bangla_fashion_header();
$header = ob_get_clean();
check( 'header has search, cart and drawer', false !== strpos( $header, 'name="post_type" value="product"' ) && false !== strpos( $header, 'bf-cart-count' ) && false !== strpos( $header, 'id="bf-drawer"' ) );
set_theme_mod( 'bf_sf_home', false );
check( 'homepage can be switched off', ! bangla_fashion_storefront( 'home' ) );
remove_theme_mod( 'bf_sf_home' );

echo "\n$pass passed, $fail failed\n";
exit( $fail ? 1 : 0 );
