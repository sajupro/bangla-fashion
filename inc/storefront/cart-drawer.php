<?php
/**
 * Cart drawer: the header cart icon opens a drawer from the right with
 * the cart's items, a free-delivery progress bar, "Pair well with"
 * products, order note, delivery charges, coupon, total and checkout.
 *
 * The drawer body is a WooCommerce cart fragment, so it refreshes after
 * any add to cart. Quantity, remove, coupon and note changes go through
 * admin-ajax and return fresh fragments.
 *
 * @package BanglaFashion
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_footer', 'bangla_fashion_cart_drawer' );
add_filter( 'woocommerce_add_to_cart_fragments', 'bangla_fashion_cart_drawer_fragment' );
add_action( 'wp_enqueue_scripts', 'bangla_fashion_cart_drawer_assets', 20 );

foreach ( array( 'bf_cart_qty', 'bf_cart_coupon', 'bf_cart_note' ) as $bangla_fashion_action ) {
	add_action( 'wp_ajax_' . $bangla_fashion_action, 'bangla_fashion_cart_ajax' );
	add_action( 'wp_ajax_nopriv_' . $bangla_fashion_action, 'bangla_fashion_cart_ajax' );
}
unset( $bangla_fashion_action );

/**
 * Whether the drawer is used on this page (not on cart and checkout).
 *
 * @return bool
 */
function bangla_fashion_cart_drawer_enabled() {
	return function_exists( 'WC' ) && bangla_fashion_storefront( 'header' ) && ! is_cart() && ! is_checkout();
}

/**
 * Scripts: WooCommerce cart fragments and the drawer script.
 */
function bangla_fashion_cart_drawer_assets() {
	if ( ! bangla_fashion_cart_drawer_enabled() ) {
		return;
	}
	wp_enqueue_script( 'wc-cart-fragments' );
	wp_enqueue_script(
		'bangla-fashion-cart',
		BANGLA_FASHION_URI . '/assets/js/cart-drawer.js',
		array(),
		BANGLA_FASHION_VERSION,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	wp_localize_script(
		'bangla-fashion-cart',
		'bfCart',
		array(
			'ajax' => admin_url( 'admin-ajax.php' ),
		)
	);
}

/**
 * Amount for free delivery: the theme setting, or the lowest minimum of
 * any WooCommerce free shipping method. 0 when there is none.
 *
 * @return float
 */
function bangla_fashion_free_shipping_min() {
	$min = (float) bangla_fashion_option( 'bf_free_shipping_min' );
	if ( $min > 0 ) {
		return $min;
	}
	$found = 0.0;
	if ( class_exists( 'WC_Shipping_Zones' ) ) {
		$zones   = WC_Shipping_Zones::get_zones();
		$zones[] = array( 'shipping_methods' => ( new WC_Shipping_Zone( 0 ) )->get_shipping_methods( true ) );
		foreach ( $zones as $zone ) {
			foreach ( $zone['shipping_methods'] as $method ) {
				if ( 'free_shipping' === $method->id && 'yes' === $method->enabled && in_array( $method->requires, array( 'min_amount', 'either' ), true ) && (float) $method->min_amount > 0 ) {
					$found = $found ? min( $found, (float) $method->min_amount ) : (float) $method->min_amount;
				}
			}
		}
	}
	return $found;
}

/**
 * Delivery charges by zone, for "Delivery charge".
 *
 * @return array<int, array{0: string, 1: string}>
 */
function bangla_fashion_delivery_rates() {
	$rates = array();
	if ( ! class_exists( 'WC_Shipping_Zones' ) ) {
		return $rates;
	}
	foreach ( WC_Shipping_Zones::get_zones() as $zone ) {
		foreach ( $zone['shipping_methods'] as $method ) {
			if ( 'yes' !== $method->enabled ) {
				continue;
			}
			if ( 'free_shipping' === $method->id ) {
				$cost = __( 'Free', 'bangla-fashion' );
			} else {
				$value = isset( $method->cost ) ? (float) $method->cost : 0;
				$cost  = wp_strip_all_tags( wc_price( $value ) );
			}
			$rates[] = array( $zone['zone_name'], $cost );
			break;
		}
	}
	return $rates;
}

/**
 * Products for "Pair well with": cross-sells of the cart, then
 * up-sells, then best sellers; never items already in the cart.
 *
 * @return WC_Product[]
 */
function bangla_fashion_cart_pairs() {
	$in_cart = array();
	$ids     = array();
	foreach ( WC()->cart->get_cart() as $item ) {
		$in_cart[] = (int) $item['product_id'];
		$product   = wc_get_product( $item['product_id'] );
		if ( $product ) {
			$ids = array_merge( $ids, $product->get_cross_sell_ids(), $product->get_upsell_ids() );
		}
	}
	$ids = array_diff( array_unique( array_map( 'intval', $ids ) ), $in_cart );
	if ( count( $ids ) < 3 ) {
		foreach ( array_merge( bangla_fashion_home_query( 'best', 8 ), bangla_fashion_home_query( 'new', 8 ) ) as $product ) {
			$ids[] = $product->get_id();
		}
		$ids = array_diff( array_unique( $ids ), $in_cart );
	}
	$products = array();
	foreach ( $ids as $id ) {
		$product = wc_get_product( $id );
		if ( $product && $product->is_visible() && $product->is_in_stock() ) {
			$products[] = $product;
		}
		if ( 3 === count( $products ) ) {
			break;
		}
	}
	return $products;
}

/**
 * Number in the site's digit style.
 *
 * @param int $n Number.
 * @return string
 */
function bangla_fashion_num( $n ) {
	$text = number_format_i18n( $n );
	return bangla_fashion_option( 'bf_bangla_digits' ) ? bangla_fashion_to_bangla_digits( $text ) : $text;
}

/**
 * Drawer shell, printed once in the footer.
 */
function bangla_fashion_cart_drawer() {
	if ( ! bangla_fashion_cart_drawer_enabled() ) {
		return;
	}
	$announcement = trim( (string) bangla_fashion_option( 'bf_announcement' ) );
	?>
	<div id="bf-cart" class="bf-drawer bf-drawer--cart" hidden>
		<div class="bf-drawer__backdrop" data-bf-cart-close></div>
		<div class="bf-drawer__panel" role="dialog" aria-modal="true" aria-labelledby="bf-cart-title">
			<?php if ( '' !== $announcement ) : ?>
				<p class="bf-cart__announce"><?php echo esc_html( $announcement ); ?></p>
			<?php endif; ?>
			<?php bangla_fashion_cart_drawer_inner(); ?>
		</div>
	</div>
	<?php
}

/**
 * Drawer body (also the cart fragment).
 */
function bangla_fashion_cart_drawer_inner() {
	$cart  = WC()->cart;
	$count = $cart ? $cart->get_cart_contents_count() : 0;
	?>
	<div class="bf-cart-drawer__inner">
		<div class="bf-cart__head">
			<h2 class="bf-cart__title" id="bf-cart-title">
				<?php
				/* translators: %s: number of items. */
				echo esc_html( sprintf( __( 'Your cart (%s)', 'bangla-fashion' ), bangla_fashion_num( $count ) ) );
				?>
			</h2>
			<button type="button" class="bf-icon-button" data-bf-cart-close>
				<?php echo bangla_fashion_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
				<span class="screen-reader-text"><?php esc_html_e( 'Close', 'bangla-fashion' ); ?></span>
			</button>
		</div>

		<?php if ( ! $cart || $cart->is_empty() ) : ?>
			<div class="bf-cart__empty">
				<?php echo bangla_fashion_icon( 'bag', 40 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
				<p><?php esc_html_e( 'Your cart is empty.', 'bangla-fashion' ); ?></p>
				<a class="bf-button" href="<?php echo esc_url( bangla_fashion_shop_url() ); ?>"><?php esc_html_e( 'Shop now', 'bangla-fashion' ); ?></a>
			</div>
		</div>
			<?php
			return;
		endif;

		$subtotal = (float) $cart->get_displayed_subtotal();
		$free_min = bangla_fashion_free_shipping_min();
		$notices  = wc_get_notices( 'error' );
		wc_clear_notices();
		?>
		<div class="bf-cart__scroll">
			<?php if ( $free_min > 0 ) : ?>
				<?php $left = max( 0, $free_min - $subtotal ); ?>
				<div class="bf-cart__free">
					<p>
						<?php
						if ( $left > 0 ) {
							/* translators: %s: amount still needed. */
							echo wp_kses_post( sprintf( __( 'Add %s more for free delivery.', 'bangla-fashion' ), '<strong>' . wc_price( $left ) . '</strong>' ) );
						} else {
							esc_html_e( 'You get free delivery.', 'bangla-fashion' );
						}
						?>
					</p>
					<span class="bf-cart__bar"><span style="width: <?php echo esc_attr( (string) min( 100, round( $subtotal / $free_min * 100 ) ) ); ?>%"></span></span>
				</div>
			<?php endif; ?>

			<?php foreach ( $notices as $notice ) : ?>
				<p class="bf-cart__notice" role="alert"><?php echo wp_kses_post( is_array( $notice ) ? $notice['notice'] : $notice ); ?></p>
			<?php endforeach; ?>

			<ul class="bf-cart__items">
				<?php foreach ( $cart->get_cart() as $key => $item ) : ?>
					<?php
					$product = $item['data'];
					if ( ! $product || ! $product->exists() || $item['quantity'] <= 0 ) {
						continue;
					}
					$link = $product->is_visible() ? $product->get_permalink( $item ) : '';
					$meta = wc_get_formatted_cart_item_data( $item, true );
					?>
					<li class="bf-cart__item" data-key="<?php echo esc_attr( $key ); ?>" data-qty="<?php echo esc_attr( (string) (int) $item['quantity'] ); ?>">
						<a class="bf-cart__thumb" href="<?php echo esc_url( $link ); ?>" tabindex="-1"><?php echo $product->get_image( 'woocommerce_thumbnail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core markup. ?></a>
						<div class="bf-cart__info">
							<a class="bf-cart__name" href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $product->get_name() ); ?></a>
							<?php if ( '' !== trim( $meta ) ) : ?>
								<span class="bf-cart__meta"><?php echo esc_html( str_replace( "\n", ', ', trim( $meta ) ) ); ?></span>
							<?php endif; ?>
							<div class="bf-cart__row">
								<div class="bf-qty">
									<button type="button" data-bf-qty="-1" aria-label="<?php esc_attr_e( 'Decrease quantity', 'bangla-fashion' ); ?>">−</button>
									<span class="bf-qty__value"><?php echo esc_html( bangla_fashion_num( (int) $item['quantity'] ) ); ?></span>
									<button type="button" data-bf-qty="1" aria-label="<?php esc_attr_e( 'Increase quantity', 'bangla-fashion' ); ?>" <?php disabled( $product->get_max_purchase_quantity() > 0 && $item['quantity'] >= $product->get_max_purchase_quantity() ); ?>>+</button>
								</div>
								<span class="bf-cart__price"><?php echo wp_kses_post( $cart->get_product_subtotal( $product, $item['quantity'] ) ); ?></span>
							</div>
						</div>
						<button type="button" class="bf-cart__remove" data-bf-remove aria-label="<?php echo esc_attr( sprintf( /* translators: %s: product name. */ __( 'Remove %s', 'bangla-fashion' ), $product->get_name() ) ); ?>"><?php echo bangla_fashion_icon( 'close', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></button>
					</li>
				<?php endforeach; ?>
			</ul>

			<?php $pairs = bangla_fashion_cart_pairs(); ?>
			<?php if ( $pairs ) : ?>
				<div class="bf-cart__pairs">
					<h3 class="bf-cart__subtitle"><?php esc_html_e( 'Pair well with', 'bangla-fashion' ); ?></h3>
					<ul>
						<?php foreach ( $pairs as $pair ) : ?>
							<li>
								<a class="bf-cart__pair-img" href="<?php echo esc_url( $pair->get_permalink() ); ?>" tabindex="-1"><?php echo $pair->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core markup. ?></a>
								<a class="bf-cart__pair-name" href="<?php echo esc_url( $pair->get_permalink() ); ?>"><?php echo esc_html( $pair->get_name() ); ?></a>
								<span class="bf-cart__pair-price price"><?php echo wp_kses_post( $pair->get_price_html() ); ?></span>
								<a class="bf-button bf-button--small" href="<?php echo esc_url( $pair->get_permalink() ); ?>"><?php esc_html_e( 'View', 'bangla-fashion' ); ?></a>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>
		</div>

		<div class="bf-cart__foot">
			<div class="bf-cart__tabs" role="tablist">
				<button type="button" class="bf-cart__tab" data-bf-tab="note" aria-expanded="false"><?php esc_html_e( 'Order note', 'bangla-fashion' ); ?><?php echo bangla_fashion_icon( 'next', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></button>
				<button type="button" class="bf-cart__tab" data-bf-tab="delivery" aria-expanded="false"><?php esc_html_e( 'Delivery charge', 'bangla-fashion' ); ?><?php echo bangla_fashion_icon( 'next', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></button>
				<?php if ( wc_coupons_enabled() ) : ?>
					<button type="button" class="bf-cart__tab" data-bf-tab="coupon" aria-expanded="false"><?php esc_html_e( 'Coupon', 'bangla-fashion' ); ?><?php echo bangla_fashion_icon( 'next', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></button>
				<?php endif; ?>
			</div>

			<div class="bf-cart__pane" data-bf-pane="note" hidden>
				<label for="bf-cart-note"><?php esc_html_e( 'Add a note for your order', 'bangla-fashion' ); ?></label>
				<textarea id="bf-cart-note" rows="3"><?php echo esc_textarea( (string) WC()->session->get( 'bf_order_note', '' ) ); ?></textarea>
				<button type="button" class="bf-button" data-bf-note><?php esc_html_e( 'Save', 'bangla-fashion' ); ?></button>
			</div>
			<div class="bf-cart__pane" data-bf-pane="delivery" hidden>
				<?php $rates = bangla_fashion_delivery_rates(); ?>
				<?php if ( $rates ) : ?>
					<ul class="bf-cart__rates">
						<?php foreach ( $rates as $rate ) : ?>
							<li><span><?php echo esc_html( $rate[0] ); ?></span><strong><?php echo esc_html( $rate[1] ); ?></strong></li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<p><?php esc_html_e( 'Delivery charge is shown at checkout.', 'bangla-fashion' ); ?></p>
				<?php endif; ?>
			</div>
			<?php if ( wc_coupons_enabled() ) : ?>
				<div class="bf-cart__pane" data-bf-pane="coupon" hidden>
					<?php foreach ( $cart->get_applied_coupons() as $code ) : ?>
						<p class="bf-cart__coupon"><?php echo esc_html( strtoupper( $code ) ); ?> <button type="button" data-bf-coupon-remove="<?php echo esc_attr( $code ); ?>"><?php esc_html_e( 'Remove', 'bangla-fashion' ); ?></button></p>
					<?php endforeach; ?>
					<div class="bf-cart__coupon-form">
						<label class="screen-reader-text" for="bf-cart-coupon"><?php esc_html_e( 'Coupon code', 'bangla-fashion' ); ?></label>
						<input type="text" id="bf-cart-coupon" placeholder="<?php esc_attr_e( 'Coupon code', 'bangla-fashion' ); ?>" autocomplete="off">
						<button type="button" class="bf-button" data-bf-coupon><?php esc_html_e( 'Apply', 'bangla-fashion' ); ?></button>
					</div>
				</div>
			<?php endif; ?>

			<div class="bf-cart__total">
				<span><?php esc_html_e( 'Estimated total', 'bangla-fashion' ); ?></span>
				<strong><?php echo wp_kses_post( wc_price( (float) $cart->get_total( 'edit' ) ) ); ?></strong>
			</div>
			<p class="bf-cart__fine"><?php esc_html_e( 'Delivery charge is added at checkout.', 'bangla-fashion' ); ?></p>
			<div class="bf-cart__actions">
				<a class="bf-button bf-button--outline" href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'View cart', 'bangla-fashion' ); ?></a>
				<a class="bf-button" href="<?php echo esc_url( wc_get_checkout_url() ); ?>"><?php esc_html_e( 'Check out', 'bangla-fashion' ); ?></a>
			</div>
		</div>
	</div>
	<?php
}

/**
 * Drawer body as a cart fragment.
 *
 * @param array<string, string> $fragments Fragments.
 * @return array<string, string>
 */
function bangla_fashion_cart_drawer_fragment( $fragments ) {
	ob_start();
	bangla_fashion_cart_drawer_inner();
	$fragments['div.bf-cart-drawer__inner'] = ob_get_clean();
	return $fragments;
}

/**
 * AJAX: change quantity or remove, apply or remove a coupon, save the
 * order note. Answers with fresh cart fragments.
 */
function bangla_fashion_cart_ajax() {
	// No nonce: pages are fully cached, so a nonce in the page would go
	// stale. These actions only change the visitor's own cart (like
	// WooCommerce's own add-to-cart AJAX), and requests from other sites
	// are refused by the Origin check.
	$origin = isset( $_SERVER['HTTP_ORIGIN'] ) ? wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['HTTP_ORIGIN'] ) ), PHP_URL_HOST ) : '';
	if ( $origin && wp_parse_url( home_url(), PHP_URL_HOST ) !== $origin ) {
		wp_send_json_error( null, 403 );
	}
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- see above.
	$action = isset( $_POST['action'] ) ? sanitize_key( wp_unslash( $_POST['action'] ) ) : '';
	$cart   = WC()->cart;

	if ( 'bf_cart_qty' === $action ) {
		$key = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : '';
		$qty = isset( $_POST['qty'] ) ? max( 0, (int) $_POST['qty'] ) : 0;
		if ( $key && $cart->get_cart_item( $key ) ) {
			if ( 0 === $qty ) {
				$cart->remove_cart_item( $key );
			} else {
				$cart->set_quantity( $key, $qty, true );
			}
		}
	} elseif ( 'bf_cart_coupon' === $action ) {
		$code = isset( $_POST['code'] ) ? wc_format_coupon_code( sanitize_text_field( wp_unslash( $_POST['code'] ) ) ) : '';
		if ( ! empty( $_POST['remove'] ) ) {
			$cart->remove_coupon( $code );
		} elseif ( '' !== $code ) {
			$cart->apply_coupon( $code );
		}
		$cart->calculate_totals();
	} elseif ( 'bf_cart_note' === $action ) {
		$note = isset( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) : '';
		WC()->session->set( 'bf_order_note', $note );
	}

	// phpcs:enable

	// Success notices are not shown in the drawer.
	bangla_fashion_clear_notices( array( 'success', 'notice' ) );
	WC_AJAX::get_refreshed_fragments();
}

/**
 * Drop queued notices of the given types.
 *
 * @param string[] $types Notice types.
 */
function bangla_fashion_clear_notices( $types ) {
	if ( ! WC()->session ) {
		return;
	}
	$all = (array) WC()->session->get( 'wc_notices', array() );
	foreach ( $types as $type ) {
		unset( $all[ $type ] );
	}
	WC()->session->set( 'wc_notices', $all );
}

add_filter( 'woocommerce_checkout_get_value', 'bangla_fashion_checkout_note', 10, 2 );

/**
 * Prefill the checkout order note with the note saved in the drawer.
 *
 * @param mixed  $value Field value.
 * @param string $input Field name.
 * @return mixed
 */
function bangla_fashion_checkout_note( $value, $input ) {
	if ( 'order_comments' === $input && empty( $value ) && WC()->session ) {
		$note = (string) WC()->session->get( 'bf_order_note', '' );
		if ( '' !== $note ) {
			return $note;
		}
	}
	return $value;
}
