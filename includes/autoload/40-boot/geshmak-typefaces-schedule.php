<?php
/** בס״ד
 * THE WEEKLY CHECK
 *
 * Fetches the catalogue once a week and installs updates for typefaces set to update
 * automatically. An update that can change letter widths is never installed on its own.
 *
 * The task is set up on `init`, not only on activation: a site that updates into this
 * plugin from an installer stub never runs the activation hook.
 *
 * DEVELOPED BY TOM KRIHA GOLDSTEIN // GESHMAK // https://geshmak.com.au/
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GESHMAK_TYPEFACES_CRON', 'geshmak_typefaces_weekly_check' );

add_action( 'init', 'geshmak_typefaces_schedule' );
add_action( GESHMAK_TYPEFACES_CRON, 'geshmak_typefaces_run_check' );
register_deactivation_hook( GESHMAK_TYPEFACES_PLUGIN_FILE, 'geshmak_typefaces_unschedule' );

/**
 * Make sure the weekly task exists. The first run is at a random time in the next week,
 * so that sites do not all call GitHub together.
 *
 * @return void
 */
function geshmak_typefaces_schedule() {
	if ( ! wp_next_scheduled( GESHMAK_TYPEFACES_CRON ) ) {
		wp_schedule_event( time() + wp_rand( HOUR_IN_SECONDS, WEEK_IN_SECONDS ), 'weekly', GESHMAK_TYPEFACES_CRON );
	}
}

/**
 * Remove the weekly task when the plugin is deactivated.
 *
 * @return void
 */
function geshmak_typefaces_unschedule() {
	wp_clear_scheduled_hook( GESHMAK_TYPEFACES_CRON );
}

/**
 * Check for updates, and install the ones that are safe to install unattended.
 *
 * @return void
 */
function geshmak_typefaces_run_check() {
	if ( is_wp_error( geshmak_typefaces_refresh_catalogue() ) ) {
		return; // The error is stored, and shown on the Typefaces screen.
	}
	foreach ( geshmak_typefaces_installed() as $slug => $typeface ) {
		$release = $typeface['auto'] ? geshmak_typefaces_update_for( $slug ) : null;
		if ( $release && $release['version'] !== $typeface['held'] && ! geshmak_typefaces_changes_spacing( $slug, $release ) ) {
			geshmak_typefaces_install( $slug );
		}
	}
}
