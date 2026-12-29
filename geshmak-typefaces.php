<?php
/** בס״ד
 * Plugin Name: Geshmak Typefaces
 * Plugin URI: https://github.com/geshmak-digital/geshmak-typefaces/
 * Description: Choose typefaces from Goldstein Press Foundry, add them to Elementor, and keep them up to date.
 * Version: 1.0.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Tom Kriha Goldstein // Geshmak // https://geshmak.com.au/
 * License: GPL v2 or later
 * Update URI: https://github.com/geshmak-digital/geshmak-typefaces/
 * Author URI: https://geshmak.com.au/
 * Text Domain: geshmak-typefaces
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ---------------------------------------------------------------------------
// PLUGIN UPDATE CHECKER
//
// Pointed at the PUBLIC GitHub repo on branch `main`. Public repositories
// update without a key: do NOT call setAuthentication() and never commit a key.
// ---------------------------------------------------------------------------

require __DIR__ . '/includes/plugin-update-checker/plugin-update-checker.php';
use YahnisElsts\PluginUpdateChecker\v6\PucFactory;

$geshmak_typefaces_update_checker = PucFactory::buildUpdateChecker(
	'https://github.com/geshmak-digital/geshmak-typefaces/',
	__FILE__,
	'geshmak-typefaces'
);
$geshmak_typefaces_update_checker->setBranch( 'main' );

// No update check on admin AJAX requests (Heartbeat, editor saves): the check calls
// GitHub and would hold a PHP worker while it waits. Cron, wp-admin pages and update
// runs still check as before.
$geshmak_typefaces_update_checker->addFilter(
	'check_now',
	static function ( $check_now ) {
		return ( wp_doing_ajax() && doing_action( 'admin_init' ) ) ? false : $check_now;
	}
);

// Update channel (Geshmak > Updates): Development also takes GitHub pre-releases.
$geshmak_update_channels = get_option( 'geshmak_update_channels', array() );
if ( is_array( $geshmak_update_channels ) && isset( $geshmak_update_channels['geshmak-typefaces'] ) && 'development' === $geshmak_update_channels['geshmak-typefaces'] ) {
	$geshmak_vcs_api = $geshmak_typefaces_update_checker->getVcsApi();
	$geshmak_vcs_api->setReleaseFilter( '__return_true', $geshmak_vcs_api::RELEASE_FILTER_ALL );
}
unset( $geshmak_update_channels, $geshmak_vcs_api );

$GLOBALS['geshmak_update_sources']['geshmak-typefaces'] = array(
	'label'    => 'Geshmak Typefaces',
	'repo'     => 'geshmak-digital/geshmak-typefaces',
	'public'   => true,
	'channels' => true,
);

/**
 * PLUGIN CONSTANTS
 *
 * All constants are prefixed with GESHMAK_TYPEFACES_ to prevent name clashes.
 *
 * VERSION is read from the plugin header above — update version in one place only.
 */
define( 'GESHMAK_TYPEFACES_PLUGIN_FILE', __FILE__ );
define( 'GESHMAK_TYPEFACES_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
define( 'GESHMAK_TYPEFACES_PLUGIN_URL',  plugin_dir_url( __FILE__ ) );

// Read version from the plugin header — only one place to update.
$_geshmak_typefaces_data = get_file_data( __FILE__, [ 'Version' => 'Version' ] );
define( 'GESHMAK_TYPEFACES_VERSION', $_geshmak_typefaces_data['Version'] );
unset( $_geshmak_typefaces_data );

/**
 * AUTOLOAD
 *
 * Recursively requires PHP files in includes/autoload, in natural sort order,
 * ensuring predictable loading of modules and their dependencies.
 *
 * The function name autoload_geshmak_typefaces must be unique globally.
 *
 * @param string $dir
 * @return void
 */
function autoload_geshmak_typefaces( $dir ) {

	if ( ! is_dir( $dir ) ) {
		return;
	}

	// Get all items except . and ..
	$items = array_diff( scandir( $dir ), array( '.', '..' ) );

	// Sort to ensure predictable load order (10-core before 20-features, etc.)
	sort( $items, SORT_NATURAL | SORT_FLAG_CASE );

	foreach ( $items as $item ) {

		$path = $dir . DIRECTORY_SEPARATOR . $item;

		// Recurse into subdirectories
		if ( is_dir( $path ) ) {
			autoload_geshmak_typefaces( $path );
		}

		// Load PHP files only (README.md and other files are ignored)
		elseif ( is_file( $path ) && pathinfo( $path, PATHINFO_EXTENSION ) === 'php' ) {
			require_once $path;
		}
	}
}

// Run it
autoload_geshmak_typefaces( GESHMAK_TYPEFACES_PLUGIN_PATH . 'includes/autoload' );
