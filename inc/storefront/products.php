<?php
/**
 * Product cards in shop grids: one badge (sale percentage, best choice or
 * new), a second photo on hover, and the category above the name.
 *
 * @package BanglaFashion
 */

defined( 'ABSPATH' ) || exit;

add_action( 'woocommerce_before_shop_loop_item_title', 'bangla_fashion_card_media_open', 5 );
add_action( 'woocommerce_before_shop_loop_item_title', 'bangla_fashion_card_hover_image', 11 );
add_action( 'woocommerce_before_shop_loop_item_title', 'bangla_fashion_card_badge', 12 );
add_action( 'woocommerce_before_shop_loop_item_title', 'bangla_fashion_card_media_close', 50 );
add_action( 'woocommerce_shop_loop_item_title', 'bangla_fashion_card_category', 5 );
add_filter( 'woocommerce_sale_flash', 'bangla_fashion_sale_flash', 10, 3 );

/**
 * Open the image box that holds the photos and the badge.
 */
function bangla_fashion_card_media_open() {
	echo '<div class="bf-card-media">';
}

/**
 * Close the image box.
 */
function bangla_fashion_card_media_close() {
	echo '</div>';
}

/**
 * The first gallery photo, shown when the card is hovered.
 */
function bangla_fashion_card_hover_image() {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return;
	}
	$gallery = $product->get_gallery_image_ids();
	if ( ! $gallery ) {
		return;
	}
	echo wp_get_attachment_image( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core markup.
		(int) $gallery[0],
		'woocommerce_thumbnail',
		false,
		array(
			'class'   => 'bf-card-alt',
			'alt'     => '',
			'loading' => 'lazy',
		)
	);
}

/**
 * Largest discount of a product, in whole percent.
 *
 * @param WC_Product $product Product.
 * @return int
 */
function bangla_fashion_discount_percent( $product ) {
	$best   = 0;
	$prices = array();
	if ( $product->is_type( 'variable' ) ) {
		$all = $product->get_variation_prices();
		foreach ( $all['regular_price'] as $id => $regular ) {
			$prices[] = array( (float) $regular, (float) $all['sale_price'][ $id ] );
		}
	} elseif ( $product->is_type( 'grouped' ) ) {
		foreach ( $product->get_children() as $child_id ) {
			$child = wc_get_product( $child_id );
			if ( $child ) {
				$prices[] = array( (float) $child->get_regular_price(), (float) $child->get_sale_price() );
			}
		}
	} else {
		$prices[] = array( (float) $product->get_regular_price(), (float) $product->get_sale_price() );
	}
	foreach ( $prices as $pair ) {
		if ( $pair[0] > 0 && $pair[1] > 0 && $pair[1] < $pair[0] ) {
			$best = max( $best, (int) round( ( 1 - $pair[1] / $pair[0] ) * 100 ) );
		}
	}
	return $best;
}

/**
 * Sale badge with the discount, e.g. "-20%".
 *
 * @param string     $html    Default badge.
 * @param WP_Post    $post    Product post.
 * @param WC_Product $product Product.
 * @return string
 */
function bangla_fashion_sale_flash( $html, $post, $product ) {
	if ( ! $product instanceof WC_Product ) {
		return $html;
	}
	$percent = bangla_fashion_discount_percent( $product );
	if ( ! $percent ) {
		return '<span class="onsale bf-badge bf-badge--sale">' . esc_html__( 'Sale', 'bangla-fashion' ) . '</span>';
	}
	/* translators: %d: discount in percent. */
	$label = sprintf( __( '-%d%%', 'bangla-fashion' ), $percent );
	if ( bangla_fashion_option( 'bf_bangla_digits' ) ) {
		$label = bangla_fashion_to_bangla_digits( $label );
	}
	return '<span class="onsale bf-badge bf-badge--sale">' . esc_html( $label ) . '</span>';
}

/**
 * "Best choice" for featured products and "New" for recent ones, when
 * the product is not on sale (the sale badge already shows then).
 */
function bangla_fashion_card_badge() {
	global $product;
	if ( ! $product instanceof WC_Product || $product->is_on_sale() ) {
		return;
	}
	if ( $product->is_featured() ) {
		echo '<span class="bf-badge bf-badge--featured">' . esc_html__( 'Best choice', 'bangla-fashion' ) . '</span>';
		return;
	}
	$days    = absint( bangla_fashion_option( 'bf_new_badge_days' ) );
	$created = $product->get_date_created();
	if ( $days && $created && $created->getTimestamp() > time() - $days * DAY_IN_SECONDS ) {
		echo '<span class="bf-badge bf-badge--new">' . esc_html__( 'New', 'bangla-fashion' ) . '</span>';
	}
}

/**
 * The product's main category above its name.
 */
function bangla_fashion_card_category() {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return;
	}
	$terms = get_the_terms( $product->get_id(), 'product_cat' );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return;
	}
	$default = (int) get_option( 'default_product_cat' );
	foreach ( $terms as $term ) {
		if ( $term->term_id !== $default ) {
			echo '<span class="bf-card-cat">' . esc_html( $term->name ) . '</span>';
			return;
		}
	}
}
