<?php
/**
 * Updates from GitHub releases.
 *
 * WordPress (6.1+) asks themes whose "Update URI" header points somewhere
 * other than wordpress.org to answer their own update check through the
 * update_themes_{hostname} filter. This answers it from the latest GitHub
 * release of BANGLA_FASHION_REPO, so new versions appear under
 * Dashboard → Updates and can auto-update like any other theme.
 *
 * The repository is public, so no token is needed. GitHub allows 60
 * unauthenticated API requests per hour per IP address; the answer is
 * cached for 12 hours (1 hour after an error) to stay far below that, even
 * on shared hosting. To use a token anyway, add this to wp-config.php:
 *
 *     define( 'BANGLA_FASHION_GITHUB_TOKEN', 'github_pat_…' );
 *
 * Only releases that have a "bangla-fashion.zip" asset are offered. The
 * release workflow in .github/workflows/release.yml builds that file, with
 * the theme inside a "bangla-fashion" folder so WordPress replaces the
 * installed theme instead of adding a second copy.
 *
 * @package BanglaFashion
 */

defined( 'ABSPATH' ) || exit;

const BANGLA_FASHION_UPDATE_TRANSIENT = 'bangla_fashion_github_release';
const BANGLA_FASHION_RELEASE_ASSET    = 'bangla-fashion.zip';

add_filter( 'update_themes_github.com', 'bangla_fashion_check_for_update', 10, 3 );

/**
 * Answer WordPress's update check for this theme.
 *
 * @param array|false $update           Update data, or false.
 * @param array       $theme_data       Theme headers.
 * @param string      $theme_stylesheet Theme folder name.
 * @return array|false
 */
function bangla_fashion_check_for_update( $update, $theme_data, $theme_stylesheet ) {
	$expected = 'https://github.com/' . BANGLA_FASHION_REPO;
	if ( untrailingslashit( (string) ( isset( $theme_data['UpdateURI'] ) ? $theme_data['UpdateURI'] : '' ) ) !== $expected ) {
		return $update;
	}

	$release = bangla_fashion_latest_release();
	if ( ! $release ) {
		return $update;
	}

	return array(
		'id'           => $expected,
		'theme'        => $theme_stylesheet,
		'version'      => $release['version'],
		'url'          => $release['url'],
		'package'      => $release['package'],
		'requires'     => isset( $theme_data['RequiresWP'] ) ? $theme_data['RequiresWP'] : '',
		'requires_php' => isset( $theme_data['RequiresPHP'] ) ? $theme_data['RequiresPHP'] : '',
	);
}

/**
 * The latest usable release, cached.
 *
 * @return array{version: string, url: string, package: string}|null
 */
function bangla_fashion_latest_release() {
	$cached = get_site_transient( BANGLA_FASHION_UPDATE_TRANSIENT );
	if ( is_array( $cached ) ) {
		return empty( $cached['version'] ) ? null : $cached;
	}

	$headers = array(
		'Accept'               => 'application/vnd.github+json',
		'X-GitHub-Api-Version' => '2022-11-28',
		'User-Agent'           => 'bangla-fashion-theme/' . BANGLA_FASHION_VERSION . '; ' . home_url( '/' ),
	);
	if ( defined( 'BANGLA_FASHION_GITHUB_TOKEN' ) && BANGLA_FASHION_GITHUB_TOKEN ) {
		$headers['Authorization'] = 'Bearer ' . BANGLA_FASHION_GITHUB_TOKEN;
	}

	$response = wp_remote_get(
		'https://api.github.com/repos/' . BANGLA_FASHION_REPO . '/releases/latest',
		array(
			'timeout' => 10,
			'headers' => $headers,
		)
	);

	$release = bangla_fashion_parse_release(
		is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response ),
		is_wp_error( $response ) ? '' : wp_remote_retrieve_body( $response )
	);

	// Cache failures too (as an empty array) so a GitHub outage or rate
	// limit does not trigger a request on every admin page load.
	set_site_transient( BANGLA_FASHION_UPDATE_TRANSIENT, $release ? $release : array(), $release ? 12 * HOUR_IN_SECONDS : HOUR_IN_SECONDS );

	return $release;
}

/**
 * Turn a GitHub "latest release" response into update data.
 *
 * @param int    $status HTTP status code.
 * @param string $body   Response body.
 * @return array{version: string, url: string, package: string}|null
 */
function bangla_fashion_parse_release( $status, $body ) {
	if ( 200 !== $status || '' === $body ) {
		return null;
	}
	$data = json_decode( $body, true );
	if ( ! is_array( $data ) || ! empty( $data['draft'] ) || ! empty( $data['prerelease'] ) || empty( $data['tag_name'] ) ) {
		return null;
	}

	$version = ltrim( (string) $data['tag_name'], 'vV' );
	if ( ! preg_match( '/^\d+\.\d+(\.\d+)?/', $version ) ) {
		return null;
	}

	$package = '';
	foreach ( isset( $data['assets'] ) && is_array( $data['assets'] ) ? $data['assets'] : array() as $asset ) {
		if ( isset( $asset['name'], $asset['browser_download_url'] ) && BANGLA_FASHION_RELEASE_ASSET === $asset['name'] ) {
			$package = (string) $asset['browser_download_url'];
			break;
		}
	}
	if ( '' === $package || 0 !== strpos( $package, 'https://github.com/' . BANGLA_FASHION_REPO . '/releases/download/' ) ) {
		return null;
	}

	return array(
		'version' => $version,
		'url'     => isset( $data['html_url'] ) ? (string) $data['html_url'] : 'https://github.com/' . BANGLA_FASHION_REPO . '/releases',
		'package' => $package,
	);
}

/*
 * "Check again" on Dashboard → Updates should really check GitHub again.
 */
add_action(
	'load-update-core.php',
	function () {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only flag set by core.
		if ( isset( $_GET['force-check'] ) ) {
			delete_site_transient( BANGLA_FASHION_UPDATE_TRANSIENT );
		}
	}
);

/*
 * After this theme is updated, forget the cached release.
 */
add_action(
	'upgrader_process_complete',
	function ( $upgrader, $options ) {
		if ( isset( $options['type'], $options['themes'] ) && 'theme' === $options['type'] && in_array( get_stylesheet(), (array) $options['themes'], true ) ) {
			delete_site_transient( BANGLA_FASHION_UPDATE_TRANSIENT );
		}
	},
	10,
	2
);
