<?php
/** בס״ד
 * INSTALL, UPDATE, GO BACK, REMOVE
 *
 * Each version has its own folder: uploads/geshmak-typefaces/<typeface>/<version>/.
 * A new version is downloaded in full and checked before the site switches to it, so
 * a failed download changes nothing. The version before it is kept, so that cached
 * pages still find their fonts and going back needs no download.
 *
 * DEVELOPED BY TOM KRIHA GOLDSTEIN // GESHMAK // https://geshmak.com.au/
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ---------------------------------------------------------------------------
// FOLDERS
// ---------------------------------------------------------------------------

/**
 * The folder of a typeface, or of one version of it.
 *
 * @param string $slug    Typeface slug, already checked.
 * @param string $version Version, already checked, or '' for the typeface's own folder.
 * @return string Path without a trailing slash.
 */
function geshmak_typefaces_dir( $slug, $version = '' ) {
	$uploads = wp_upload_dir( null, false );
	return $uploads['basedir'] . '/geshmak-typefaces/' . $slug . ( '' === $version ? '' : '/' . $version );
}

/**
 * The address of one version's folder.
 *
 * @param string $slug    Typeface slug.
 * @param string $version Version.
 * @return string URL without a trailing slash.
 */
function geshmak_typefaces_url( $slug, $version ) {
	$uploads = wp_upload_dir( null, false );
	return set_url_scheme( $uploads['baseurl'] . '/geshmak-typefaces/' . $slug . '/' . $version );
}

/**
 * Delete a folder this plugin made.
 *
 * @param string $dir Path from geshmak_typefaces_dir().
 * @return void
 */
function geshmak_typefaces_delete_dir( $dir ) {
	if ( ! is_dir( $dir ) || false === strpos( $dir, '/geshmak-typefaces/' ) ) {
		return;
	}
	foreach ( array_diff( scandir( $dir ), array( '.', '..' ) ) as $item ) {
		$path = $dir . '/' . $item;
		if ( is_dir( $path ) && ! is_link( $path ) ) {
			geshmak_typefaces_delete_dir( $path );
		} else {
			wp_delete_file( $path );
		}
	}
	rmdir( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
}

/**
 * Whether every font file of an installed version is on the server.
 *
 * @param string $slug    Typeface slug.
 * @param array  $release Installed release record.
 * @return bool
 */
function geshmak_typefaces_files_exist( $slug, $release ) {
	foreach ( $release['files'] as $file ) {
		if ( ! is_file( geshmak_typefaces_dir( $slug, $release['version'] ) . '/' . $file['name'] ) ) {
			return false;
		}
	}
	return true;
}

// ---------------------------------------------------------------------------
// ACTIONS
// ---------------------------------------------------------------------------

/**
 * Install a typeface, or move it to the release its channel offers.
 *
 * @param string $slug Typeface slug.
 * @return true|WP_Error
 */
function geshmak_typefaces_install( $slug ) {
	$record = geshmak_typefaces_catalogue_record();
	if ( ! isset( $record['typefaces'][ $slug ] ) ) {
		return new WP_Error( 'geshmak_typefaces_install', __( 'That typeface is not in the catalogue.', 'geshmak-typefaces' ) );
	}
	$typeface = $record['typefaces'][ $slug ];
	$release  = geshmak_typefaces_release( $typeface );

	$installed = geshmak_typefaces_installed();
	if ( isset( $installed[ $slug ] )
		&& version_compare( $release['version'], $installed[ $slug ]['version'], '<=' )
		&& geshmak_typefaces_files_exist( $slug, $installed[ $slug ] ) ) {
		return true;
	}

	// One at a time: a double click must not run two installs over each other.
	$lock = 'geshmak_typefaces_lock_' . $slug;
	if ( get_transient( $lock ) ) {
		return new WP_Error( 'geshmak_typefaces_install', __( 'This typeface is already being installed. Try again in a minute.', 'geshmak-typefaces' ) );
	}
	set_transient( $lock, 1, 2 * MINUTE_IN_SECONDS );
	$result = geshmak_typefaces_fetch_release( $slug, $release );
	delete_transient( $lock );
	if ( is_wp_error( $result ) ) {
		return $result;
	}

	$installed = geshmak_typefaces_installed(); // Read again: the downloads took time.
	$current   = isset( $installed[ $slug ] ) ? $installed[ $slug ] : null;
	$previous  = $current ? $current['previous'] : null;
	if ( $current && $current['version'] !== $release['version'] ) {
		$previous = array_intersect_key( $current, array_flip( array( 'version', 'spacing', 'files' ) ) );
	}

	$files = array();
	foreach ( $release['files'] as $file ) {
		$files[] = array_intersect_key( $file, array_flip( array( 'name', 'family', 'style', 'weight' ) ) );
	}
	$installed[ $slug ] = array(
		'name'     => $typeface['name'],
		'version'  => $release['version'],
		'spacing'  => $release['spacing'],
		'files'    => $files,
		'auto'     => $current ? (bool) $current['auto'] : false,
		'held'     => '',
		'previous' => $previous,
	);
	update_option( GESHMAK_TYPEFACES_INSTALLED_OPTION, $installed, true );
	geshmak_typefaces_tidy( $slug );
	return true;
}

/**
 * Download every file of a release into its version folder.
 *
 * @param string $slug    Typeface slug.
 * @param array  $release Release from the catalogue.
 * @return true|WP_Error
 */
function geshmak_typefaces_fetch_release( $slug, $release ) {
	$downloads = array();
	foreach ( $release['files'] as $file ) {
		$downloads[ $file['name'] ] = $file;
	}
	$downloads['OFL.txt'] = $release['licence'];

	foreach ( $downloads as $name => $file ) {
		$body = geshmak_typefaces_download( $file );
		if ( is_wp_error( $body ) ) {
			return $body;
		}
		$downloads[ $name ] = $body;
	}

	// Written beside the final folder, then renamed, so a half-written version is never used.
	$final  = geshmak_typefaces_dir( $slug, $release['version'] );
	$staged = $final . '-new';
	geshmak_typefaces_delete_dir( $staged );
	$ok = wp_mkdir_p( $staged );
	foreach ( $downloads as $name => $body ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		$ok = $ok && strlen( $body ) === file_put_contents( $staged . '/' . $name, $body );
	}
	if ( $ok ) {
		geshmak_typefaces_delete_dir( $final );
		$ok = rename( $staged, $final ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename
	}
	if ( ! $ok ) {
		geshmak_typefaces_delete_dir( $staged );
		return new WP_Error( 'geshmak_typefaces_install', __( 'The fonts could not be saved in the uploads folder. Check that WordPress can write to it.', 'geshmak-typefaces' ) );
	}
	return true;
}

/**
 * Go back to the version that was installed before this one.
 *
 * The version left behind is held: automatic updates will not bring it back, but the
 * Update button still offers it.
 *
 * @param string $slug Typeface slug.
 * @return true|WP_Error
 */
function geshmak_typefaces_go_back( $slug ) {
	$installed = geshmak_typefaces_installed();
	$previous  = isset( $installed[ $slug ] ) ? $installed[ $slug ]['previous'] : null;
	if ( ! $previous || ! geshmak_typefaces_files_exist( $slug, $previous ) ) {
		return new WP_Error( 'geshmak_typefaces_back', __( 'There is no earlier version to go back to.', 'geshmak-typefaces' ) );
	}
	$current            = $installed[ $slug ];
	$installed[ $slug ] = array_merge(
		$current,
		$previous,
		array(
			'held'     => version_compare( $current['version'], $previous['version'], '>' ) ? $current['version'] : '',
			'previous' => array_intersect_key( $current, array_flip( array( 'version', 'spacing', 'files' ) ) ),
		)
	);
	update_option( GESHMAK_TYPEFACES_INSTALLED_OPTION, $installed, true );
	return true;
}

/**
 * Remove a typeface and its files.
 *
 * @param string $slug Typeface slug.
 * @return true|WP_Error
 */
function geshmak_typefaces_remove( $slug ) {
	$installed = geshmak_typefaces_installed();
	if ( ! isset( $installed[ $slug ] ) ) {
		return new WP_Error( 'geshmak_typefaces_remove', __( 'That typeface is not installed.', 'geshmak-typefaces' ) );
	}
	unset( $installed[ $slug ] );
	update_option( GESHMAK_TYPEFACES_INSTALLED_OPTION, $installed, true );
	geshmak_typefaces_delete_dir( geshmak_typefaces_dir( $slug ) );
	return true;
}

/**
 * Turn automatic updates on or off for one typeface.
 *
 * @param string $slug Typeface slug.
 * @param bool   $on   Whether to update automatically.
 * @return void
 */
function geshmak_typefaces_set_auto( $slug, $on ) {
	$installed = geshmak_typefaces_installed();
	if ( isset( $installed[ $slug ] ) ) {
		$installed[ $slug ]['auto'] = (bool) $on;
		update_option( GESHMAK_TYPEFACES_INSTALLED_OPTION, $installed, true );
	}
}

/**
 * Delete every version folder except the current and the previous one.
 *
 * @param string $slug Installed typeface.
 * @return void
 */
function geshmak_typefaces_tidy( $slug ) {
	$installed = geshmak_typefaces_installed();
	$dir       = geshmak_typefaces_dir( $slug );
	if ( ! isset( $installed[ $slug ] ) || ! is_dir( $dir ) ) {
		return;
	}
	$keep = array( '.', '..', $installed[ $slug ]['version'] );
	if ( $installed[ $slug ]['previous'] ) {
		$keep[] = $installed[ $slug ]['previous']['version'];
	}
	foreach ( array_diff( scandir( $dir ), $keep ) as $item ) {
		if ( is_dir( $dir . '/' . $item ) ) {
			geshmak_typefaces_delete_dir( $dir . '/' . $item );
		}
	}
}
