<?php
/**
 * Storefront homepage. Loaded for the front page when the storefront
 * homepage is switched on (Appearance → Customize → Bangla Fashion →
 * Homepage); the sections come from inc/storefront/home.php.
 *
 * @package BanglaFashion
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="site-main bf-home">
	<?php bangla_fashion_home_sections(); ?>
</main>
<?php
get_footer();
