<?php
/**
 * Storefront homepage sections: hero slider, promo code countdown,
 * category tiles, tabbed product grid, benefits, "shop the look",
 * customer reviews and a WhatsApp help band. Each section hides itself
 * when it has nothing to show.
 *
 * @package BanglaFashion
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'template_include', 'bangla_fashion_home_template', 20 );

/**
 * Use templates/home.php for the front page.
 *
 * @param string $template Template path.
 * @return string
 */
function bangla_fashion_home_template( $template ) {
	if ( bangla_fashion_is_storefront_home() ) {
		return BANGLA_FASHION_DIR . '/templates/home.php';
	}
	return $template;
}

/**
 * Print every section in order.
 */
function bangla_fashion_home_sections() {
	$sections = apply_filters(
		'bangla_fashion_home_sections',
		array(
			'bangla_fashion_home_hero',
			'bangla_fashion_home_promo',
			'bangla_fashion_home_categories',
			'bangla_fashion_home_products',
			'bangla_fashion_home_benefits',
			'bangla_fashion_home_look',
			'bangla_fashion_home_reviews',
			'bangla_fashion_home_help',
		)
	);
	foreach ( $sections as $section ) {
		if ( is_callable( $section ) ) {
			call_user_func( $section );
		}
	}
}

/**
 * Products for a homepage section.
 *
 * @param string $kind new, sale, featured or best.
 * @param int    $limit Number of products.
 * @return WC_Product[]
 */
function bangla_fashion_home_query( $kind, $limit = 8 ) {
	$args = array(
		'status'     => 'publish',
		'limit'      => $limit,
		'visibility' => 'catalog',
		'orderby'    => 'date',
		'order'      => 'DESC',
	);
	switch ( $kind ) {
		case 'sale':
			$ids = wc_get_product_ids_on_sale();
			if ( ! $ids ) {
				return array();
			}
			$args['include'] = $ids;
			break;
		case 'featured':
			$ids = wc_get_featured_product_ids();
			if ( ! $ids ) {
				return array();
			}
			$args['include'] = $ids;
			break;
		case 'best':
			$args['orderby']  = 'meta_value_num';
			$args['meta_key'] = 'total_sales'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- WooCommerce's own sort.
			$products         = wc_get_products( $args );
			return array_values(
				array_filter(
					$products,
					function ( $product ) {
						return $product->get_total_sales() > 0;
					}
				)
			);
	}
	return wc_get_products( $args );
}

/**
 * A grid of product cards, rendered with WooCommerce's own card template.
 *
 * @param WC_Product[] $products Products.
 * @param string       $class    Extra list class.
 */
function bangla_fashion_product_grid( $products, $class = '' ) {
	global $post, $product;
	$saved_post    = $post;
	$saved_product = $product;

	wc_set_loop_prop( 'name', 'bangla_fashion_home' );
	wc_set_loop_prop( 'columns', 4 );
	echo '<div class="woocommerce"><ul class="products columns-4 bf-grid ' . esc_attr( $class ) . '">';
	foreach ( $products as $item ) {
		$post = get_post( $item->get_id() ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- restored below.
		setup_postdata( $post );
		$product = $item; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- restored below.
		wc_get_template_part( 'content', 'product' );
	}
	echo '</ul></div>';
	wc_reset_loop();

	$post    = $saved_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	$product = $saved_product; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	wp_reset_postdata();
}

/**
 * Section heading with an optional "view all" link.
 *
 * @param string $title Heading.
 * @param string $link  URL, or ''.
 * @param string $id    Heading id.
 */
function bangla_fashion_section_head( $title, $link = '', $id = '' ) {
	echo '<div class="bf-section-head">';
	printf( '<h2 class="bf-section-title"%1$s>%2$s</h2>', $id ? ' id="' . esc_attr( $id ) . '"' : '', esc_html( $title ) );
	if ( $link ) {
		printf(
			'<a class="bf-link-arrow" href="%1$s">%2$s%3$s</a>',
			esc_url( $link ),
			esc_html__( 'View all', 'bangla-fashion' ),
			bangla_fashion_icon( 'arrow', 18 ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
		);
	}
	echo '</div>';
}

/**
 * Hero slides from the Customizer.
 *
 * @return array<int, array{image: int, heading: string, text: string, button: string, link: string}>
 */
function bangla_fashion_hero_slides() {
	$slides = array();
	for ( $n = 1; $n <= 3; $n++ ) {
		$slide = array(
			'image'   => absint( bangla_fashion_option( "bf_hero{$n}_image" ) ),
			'heading' => trim( (string) bangla_fashion_option( "bf_hero{$n}_heading" ) ),
			'text'    => trim( (string) bangla_fashion_option( "bf_hero{$n}_text" ) ),
			'button'  => trim( (string) bangla_fashion_option( "bf_hero{$n}_button" ) ),
			'link'    => trim( (string) bangla_fashion_option( "bf_hero{$n}_link" ) ),
		);
		if ( ! $slide['image'] && '' === $slide['heading'] ) {
			continue;
		}
		if ( '' === $slide['link'] ) {
			$slide['link'] = bangla_fashion_shop_url();
		}
		$slides[] = $slide;
	}
	return $slides;
}

/**
 * Hero: one or more slides, each a headline beside a large photo. Without
 * a photo, the slide shows a collage of the shop's own product photos.
 */
function bangla_fashion_home_hero() {
	$slides = bangla_fashion_hero_slides();
	if ( ! $slides ) {
		return;
	}
	$collage = array();
	foreach ( $slides as $slide ) {
		if ( ! $slide['image'] ) {
			$featured = bangla_fashion_home_query( 'featured', 3 );
			$collage  = count( $featured ) >= 3 ? $featured : bangla_fashion_home_query( 'new', 3 );
			break;
		}
	}
	$count = count( $slides );
	?>
	<section class="bf-hero" aria-roledescription="<?php esc_attr_e( 'carousel', 'bangla-fashion' ); ?>" aria-label="<?php esc_attr_e( 'Highlights', 'bangla-fashion' ); ?>" data-bf-slider>
		<div class="bf-hero__track" data-bf-track>
			<?php foreach ( $slides as $i => $slide ) : ?>
				<div class="bf-hero__slide<?php echo $slide['image'] ? '' : ' bf-hero__slide--collage'; ?>" role="group" aria-roledescription="<?php esc_attr_e( 'slide', 'bangla-fashion' ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: 1: slide number, 2: number of slides. */ __( '%1$d of %2$d', 'bangla-fashion' ), $i + 1, $count ) ); ?>">
					<div class="bf-hero__text">
						<?php if ( '' !== $slide['heading'] ) : ?>
							<?php if ( 0 === $i ) : ?>
								<h1 class="bf-hero__title"><?php echo esc_html( $slide['heading'] ); ?></h1>
							<?php else : ?>
								<h2 class="bf-hero__title"><?php echo esc_html( $slide['heading'] ); ?></h2>
							<?php endif; ?>
						<?php endif; ?>
						<?php if ( '' !== $slide['text'] ) : ?>
							<p class="bf-hero__lead"><?php echo esc_html( $slide['text'] ); ?></p>
						<?php endif; ?>
						<?php if ( '' !== $slide['button'] ) : ?>
							<a class="bf-button" href="<?php echo esc_url( $slide['link'] ); ?>"><?php echo esc_html( $slide['button'] ); ?></a>
						<?php endif; ?>
					</div>
					<div class="bf-hero__media">
						<?php
						if ( $slide['image'] ) {
							echo wp_get_attachment_image( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core markup.
								$slide['image'],
								'full',
								false,
								array(
									'class'         => 'bf-hero__img',
									'loading'       => 0 === $i ? 'eager' : 'lazy',
									'fetchpriority' => 0 === $i ? 'high' : 'auto',
									'sizes'         => '(max-width: 768px) 100vw, 60vw',
								)
							);
						} else {
							foreach ( $collage as $k => $item ) {
								printf(
									'<a class="bf-collage__item bf-collage__item--%1$d" href="%2$s" tabindex="-1">%3$s</a>',
									(int) $k + 1,
									esc_url( $item->get_permalink() ),
									$item->get_image( 'woocommerce_single', array( 'loading' => 0 === $i && 0 === $k ? 'eager' : 'lazy' ) ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core markup.
								);
							}
						}
						?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<?php if ( $count > 1 ) : ?>
			<div class="bf-hero__controls">
				<button type="button" class="bf-round-button" data-bf-prev><?php echo bangla_fashion_icon( 'prev', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span class="screen-reader-text"><?php esc_html_e( 'Previous slide', 'bangla-fashion' ); ?></span></button>
				<div class="bf-hero__dots">
					<?php for ( $i = 0; $i < $count; $i++ ) : ?>
						<button type="button" class="bf-dot" data-bf-dot="<?php echo (int) $i; ?>" aria-current="<?php echo 0 === $i ? 'true' : 'false'; ?>"><span class="screen-reader-text"><?php echo esc_html( sprintf( /* translators: %d: slide number. */ __( 'Slide %d', 'bangla-fashion' ), $i + 1 ) ); ?></span></button>
					<?php endfor; ?>
				</div>
				<button type="button" class="bf-round-button" data-bf-next><?php echo bangla_fashion_icon( 'next', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span class="screen-reader-text"><?php esc_html_e( 'Next slide', 'bangla-fashion' ); ?></span></button>
			</div>
		<?php endif; ?>
	</section>
	<?php
}

/**
 * Promo code band with a countdown. Shows only while a code is set and
 * the end time has not passed.
 */
function bangla_fashion_home_promo() {
	$code = trim( (string) bangla_fashion_option( 'bf_promo_code' ) );
	if ( '' === $code ) {
		return;
	}
	$end = trim( (string) bangla_fashion_option( 'bf_promo_end' ) );
	$ts  = 0;
	if ( '' !== $end ) {
		try {
			$ts = ( new DateTimeImmutable( $end, wp_timezone() ) )->getTimestamp();
		} catch ( Exception $e ) {
			$ts = 0;
		}
		if ( $ts && $ts <= time() ) {
			return;
		}
	}
	$heading = trim( (string) bangla_fashion_option( 'bf_promo_heading' ) );
	$text    = trim( (string) bangla_fashion_option( 'bf_promo_text' ) );
	$units   = array(
		'd' => __( 'Days', 'bangla-fashion' ),
		'h' => __( 'Hours', 'bangla-fashion' ),
		'm' => __( 'Minutes', 'bangla-fashion' ),
		's' => __( 'Seconds', 'bangla-fashion' ),
	);
	?>
	<section class="bf-promo">
		<div class="bf-wrap bf-promo__inner">
			<div class="bf-promo__text">
				<?php if ( '' !== $heading ) : ?>
					<h2 class="bf-promo__title"><?php echo esc_html( $heading ); ?></h2>
				<?php endif; ?>
				<?php if ( '' !== $text ) : ?>
					<p><?php echo esc_html( $text ); ?></p>
				<?php endif; ?>
			</div>
			<?php if ( $ts ) : ?>
				<div class="bf-countdown" data-bf-countdown="<?php echo (int) $ts; ?>" data-bf-bangla="<?php echo bangla_fashion_option( 'bf_bangla_digits' ) ? '1' : '0'; ?>">
					<?php foreach ( $units as $unit => $label ) : ?>
						<div class="bf-countdown__unit"><span class="bf-countdown__num" data-bf-unit="<?php echo esc_attr( $unit ); ?>">00</span><span class="bf-countdown__label"><?php echo esc_html( $label ); ?></span></div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<button type="button" class="bf-code" data-bf-copy="<?php echo esc_attr( $code ); ?>">
				<span class="bf-code__label"><?php esc_html_e( 'Use code', 'bangla-fashion' ); ?></span>
				<strong class="bf-code__value"><?php echo esc_html( $code ); ?></strong>
				<?php echo bangla_fashion_icon( 'copy', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
				<span class="bf-code__status" aria-live="polite"></span>
			</button>
		</div>
	</section>
	<?php
}

/**
 * Category tiles: the first category gets a tall tile, the rest fill in
 * beside it.
 */
function bangla_fashion_home_categories() {
	$terms = bangla_fashion_nav_categories( 5 );
	if ( count( $terms ) < 2 ) {
		return;
	}
	$heading = trim( (string) bangla_fashion_option( 'bf_cats_heading' ) );
	?>
	<section class="bf-section bf-cats" aria-labelledby="bf-cats-title">
		<div class="bf-wrap">
			<?php bangla_fashion_section_head( $heading, '', 'bf-cats-title' ); ?>
			<ul class="bf-cats__grid bf-cats__grid--<?php echo (int) count( $terms ); ?>">
				<?php foreach ( $terms as $term ) : ?>
					<?php
					$image = bangla_fashion_category_image_id( $term );
					$count = (int) $term->count;
					/* translators: %s: number of products. */
					$count_text = sprintf( _n( '%s product', '%s products', $count, 'bangla-fashion' ), number_format_i18n( $count ) );
					if ( bangla_fashion_option( 'bf_bangla_digits' ) ) {
						$count_text = bangla_fashion_to_bangla_digits( $count_text );
					}
					?>
					<li class="bf-cat-tile">
						<a href="<?php echo esc_url( get_term_link( $term ) ); ?>">
							<?php
							if ( $image ) {
								echo wp_get_attachment_image( $image, 'woocommerce_single', false, array( 'class' => 'bf-cat-tile__img', 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core markup.
							}
							?>
							<span class="bf-cat-tile__body">
								<span class="bf-cat-tile__name"><?php echo esc_html( $term->name ); ?></span>
								<span class="bf-cat-tile__count"><?php echo esc_html( $count_text ); ?></span>
							</span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>
	<?php
}

/**
 * Tabbed product grid: new arrivals, best sellers, on sale and featured.
 * Tabs without products are left out.
 */
function bangla_fashion_home_products() {
	$tabs = array(
		'new'      => __( 'New arrivals', 'bangla-fashion' ),
		'best'     => __( 'Best sellers', 'bangla-fashion' ),
		'sale'     => __( 'On sale', 'bangla-fashion' ),
		'featured' => __( 'Our picks', 'bangla-fashion' ),
	);
	$panels = array();
	foreach ( $tabs as $kind => $label ) {
		$products = bangla_fashion_home_query( $kind, 8 );
		if ( $products ) {
			$panels[ $kind ] = array( $label, $products );
		}
	}
	if ( ! $panels ) {
		return;
	}
	$heading = trim( (string) bangla_fashion_option( 'bf_tabs_heading' ) );
	$first   = true;
	?>
	<section class="bf-section bf-tabs" aria-labelledby="bf-tabs-title">
		<div class="bf-wrap">
			<div class="bf-section-head bf-section-head--tabs">
				<h2 class="bf-section-title" id="bf-tabs-title"><?php echo esc_html( $heading ); ?></h2>
				<?php if ( count( $panels ) > 1 ) : ?>
					<div class="bf-tabs__list" role="tablist" data-bf-tabs>
						<?php foreach ( $panels as $kind => $panel ) : ?>
							<button type="button" role="tab" id="bf-tab-<?php echo esc_attr( $kind ); ?>" aria-controls="bf-panel-<?php echo esc_attr( $kind ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>" tabindex="<?php echo $first ? '0' : '-1'; ?>"><?php echo esc_html( $panel[0] ); ?></button>
							<?php $first = false; ?>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
			<?php $first = true; ?>
			<?php foreach ( $panels as $kind => $panel ) : ?>
				<div class="bf-tabs__panel" id="bf-panel-<?php echo esc_attr( $kind ); ?>" role="tabpanel" aria-labelledby="bf-tab-<?php echo esc_attr( $kind ); ?>" <?php echo $first ? '' : 'hidden'; ?>>
					<?php bangla_fashion_product_grid( $panel[1] ); ?>
				</div>
				<?php $first = false; ?>
			<?php endforeach; ?>
			<p class="bf-center"><a class="bf-button bf-button--outline" href="<?php echo esc_url( bangla_fashion_shop_url() ); ?>"><?php esc_html_e( 'View all products', 'bangla-fashion' ); ?></a></p>
		</div>
	</section>
	<?php
}

/**
 * Benefits strip.
 */
function bangla_fashion_home_benefits() {
	$values = bangla_fashion_values();
	if ( ! $values ) {
		return;
	}
	?>
	<section class="bf-benefits" aria-label="<?php esc_attr_e( 'Why shop with us', 'bangla-fashion' ); ?>">
		<ul class="bf-wrap bf-benefits__list">
			<?php foreach ( $values as $item ) : ?>
				<li class="bf-benefit">
					<?php echo bangla_fashion_icon( $item['icon'], 30 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
					<div>
						<strong><?php echo esc_html( $item['title'] ); ?></strong>
						<?php if ( '' !== $item['text'] ) : ?>
							<span><?php echo esc_html( $item['text'] ); ?></span>
						<?php endif; ?>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>
	<?php
}

/**
 * "Shop the look": a large photo beside a short list of products.
 */
function bangla_fashion_home_look() {
	$products = bangla_fashion_home_query( 'featured', 4 );
	if ( count( $products ) < 2 ) {
		$products = bangla_fashion_home_query( 'new', 4 );
	}
	if ( count( $products ) < 2 ) {
		return;
	}
	$image   = absint( bangla_fashion_option( 'bf_look_image' ) );
	$lead    = $image ? 0 : (int) $products[0]->get_image_id();
	$heading = trim( (string) bangla_fashion_option( 'bf_look_heading' ) );
	$text    = trim( (string) bangla_fashion_option( 'bf_look_text' ) );
	?>
	<section class="bf-section bf-look" aria-labelledby="bf-look-title">
		<div class="bf-wrap bf-look__inner">
			<div class="bf-look__media">
				<?php
				$shown = $image ? $image : $lead;
				if ( $shown ) {
					echo wp_get_attachment_image( $shown, $image ? 'large' : 'woocommerce_single', false, array( 'class' => 'bf-look__img', 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core markup.
				}
				?>
			</div>
			<div class="bf-look__body">
				<h2 class="bf-section-title" id="bf-look-title"><?php echo esc_html( $heading ); ?></h2>
				<?php if ( '' !== $text ) : ?>
					<p class="bf-look__text"><?php echo esc_html( $text ); ?></p>
				<?php endif; ?>
				<ol class="bf-look__list">
					<?php foreach ( $products as $item ) : ?>
						<li class="bf-look__item">
							<a class="bf-look__thumb" href="<?php echo esc_url( $item->get_permalink() ); ?>" tabindex="-1"><?php echo $item->get_image( 'woocommerce_gallery_thumbnail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core markup. ?></a>
							<div class="bf-look__info">
								<a class="bf-look__name" href="<?php echo esc_url( $item->get_permalink() ); ?>"><?php echo esc_html( $item->get_name() ); ?></a>
								<span class="price"><?php echo wp_kses_post( $item->get_price_html() ); ?></span>
							</div>
							<a class="bf-round-button" href="<?php echo esc_url( $item->get_permalink() ); ?>"><?php echo bangla_fashion_icon( 'arrow', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span class="screen-reader-text"><?php echo esc_html( sprintf( /* translators: %s: product name. */ __( 'View %s', 'bangla-fashion' ), $item->get_name() ) ); ?></span></a>
						</li>
					<?php endforeach; ?>
				</ol>
				<a class="bf-button" href="<?php echo esc_url( bangla_fashion_shop_url() ); ?>"><?php esc_html_e( 'Shop all', 'bangla-fashion' ); ?></a>
			</div>
		</div>
	</section>
	<?php
}

/**
 * Customer reviews: the newest approved product reviews with four or five
 * stars. Hidden until the shop has some.
 */
function bangla_fashion_home_reviews() {
	$comments = get_comments(
		array(
			'post_type'  => 'product',
			'status'     => 'approve',
			'type'       => 'review',
			'number'     => 6,
			'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- six rows, cached.
				array(
					'key'     => 'rating',
					'value'   => 4,
					'compare' => '>=',
					'type'    => 'NUMERIC',
				),
			),
		)
	);
	$comments = array_values(
		array_filter(
			$comments,
			function ( $comment ) {
				return '' !== trim( wp_strip_all_tags( $comment->comment_content ) );
			}
		)
	);
	if ( count( $comments ) < 2 ) {
		return;
	}
	$heading = trim( (string) bangla_fashion_option( 'bf_reviews_heading' ) );
	?>
	<section class="bf-section bf-reviews" aria-labelledby="bf-reviews-title">
		<div class="bf-wrap">
			<?php bangla_fashion_section_head( $heading, '', 'bf-reviews-title' ); ?>
			<ul class="bf-reviews__list">
				<?php foreach ( $comments as $comment ) : ?>
					<?php
					$rating   = (int) get_comment_meta( $comment->comment_ID, 'rating', true );
					$verified = wc_review_is_from_verified_owner( $comment->comment_ID );
					?>
					<li class="bf-review">
						<span class="bf-review__stars" role="img" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: rating out of 5. */ __( 'Rated %d out of 5', 'bangla-fashion' ), $rating ) ); ?>"><?php echo str_repeat( bangla_fashion_icon( 'star', 16 ), max( 0, min( 5, $rating ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></span>
						<blockquote><?php echo esc_html( wp_trim_words( wp_strip_all_tags( $comment->comment_content ), 40 ) ); ?></blockquote>
						<p class="bf-review__by">
							<strong><?php echo esc_html( $comment->comment_author ); ?></strong>
							<?php if ( $verified ) : ?>
								<span class="bf-review__verified"><?php esc_html_e( 'Verified buyer', 'bangla-fashion' ); ?></span>
							<?php endif; ?>
						</p>
						<a class="bf-review__product" href="<?php echo esc_url( get_permalink( $comment->comment_post_ID ) ); ?>"><?php echo esc_html( get_the_title( $comment->comment_post_ID ) ); ?></a>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>
	<?php
}

/**
 * WhatsApp help band. Hidden without a WhatsApp number.
 */
function bangla_fashion_home_help() {
	$url = bangla_fashion_whatsapp_link();
	if ( '' === $url ) {
		return;
	}
	$heading = trim( (string) bangla_fashion_option( 'bf_help_heading' ) );
	$text    = trim( (string) bangla_fashion_option( 'bf_help_text' ) );
	?>
	<section class="bf-help">
		<div class="bf-wrap bf-help__inner">
			<div>
				<h2 class="bf-help__title"><?php echo esc_html( $heading ); ?></h2>
				<?php if ( '' !== $text ) : ?>
					<p><?php echo esc_html( $text ); ?></p>
				<?php endif; ?>
			</div>
			<a class="bf-button bf-button--light" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php echo bangla_fashion_icon( 'chat', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span><?php esc_html_e( 'Chat on WhatsApp', 'bangla-fashion' ); ?></span></a>
		</div>
	</section>
	<?php
}
