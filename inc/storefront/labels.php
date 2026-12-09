<?php
/**
 * Bangla storefront labels.
 *
 * The brand guidelines put Bangla first. When "Storefront labels" is set
 * to Bangla, the theme's own storefront strings and WooCommerce's
 * product-card buttons are shown in Bangla, whatever the site language.
 * Admin screens keep the site language.
 *
 * @package BanglaFashion
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether Bangla labels are on for this request.
 *
 * @return bool
 */
function bangla_fashion_bangla_labels() {
	// Read the theme mod directly: bangla_fashion_option() builds the
	// translated defaults, which would call this filter again.
	return ! is_admin() && 'bn' === get_theme_mod( 'bf_labels', 'en' );
}

/**
 * English storefront string => Bangla.
 *
 * @return array<string, string>
 */
function bangla_fashion_label_map() {
	return array(
		'%1$d of %2$d'          => '%2$d-এর মধ্যে %1$d',
		'-%d%%'                 => '%d%% ছাড়',
		'%s product'            => '%sটি পণ্য',
		'%s products'           => '%sটি পণ্য',
		'Account'               => 'অ্যাকাউন্ট',
		'All products'          => 'সব পণ্য',
		'Best choice'           => 'সেরা পছন্দ',
		'Best sellers'          => 'বেশি বিক্রিত',
		'Cart'                  => 'কার্ট',
		'Chat on WhatsApp'      => 'হোয়াটসঅ্যাপে কথা বলুন',
		'Close menu'            => 'মেনু বন্ধ করুন',
		'Contact us'            => 'যোগাযোগ',
		'Copied'                => 'কপি হয়েছে',
		'Days'                  => 'দিন',
		'Help'                  => 'সহায়তা',
		'Highlights'            => 'বিশেষ আকর্ষণ',
		'Hours'                 => 'ঘণ্টা',
		'Menu'                  => 'মেনু',
		'Minutes'               => 'মিনিট',
		'New arrivals'          => 'নতুন এসেছে',
		'New'                   => 'নতুন',
		'Next slide'            => 'পরের স্লাইড',
		'On sale'               => 'ছাড়ে',
		'Our picks'             => 'আমাদের বাছাই',
		'Previous slide'        => 'আগের স্লাইড',
		'Rated %d out of 5'     => '৫-এর মধ্যে %d রেটিং',
		'Sale'                  => 'ছাড়',
		'Search for products…'  => 'পণ্য খুঁজুন…',
		'Search products'       => 'পণ্য খুঁজুন',
		'Search'                => 'খুঁজুন',
		'Seconds'               => 'সেকেন্ড',
		'Shop all'              => 'সব দেখুন',
		'Shop categories'       => 'পণ্যের ক্যাটাগরি',
		'Shop'                  => 'কেনাকাটা',
		'Sign in'               => 'সাইন ইন',
		'Slide %d'              => 'স্লাইড %d',
		'Use code'              => 'কোড ব্যবহার করুন',
		'Verified buyer'        => 'যাচাইকৃত ক্রেতা',
		'View %s'               => '%s দেখুন',
		'View all products'     => 'সব পণ্য দেখুন',
		'View all'              => 'সব দেখুন',
		'Why shop with us'      => 'কেন আমাদের থেকে কিনবেন',
		'Order on WhatsApp'     => 'হোয়াটসঅ্যাপে অর্ডার করুন',
		'Sign in / Register'    => 'সাইন ইন / রেজিস্টার',
		'What are you looking for?' => 'কী খুঁজছেন?',
		'All categories'        => 'সব ক্যাটাগরি',
		'Category'              => 'ক্যাটাগরি',
		'Find our store'        => 'আমাদের দোকান',
		'Shop now'              => 'এখনই কিনুন',
		'Filter'                => 'ফিল্টার',
		'Sort by:'              => 'সাজান:',
		'Price'                 => 'দাম',
		'Minimum price'         => 'সর্বনিম্ন দাম',
		'Maximum price'         => 'সর্বোচ্চ দাম',
		'Min'                   => 'সর্বনিম্ন',
		'Max'                   => 'সর্বোচ্চ',
		'Clear'                 => 'মুছুন',
		'Show products'         => 'পণ্য দেখুন',
		'Close'                 => 'বন্ধ করুন',
		'Most searched products' => 'সবচেয়ে বেশি খোঁজা পণ্য',
		'Most searched keywords' => 'জনপ্রিয় খোঁজ',
		'Close search'          => 'খোঁজ বন্ধ করুন',
		'Related products'      => 'সম্পর্কিত পণ্য',
		'See all results for "%s"' => '"%s"-এর সব ফলাফল দেখুন',
		'No products found. Try another word.' => 'কোনো পণ্য পাওয়া যায়নি। অন্য শব্দ দিয়ে খুঁজুন।',
		'Suggestions'           => 'পরামর্শ',
		'Collections'           => 'কালেকশন',
		'Add %s to cart'        => '%s কার্টে যোগ করুন',
		'Availability'          => 'স্টক',
		'In stock'              => 'স্টকে আছে',
		'Out of stock'          => 'স্টকে নেই',
		'The highest price is %s' => 'সর্বোচ্চ দাম %s',
		'Brand'                 => 'ব্র্যান্ড',
		'Apply'                 => 'প্রয়োগ করুন',
		'Clear all'             => 'সব মুছুন',
		'Your cart (%s)'        => 'আপনার কার্ট (%s)',
		'Your cart is empty.'   => 'আপনার কার্ট খালি।',
		'Add %s more for free delivery.' => 'ফ্রি ডেলিভারির জন্য আর %s-এর পণ্য যোগ করুন।',
		'You get free delivery.' => 'আপনি ফ্রি ডেলিভারি পাচ্ছেন।',
		'Decrease quantity'     => 'পরিমাণ কমান',
		'Increase quantity'     => 'পরিমাণ বাড়ান',
		'Remove %s'             => '%s সরান',
		'Pair well with'        => 'এর সাথে মানাবে',
		'View'                  => 'দেখুন',
		'Order note'            => 'অর্ডার নোট',
		'Delivery charge'       => 'ডেলিভারি চার্জ',
		'Coupon'                => 'কুপন',
		'Add a note for your order' => 'অর্ডারের জন্য নোট লিখুন',
		'Save'                  => 'সেভ করুন',
		'Free'                  => 'ফ্রি',
		'Delivery charge is shown at checkout.' => 'ডেলিভারি চার্জ চেকআউটে দেখাবে।',
		'Remove'                => 'সরান',
		'Coupon code'           => 'কুপন কোড',
		'Estimated total'       => 'আনুমানিক মোট',
		'Delivery charge is added at checkout.' => 'ডেলিভারি চার্জ চেকআউটে যোগ হবে।',
		'View cart'             => 'কার্ট দেখুন',
		'Check out'             => 'চেকআউট',
		'Chat with us on WhatsApp' => 'হোয়াটসঅ্যাপে আমাদের সাথে কথা বলুন',
	);
}

add_filter( 'gettext_bangla-fashion', 'bangla_fashion_translate_label', 10, 2 );
add_filter( 'ngettext_bangla-fashion', 'bangla_fashion_translate_plural', 10, 4 );

/**
 * @param string $translation Translated text.
 * @param string $text        Original text.
 * @return string
 */
function bangla_fashion_translate_label( $translation, $text ) {
	if ( ! bangla_fashion_bangla_labels() ) {
		return $translation;
	}
	$map = bangla_fashion_label_map();
	return isset( $map[ $text ] ) ? $map[ $text ] : $translation;
}

/**
 * @param string $translation Translated text.
 * @param string $single      Singular.
 * @param string $plural      Plural.
 * @param int    $number      Count.
 * @return string
 */
function bangla_fashion_translate_plural( $translation, $single, $plural, $number ) {
	if ( ! bangla_fashion_bangla_labels() ) {
		return $translation;
	}
	$map = bangla_fashion_label_map();
	$key = 1 === (int) $number ? $single : $plural;
	return isset( $map[ $key ] ) ? $map[ $key ] : $translation;
}

add_filter( 'woocommerce_product_add_to_cart_text', 'bangla_fashion_add_to_cart_text', 20, 2 );

/**
 * Product-card button in Bangla.
 *
 * @param string     $text    Button text.
 * @param WC_Product $product Product.
 * @return string
 */
function bangla_fashion_add_to_cart_text( $text, $product ) {
	if ( ! bangla_fashion_bangla_labels() || ! $product instanceof WC_Product ) {
		return $text;
	}
	if ( ! $product->is_purchasable() || ! $product->is_in_stock() ) {
		return 'বিস্তারিত দেখুন';
	}
	if ( $product->is_type( 'variable' ) ) {
		return 'সাইজ/রং বাছুন';
	}
	if ( $product->is_type( 'grouped' ) ) {
		return 'পণ্যগুলো দেখুন';
	}
	if ( $product->is_type( 'external' ) ) {
		return $text;
	}
	return 'কার্টে যোগ করুন';
}

add_filter( 'woocommerce_product_single_add_to_cart_text', 'bangla_fashion_single_add_to_cart_text', 20 );

/**
 * Product-page button in Bangla.
 *
 * @param string $text Button text.
 * @return string
 */
function bangla_fashion_single_add_to_cart_text( $text ) {
	return bangla_fashion_bangla_labels() ? 'কার্টে যোগ করুন' : $text;
}

add_filter( 'woocommerce_catalog_orderby', 'bangla_fashion_orderby_labels', 20 );

/**
 * Sort options in Bangla.
 *
 * @param array<string, string> $options Sort options.
 * @return array<string, string>
 */
function bangla_fashion_orderby_labels( $options ) {
	if ( ! bangla_fashion_bangla_labels() ) {
		return $options;
	}
	$bn = array(
		'menu_order' => 'সাধারণ ক্রম',
		'popularity' => 'বেশি বিক্রিত',
		'rating'     => 'সেরা রেটিং',
		'date'       => 'নতুন আগে',
		'price'      => 'দাম: কম থেকে বেশি',
		'price-desc' => 'দাম: বেশি থেকে কম',
	);
	foreach ( $options as $key => $label ) {
		if ( isset( $bn[ $key ] ) ) {
			$options[ $key ] = $bn[ $key ];
		}
	}
	return $options;
}
