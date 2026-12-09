<?php
/**
 * One-click "Inside Dhaka / Outside Dhaka" delivery setup.
 *
 * Adds WooCommerce → Bangladesh delivery. It only creates zones when asked,
 * never changes or deletes existing zones, and the zones it creates are
 * ordinary WooCommerce zones that can be edited afterwards under
 * WooCommerce → Settings → Shipping.
 *
 * @package BanglaFashion
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', 'bangla_fashion_delivery_menu', 60 );

/**
 * Register the admin page.
 */
function bangla_fashion_delivery_menu() {
	add_submenu_page(
		'woocommerce',
		__( 'Bangladesh delivery', 'bangla-fashion' ),
		__( 'Bangladesh delivery', 'bangla-fashion' ),
		'manage_woocommerce',
		'bangla-fashion-delivery',
		'bangla_fashion_delivery_page'
	);
}

/**
 * Describe the zones that cover Bangladesh, in matching order.
 *
 * @return array{zones: array<int, array>, has_dhaka: bool, has_country: bool}
 */
function bangla_fashion_bd_zone_summary() {
	$summary = array(
		'zones'       => array(),
		'has_dhaka'   => false,
		'has_country' => false,
	);
	if ( ! class_exists( 'WC_Shipping_Zones' ) ) {
		return $summary;
	}
	$districts = WC()->countries->get_states( 'BD' );
	$districts = is_array( $districts ) ? $districts : array();
	foreach ( WC_Shipping_Zones::get_zones() as $zone ) {
		$covers = array();
		foreach ( $zone['zone_locations'] as $location ) {
			if ( 'country' === $location->type && 'BD' === $location->code ) {
				$covers[]               = __( 'All of Bangladesh', 'bangla-fashion' );
				$summary['has_country'] = true;
			} elseif ( 'state' === $location->type && 0 === strpos( $location->code, 'BD:' ) ) {
				$district = substr( $location->code, 3 );
				$covers[] = isset( $districts[ $district ] ) ? $districts[ $district ] : $location->code;
				if ( 'BD:BD-13' === $location->code ) {
					$summary['has_dhaka'] = true;
				}
			}
		}
		if ( ! $covers ) {
			continue;
		}
		$methods = array();
		foreach ( $zone['shipping_methods'] as $method ) {
			$cost      = method_exists( $method, 'get_option' ) ? $method->get_option( 'cost' ) : '';
			$methods[] = $method->get_title() . ( '' !== (string) $cost ? ' — ৳' . $cost : '' ) . ( 'yes' === $method->enabled ? '' : ' (' . __( 'off', 'bangla-fashion' ) . ')' );
		}
		$summary['zones'][] = array(
			'name'    => $zone['zone_name'],
			'order'   => (int) $zone['zone_order'],
			'covers'  => $covers,
			'methods' => $methods,
		);
	}
	return $summary;
}

/**
 * Render the admin page.
 */
function bangla_fashion_delivery_page() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	$summary = bangla_fashion_bd_zone_summary();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
	$done = isset( $_GET['bf_done'] ) ? sanitize_key( wp_unslash( $_GET['bf_done'] ) ) : '';
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Bangladesh delivery', 'bangla-fashion' ); ?></h1>
		<p><?php esc_html_e( 'Most Bangladeshi shops charge one delivery fee inside Dhaka and a higher one for the rest of the country. This page sets that up as two WooCommerce shipping zones.', 'bangla-fashion' ); ?></p>

		<?php if ( 'created' === $done ) : ?>
			<div class="notice notice-success"><p><?php esc_html_e( 'Delivery zones created. You can change them any time under WooCommerce → Settings → Shipping.', 'bangla-fashion' ); ?></p></div>
		<?php elseif ( 'nothing' === $done ) : ?>
			<div class="notice notice-info"><p><?php esc_html_e( 'Nothing to create: the zones already exist.', 'bangla-fashion' ); ?></p></div>
		<?php endif; ?>

		<h2><?php esc_html_e( 'Current zones for Bangladesh', 'bangla-fashion' ); ?></h2>
		<?php if ( ! $summary['zones'] ) : ?>
			<p><?php esc_html_e( 'No shipping zone covers Bangladesh yet.', 'bangla-fashion' ); ?></p>
		<?php else : ?>
			<table class="widefat striped" style="max-width:760px">
				<thead><tr>
					<th><?php esc_html_e( 'Zone (checked top to bottom)', 'bangla-fashion' ); ?></th>
					<th><?php esc_html_e( 'Covers', 'bangla-fashion' ); ?></th>
					<th><?php esc_html_e( 'Delivery methods', 'bangla-fashion' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $summary['zones'] as $zone ) : ?>
					<tr>
						<td><?php echo esc_html( $zone['name'] ); ?></td>
						<td><?php echo esc_html( implode( ', ', $zone['covers'] ) ); ?></td>
						<td><?php echo esc_html( $zone['methods'] ? implode( ', ', $zone['methods'] ) : __( 'None', 'bangla-fashion' ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>

		<?php if ( $summary['has_dhaka'] && $summary['has_country'] ) : ?>
			<p><strong><?php esc_html_e( 'Inside and outside Dhaka are both covered. There is nothing to set up here.', 'bangla-fashion' ); ?></strong></p>
		<?php else : ?>
			<h2><?php esc_html_e( 'Set up delivery charges', 'bangla-fashion' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="bangla_fashion_create_zones">
				<?php wp_nonce_field( 'bangla_fashion_create_zones' ); ?>
				<table class="form-table" role="presentation">
					<?php if ( ! $summary['has_dhaka'] ) : ?>
					<tr>
						<th scope="row"><label for="bf_dhaka_cost"><?php esc_html_e( 'Inside Dhaka (৳)', 'bangla-fashion' ); ?></label></th>
						<td><input type="number" min="0" step="1" id="bf_dhaka_cost" name="bf_dhaka_cost" value="70" class="small-text">
						<p class="description"><?php esc_html_e( 'A new "Inside Dhaka" zone for Dhaka district. It is placed first so Dhaka addresses match it before any zone for the whole country; your other zones keep their order below it.', 'bangla-fashion' ); ?></p></td>
					</tr>
					<?php endif; ?>
					<?php if ( ! $summary['has_country'] ) : ?>
					<tr>
						<th scope="row"><label for="bf_outside_cost"><?php esc_html_e( 'Outside Dhaka (৳)', 'bangla-fashion' ); ?></label></th>
						<td><input type="number" min="0" step="1" id="bf_outside_cost" name="bf_outside_cost" value="130" class="small-text">
						<p class="description"><?php esc_html_e( 'A new "Outside Dhaka" zone covering the rest of Bangladesh.', 'bangla-fashion' ); ?></p></td>
					</tr>
					<?php else : ?>
					<tr>
						<th scope="row"><?php esc_html_e( 'Outside Dhaka', 'bangla-fashion' ); ?></th>
						<td><?php esc_html_e( 'Your existing zone for all of Bangladesh will apply outside Dhaka. It is not changed.', 'bangla-fashion' ); ?></td>
					</tr>
					<?php endif; ?>
				</table>
				<?php submit_button( __( 'Create delivery zones', 'bangla-fashion' ) ); ?>
			</form>
		<?php endif; ?>
	</div>
	<?php
}

add_action( 'admin_post_bangla_fashion_create_zones', 'bangla_fashion_create_zones' );

/**
 * Create the missing zones.
 */
function bangla_fashion_create_zones() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( esc_html__( 'You are not allowed to change shipping settings.', 'bangla-fashion' ) );
	}
	check_admin_referer( 'bangla_fashion_create_zones' );

	$created = bangla_fashion_add_missing_zones(
		isset( $_POST['bf_dhaka_cost'] ) ? absint( $_POST['bf_dhaka_cost'] ) : 70,
		isset( $_POST['bf_outside_cost'] ) ? absint( $_POST['bf_outside_cost'] ) : 130
	);

	wp_safe_redirect(
		add_query_arg(
			array(
				'page'    => 'bangla-fashion-delivery',
				'bf_done' => $created ? 'created' : 'nothing',
			),
			admin_url( 'admin.php' )
		)
	);
	exit;
}

/**
 * Create the Inside Dhaka and/or Outside Dhaka zones that are missing.
 * Existing zones are never changed, except that they move down one place
 * when Inside Dhaka is added at the top.
 *
 * @param int $dhaka_cost   Delivery charge inside Dhaka, in taka.
 * @param int $outside_cost Delivery charge outside Dhaka, in taka.
 * @return bool Whether any zone was created.
 */
function bangla_fashion_add_missing_zones( $dhaka_cost, $outside_cost ) {
	$summary = bangla_fashion_bd_zone_summary();
	$created = false;

	if ( ! $summary['has_dhaka'] ) {
		// Zone order is stored unsigned, so make room at the top: move every
		// existing zone down one place (their order relative to each other
		// is unchanged) and put Inside Dhaka at 0.
		foreach ( WC_Shipping_Zones::get_zones() as $existing ) {
			$zone = WC_Shipping_Zones::get_zone( $existing['id'] );
			if ( $zone ) {
				$zone->set_zone_order( (int) $existing['zone_order'] + 1 );
				$zone->save();
			}
		}
		bangla_fashion_create_zone( __( 'Inside Dhaka', 'bangla-fashion' ), 0, 'BD:BD-13', 'state', absint( $dhaka_cost ) );
		$created = true;
	}

	if ( ! $summary['has_country'] ) {
		$last = 0;
		foreach ( WC_Shipping_Zones::get_zones() as $existing ) {
			$last = max( $last, (int) $existing['zone_order'] + 1 );
		}
		bangla_fashion_create_zone( __( 'Outside Dhaka', 'bangla-fashion' ), $last, 'BD', 'country', absint( $outside_cost ) );
		$created = true;
	}

	return $created;
}

/**
 * Create one zone with a flat-rate method.
 *
 * @param string $name     Zone name.
 * @param int    $order    Zone order (lower is matched first).
 * @param string $code     Location code.
 * @param string $type     Location type: 'state' or 'country'.
 * @param int    $cost     Delivery charge in taka.
 */
function bangla_fashion_create_zone( $name, $order, $code, $type, $cost ) {
	$zone = new WC_Shipping_Zone();
	$zone->set_zone_name( $name );
	$zone->set_zone_order( $order );
	$zone->add_location( $code, $type );
	$zone->save();

	$instance_id = $zone->add_shipping_method( 'flat_rate' );
	if ( ! $instance_id ) {
		return;
	}
	$method = WC_Shipping_Zones::get_shipping_method( $instance_id );
	if ( ! $method ) {
		return;
	}
	$option_key = $method->get_instance_option_key();
	$settings   = get_option( $option_key, array() );
	$settings   = is_array( $settings ) ? $settings : array();

	$settings['title']      = __( 'Home delivery', 'bangla-fashion' );
	$settings['tax_status'] = 'none';
	$settings['cost']       = (string) $cost;
	update_option( $option_key, $settings );
}
