<?php
/** בס״ד
 * GESHMAK UPDATE NOTICE LINKS
 *
 * After "Check for updates" on the Plugins screen, the update checker shows
 * "A new version of the X plugin is available." at the top of the page. This adds
 * "View details" (the usual plugin details pop-up) and "Install now" (the normal
 * one-click update) links to that message, for this plugin and every other
 * Geshmak plugin registered in $GLOBALS['geshmak_update_sources'].
 *
 * DEVELOPED BY TOM KRIHA GOLDSTEIN // GESHMAK // https://geshmak.com.au/
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ---------------------------------------------------------------------------
// HELPERS
// ---------------------------------------------------------------------------

if ( ! function_exists( 'geshmak_update_notice_plugin_file' ) ) {
	/**
	 * Find the installed plugin file (folder/file.php) for a slug.
	 *
	 * @param string $slug Plugin folder slug.
	 * @return string Plugin file relative to the plugins directory, or ''.
	 */
	function geshmak_update_notice_plugin_file( $slug ) {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		foreach ( array_keys( get_plugins() ) as $file ) {
			if ( dirname( $file ) === $slug ) {
				return $file;
			}
		}
		return '';
	}
}

if ( ! function_exists( 'geshmak_update_notice_add_links' ) ) {
	/**
	 * Append "View details" and "Install now" to the update-available message.
	 *
	 * @param string $message Escaped notice message.
	 * @param string $status  Manual check result (no_update, update_available, error).
	 * @param string $slug    Plugin slug the notice is for.
	 * @return string
	 */
	function geshmak_update_notice_add_links( $message, $status, $slug ) {
		if ( 'update_available' !== $status || ! current_user_can( 'update_plugins' ) ) {
			return $message;
		}
		$file = geshmak_update_notice_plugin_file( $slug );
		if ( '' === $file ) {
			return $message;
		}

		$details_url = self_admin_url(
			'plugin-install.php?tab=plugin-information&plugin=' . rawurlencode( $slug ) .
			'&section=changelog&TB_iframe=true&width=600&height=800'
		);
		$install_url = wp_nonce_url(
			self_admin_url( 'update.php?action=upgrade-plugin&plugin=' . rawurlencode( $file ) ),
			'upgrade-plugin_' . $file
		);

		add_thickbox();

		return $message . ' ' . sprintf(
			'<a href="%1$s" class="thickbox open-plugin-details-modal" aria-label="%2$s">%3$s</a> | <a href="%4$s" class="update-link">%5$s</a>',
			esc_url( $details_url ),
			esc_attr__( 'View plugin details', 'geshmak-wordpress-essentials' ),
			esc_html__( 'View details', 'geshmak-wordpress-essentials' ),
			esc_url( $install_url ),
			esc_html__( 'Install now', 'geshmak-wordpress-essentials' )
		);
	}
}

if ( ! function_exists( 'geshmak_update_notice_register' ) ) {
	/**
	 * Hook the notice filter for each Geshmak plugin slug (runs on the Plugins screen only).
	 *
	 * @return void
	 */
	function geshmak_update_notice_register() {
		$slugs = array( 'geshmak-wordpress-essentials' );
		if ( ! empty( $GLOBALS['geshmak_update_sources'] ) && is_array( $GLOBALS['geshmak_update_sources'] ) ) {
			$slugs = array_merge( $slugs, array_keys( $GLOBALS['geshmak_update_sources'] ) );
		}
		foreach ( array_unique( $slugs ) as $slug ) {
			add_filter(
				'puc_manual_check_message-' . $slug,
				static function ( $message, $status ) use ( $slug ) {
					return geshmak_update_notice_add_links( $message, $status, $slug );
				},
				10,
				2
			);
		}
	}
}
add_action( 'load-plugins.php', 'geshmak_update_notice_register' );
