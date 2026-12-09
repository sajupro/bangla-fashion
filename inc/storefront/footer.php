<?php
/**
 * Storefront footer: a benefits strip, then columns for the shop, help
 * pages and contact details, then the copyright line from GeneratePress.
 *
 * @package BanglaFashion
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp', 'bangla_fashion_replace_footer', 20 );

/**
 * Replace the GeneratePress footer widgets with the storefront columns.
 * The copyright bar (generate_construct_footer) stays.
 */
function bangla_fashion_replace_footer() {
	if ( ! bangla_fashion_storefront( 'footer' ) ) {
		return;
	}
	remove_action( 'generate_footer', 'generate_construct_footer_widgets', 5 );
	add_action( 'generate_footer', 'bangla_fashion_footer', 5 );
}

/**
 * The three benefit items (shared with the homepage).
 *
 * @return array<int, array{icon: string, title: string, text: string}>
 */
function bangla_fashion_values() {
	$icons = array(
		1 => 'cash',
		2 => 'truck',
		3 => 'chat',
	);
	$items = array();
	foreach ( $icons as $n => $icon ) {
		$title = trim( (string) bangla_fashion_option( "bf_value{$n}_title" ) );
		if ( '' === $title ) {
			continue;
		}
		$items[] = array(
			'icon'  => $icon,
			'title' => $title,
			'text'  => trim( (string) bangla_fashion_option( "bf_value{$n}_text" ) ),
		);
	}
	return $items;
}

/**
 * Social profile links.
 *
 * @return array<string, string> Icon name => URL.
 */
function bangla_fashion_social_links() {
	$links = array();
	foreach ( array( 'facebook', 'instagram', 'tiktok', 'youtube' ) as $network ) {
		$url = trim( (string) bangla_fashion_option( 'bf_social_' . $network ) );
		if ( '' !== $url ) {
			$links[ $network ] = $url;
		}
	}
	return $links;
}

/**
 * Links for a footer column when no menu is assigned to it.
 *
 * @param string $column shop or help.
 * @return array<int, array{0: string, 1: string}> Label and URL pairs.
 */
function bangla_fashion_footer_fallback_links( $column ) {
	$links = array();
	if ( 'shop' === $column ) {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return $links;
		}
		$links[] = array( __( 'All products', 'bangla-fashion' ), bangla_fashion_shop_url() );
		foreach ( bangla_fashion_nav_categories( 6 ) as $term ) {
			$links[] = array( $term->name, get_term_link( $term ) );
		}
		return $links;
	}

	$skip = array( (int) get_option( 'page_on_front' ), (int) get_option( 'page_for_posts' ) );
	if ( function_exists( 'wc_get_page_id' ) ) {
		foreach ( array( 'shop', 'cart', 'checkout' ) as $page ) {
			$skip[] = (int) wc_get_page_id( $page );
		}
	}
	$pages = get_pages(
		array(
			'sort_column' => 'menu_order,post_title',
			'exclude'     => array_filter( $skip ),
			'parent'      => 0,
			'number'      => 8,
		)
	);
	foreach ( $pages as $page ) {
		$links[] = array( get_the_title( $page ), get_permalink( $page ) );
	}
	return $links;
}

/**
 * One link column.
 *
 * @param string $location Menu location.
 * @param string $column   shop or help.
 * @param string $title    Column heading.
 */
function bangla_fashion_footer_column( $location, $column, $title ) {
	echo '<div class="bf-footer__col">';
	echo '<h2 class="bf-footer__title">' . esc_html( $title ) . '</h2>';
	if ( has_nav_menu( $location ) ) {
		wp_nav_menu(
			array(
				'theme_location' => $location,
				'container'      => false,
				'menu_class'     => 'bf-footer__links',
				'depth'          => 1,
				'fallback_cb'    => false,
			)
		);
	} else {
		echo '<ul class="bf-footer__links">';
		foreach ( bangla_fashion_footer_fallback_links( $column ) as $link ) {
			printf( '<li><a href="%1$s">%2$s</a></li>', esc_url( $link[1] ), esc_html( $link[0] ) );
		}
		echo '</ul>';
	}
	echo '</div>';
}

/**
 * Print the storefront footer.
 */
function bangla_fashion_footer() {
	$about    = trim( (string) bangla_fashion_option( 'bf_footer_about' ) );
	$email    = trim( (string) bangla_fashion_option( 'bf_footer_email' ) );
	$address  = trim( (string) bangla_fashion_option( 'bf_footer_address' ) );
	$phone    = trim( (string) bangla_fashion_option( 'bf_topbar_phone' ) );
	$whatsapp = bangla_fashion_whatsapp_link();
	if ( '' === $phone ) {
		$phone = trim( (string) bangla_fashion_option( 'bf_whatsapp_number' ) );
	}
	$digits = bangla_fashion_option( 'bf_bangla_digits' );
	$values = bangla_fashion_storefront_home_active() ? array() : bangla_fashion_values();
	?>
	<div class="bf-footer">
		<?php if ( $values ) : ?>
			<div class="bf-benefits bf-benefits--footer">
				<ul class="bf-wrap bf-benefits__list">
					<?php foreach ( $values as $item ) : ?>
						<li class="bf-benefit">
							<?php echo bangla_fashion_icon( $item['icon'], 28 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
							<div>
								<strong><?php echo esc_html( $item['title'] ); ?></strong>
								<?php if ( '' !== $item['text'] ) : ?>
									<span><?php echo esc_html( $item['text'] ); ?></span>
								<?php endif; ?>
							</div>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>

		<div class="bf-wrap bf-footer__grid">
			<div class="bf-footer__col bf-footer__brand">
				<div class="bf-logo bf-logo--footer"><?php bangla_fashion_logo( 'footer' ); ?></div>
				<?php if ( '' !== $about ) : ?>
					<p><?php echo esc_html( $about ); ?></p>
				<?php endif; ?>
				<?php $social = bangla_fashion_social_links(); ?>
				<?php if ( $social ) : ?>
					<ul class="bf-social">
						<?php foreach ( $social as $network => $url ) : ?>
							<li><a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php echo bangla_fashion_icon( $network, 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span class="screen-reader-text"><?php echo esc_html( ucfirst( $network ) ); ?></span></a></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>

			<?php
			bangla_fashion_footer_column( 'bf_footer_1', 'shop', __( 'Shop', 'bangla-fashion' ) );
			bangla_fashion_footer_column( 'bf_footer_2', 'help', __( 'Help', 'bangla-fashion' ) );
			?>

			<div class="bf-footer__col bf-footer__contact">
				<h2 class="bf-footer__title"><?php esc_html_e( 'Contact us', 'bangla-fashion' ); ?></h2>
				<ul class="bf-footer__links">
					<?php if ( '' !== $phone ) : ?>
						<li><a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^\d+]/', '', bangla_fashion_to_western_digits( $phone ) ) ); ?>"><?php echo bangla_fashion_icon( 'phone', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span><?php echo esc_html( $digits ? bangla_fashion_to_bangla_digits( $phone ) : $phone ); ?></span></a></li>
					<?php endif; ?>
					<?php if ( '' !== $whatsapp ) : ?>
						<li><a href="<?php echo esc_url( $whatsapp ); ?>" target="_blank" rel="noopener"><?php echo bangla_fashion_icon( 'chat', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span><?php esc_html_e( 'Chat on WhatsApp', 'bangla-fashion' ); ?></span></a></li>
					<?php endif; ?>
					<?php if ( '' !== $email && is_email( $email ) ) : ?>
						<li><a href="<?php echo esc_url( 'mailto:' . antispambot( $email ) ); ?>"><?php echo bangla_fashion_icon( 'mail', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span><?php echo esc_html( antispambot( $email ) ); ?></span></a></li>
					<?php endif; ?>
					<?php if ( '' !== $address ) : ?>
						<li class="bf-footer__address"><?php echo bangla_fashion_icon( 'pin', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span><?php echo nl2br( esc_html( $address ) ); ?></span></li>
					<?php endif; ?>
				</ul>
			</div>
		</div>
	</div>
	<?php
}

/**
 * Whether the storefront homepage is showing (it has its own benefits
 * strip, so the footer leaves its copy out).
 *
 * @return bool
 */
function bangla_fashion_storefront_home_active() {
	return function_exists( 'bangla_fashion_is_storefront_home' ) && bangla_fashion_is_storefront_home();
}
