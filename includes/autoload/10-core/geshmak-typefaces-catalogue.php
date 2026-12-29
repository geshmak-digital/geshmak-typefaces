<?php
/** בס״ד
 * THE CATALOGUE OF TYPEFACES
 *
 * One small JSON file on GitHub lists every typeface on offer, with its latest
 * version, file addresses and SHA-256 fingerprints. It is fetched by the weekly
 * check, by "Check for updates", and the first time the Typefaces screen opens.
 * Visitors never cause a request to GitHub.
 *
 * Nothing in the file is trusted as it stands: every value is checked here, once,
 * before it is stored, and a file that fails is ignored in favour of the last good one.
 *
 * DEVELOPED BY TOM KRIHA GOLDSTEIN // GESHMAK // https://geshmak.com.au/
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'GESHMAK_TYPEFACES_CATALOGUE_URL' ) ) {
	define( 'GESHMAK_TYPEFACES_CATALOGUE_URL', 'https://raw.githubusercontent.com/Goldstein-Press/gpf-catalogue/main/catalogue.json' );
}
// The only place files may be downloaded from.
define( 'GESHMAK_TYPEFACES_DOWNLOAD_BASE', 'https://raw.githubusercontent.com/Goldstein-Press/' );
define( 'GESHMAK_TYPEFACES_MAX_BYTES', 5 * MB_IN_BYTES );

define( 'GESHMAK_TYPEFACES_CATALOGUE_OPTION', 'geshmak_typefaces_catalogue' ); // { etag, checked, error, typefaces }, not autoloaded.
define( 'GESHMAK_TYPEFACES_INSTALLED_OPTION', 'geshmak_typefaces_installed' ); // slug => release, see the installer. Autoloaded.
define( 'GESHMAK_TYPEFACES_CHANNELS_OPTION', 'geshmak_typefaces_channels' );   // slug => 'development'. Absent means production.

// ---------------------------------------------------------------------------
// READING
// ---------------------------------------------------------------------------

/**
 * The stored catalogue record.
 *
 * @return array { etag: string, checked: int, error: string, typefaces: array slug => typeface }
 */
function geshmak_typefaces_catalogue_record() {
	$record = get_option( GESHMAK_TYPEFACES_CATALOGUE_OPTION, array() );
	return array_merge(
		array(
			'etag'      => '',
			'checked'   => 0,
			'error'     => '',
			'typefaces' => array(),
		),
		is_array( $record ) ? $record : array()
	);
}

/**
 * Every installed typeface.
 *
 * @return array slug => { name, version, spacing, files, auto, held, previous }
 */
function geshmak_typefaces_installed() {
	$installed = get_option( GESHMAK_TYPEFACES_INSTALLED_OPTION, array() );
	return is_array( $installed ) ? $installed : array();
}

/**
 * The update channel of one typeface.
 *
 * @param string $slug Typeface slug.
 * @return string 'production' or 'development'.
 */
function geshmak_typefaces_channel( $slug ) {
	$channels = get_option( GESHMAK_TYPEFACES_CHANNELS_OPTION, array() );
	return ( is_array( $channels ) && isset( $channels[ $slug ] ) && 'development' === $channels[ $slug ] ) ? 'development' : 'production';
}

/**
 * The release a site should be offered: the pre-release on the Development channel,
 * when there is one, otherwise the stable release.
 *
 * @param array $typeface One typeface from the catalogue.
 * @return array Release.
 */
function geshmak_typefaces_release( $typeface ) {
	if ( ! empty( $typeface['development'] ) && 'development' === geshmak_typefaces_channel( $typeface['slug'] ) ) {
		return $typeface['development'];
	}
	return $typeface['production'];
}

/**
 * The newer release available for an installed typeface.
 *
 * @param string $slug Typeface slug.
 * @return array|null Release, or null when the site is up to date.
 */
function geshmak_typefaces_update_for( $slug ) {
	$installed = geshmak_typefaces_installed();
	$record    = geshmak_typefaces_catalogue_record();
	if ( ! isset( $installed[ $slug ], $record['typefaces'][ $slug ] ) ) {
		return null;
	}
	$release = geshmak_typefaces_release( $record['typefaces'][ $slug ] );
	return version_compare( $release['version'], $installed[ $slug ]['version'], '>' ) ? $release : null;
}

/**
 * Whether moving to a release can change letter widths, and so move line breaks.
 *
 * @param string $slug    Installed typeface.
 * @param array  $release Release from the catalogue.
 * @return bool
 */
function geshmak_typefaces_changes_spacing( $slug, $release ) {
	$installed = geshmak_typefaces_installed();
	return ! isset( $installed[ $slug ] ) || $installed[ $slug ]['spacing'] !== $release['spacing'];
}

/**
 * How many installed typefaces have an update waiting.
 *
 * @return int
 */
function geshmak_typefaces_update_count() {
	return count( array_filter( array_keys( geshmak_typefaces_installed() ), 'geshmak_typefaces_update_for' ) );
}

// ---------------------------------------------------------------------------
// FETCHING
// ---------------------------------------------------------------------------

/**
 * Fetch the catalogue. GitHub answers with an empty reply when it has not changed.
 *
 * @return true|WP_Error
 */
function geshmak_typefaces_refresh_catalogue() {
	$record  = geshmak_typefaces_catalogue_record();
	$headers = array( 'Accept' => 'application/json' );
	if ( $record['etag'] && $record['typefaces'] ) {
		$headers['If-None-Match'] = $record['etag'];
	}

	$reply = wp_safe_remote_get(
		GESHMAK_TYPEFACES_CATALOGUE_URL,
		array(
			'timeout'             => 10,
			'redirection'         => 0,
			'limit_response_size' => MB_IN_BYTES,
			'headers'             => $headers,
		)
	);

	$code  = is_wp_error( $reply ) ? 0 : (int) wp_remote_retrieve_response_code( $reply );
	$error = null;

	if ( 200 === $code ) {
		$typefaces = geshmak_typefaces_clean_catalogue( json_decode( wp_remote_retrieve_body( $reply ), true ) );
		if ( $typefaces ) {
			$record['typefaces'] = $typefaces;
			$record['etag']      = sanitize_text_field( (string) wp_remote_retrieve_header( $reply, 'etag' ) );
		} else {
			$error = new WP_Error( 'geshmak_typefaces_catalogue', __( 'The list of typefaces could not be read.', 'geshmak-typefaces' ) );
		}
	} elseif ( 304 !== $code ) {
		$error = new WP_Error(
			'geshmak_typefaces_catalogue',
			$code
				/* translators: %d: HTTP status code. */
				? sprintf( __( 'GitHub did not send the list of typefaces (error %d).', 'geshmak-typefaces' ), $code )
				/* translators: %s: error message. */
				: sprintf( __( 'GitHub could not be reached: %s', 'geshmak-typefaces' ), $reply->get_error_message() )
		);
	}

	$record['checked'] = time();
	$record['error']   = $error ? $error->get_error_message() : '';
	update_option( GESHMAK_TYPEFACES_CATALOGUE_OPTION, $record, false );

	return $error ? $error : true;
}

// ---------------------------------------------------------------------------
// CHECKING
// ---------------------------------------------------------------------------

/**
 * Check a decoded catalogue and keep only what the plugin uses.
 *
 * Typefaces that need something this version does not support (such as a key) are
 * left out, so that the catalogue can grow without breaking older sites.
 *
 * @param mixed $data Decoded JSON.
 * @return array slug => typeface. Empty when nothing usable was found.
 */
function geshmak_typefaces_clean_catalogue( $data ) {
	if ( ! is_array( $data ) || 1 !== ( $data['schema'] ?? null ) || ! is_array( $data['typefaces'] ?? null ) ) {
		return array();
	}

	$clean = array();
	foreach ( $data['typefaces'] as $typeface ) {
		if ( ! is_array( $typeface ) || 'free' !== ( $typeface['access'] ?? '' ) ) {
			continue;
		}
		$slug       = geshmak_typefaces_clean_text( $typeface['slug'] ?? '' );
		$name       = geshmak_typefaces_clean_text( $typeface['name'] ?? '' );
		$production = geshmak_typefaces_clean_release( $typeface['production'] ?? null );
		if ( ! preg_match( '/^[a-z0-9]+(-[a-z0-9]+)*$/D', $slug ) || '' === $name || ! $production ) {
			continue;
		}
		$clean[ $slug ] = array(
			'slug'        => $slug,
			'name'        => $name,
			'description' => geshmak_typefaces_clean_text( $typeface['description'] ?? '' ),
			'homepage'    => geshmak_typefaces_clean_url( $typeface['homepage'] ?? '', 'https://github.com/Goldstein-Press/' ),
			'specimen'    => geshmak_typefaces_clean_url( $typeface['specimen'] ?? '', 'https://github.com/Goldstein-Press/' ),
			'cover'       => geshmak_typefaces_clean_url( $typeface['cover'] ?? '', GESHMAK_TYPEFACES_DOWNLOAD_BASE ),
			'production'  => $production,
			'development' => geshmak_typefaces_clean_release( $typeface['development'] ?? null ),
		);
	}
	return $clean;
}

/**
 * Check one release.
 *
 * @param mixed $release Release from the catalogue.
 * @return array|null { version, date, spacing, licence, files, notes }, or null if anything is wrong.
 */
function geshmak_typefaces_clean_release( $release ) {
	if ( ! is_array( $release ) || empty( $release['files'] ) || ! is_array( $release['files'] ) ) {
		return null;
	}
	$version = geshmak_typefaces_clean_text( $release['version'] ?? '' );
	$licence = geshmak_typefaces_clean_file( $release['licence'] ?? null );
	if ( ! preg_match( '/^\d+(\.\d+)*(-[a-z]+\.?\d*)?$/D', $version ) || ! $licence ) {
		return null;
	}

	$files = array();
	foreach ( $release['files'] as $file ) {
		$clean  = geshmak_typefaces_clean_file( $file );
		$family = is_array( $file ) ? geshmak_typefaces_clean_text( $file['family'] ?? '' ) : '';
		$weight = is_array( $file ) && is_array( $file['weight'] ?? null ) ? array_values( array_map( 'absint', $file['weight'] ) ) : array();
		// The family name goes into CSS, so only plain names are allowed.
		if ( ! $clean || ! preg_match( '/^[A-Za-z0-9][A-Za-z0-9 ]*$/D', $family ) || 2 !== count( $weight ) || $weight[0] < 1 || $weight[1] > 1000 || $weight[0] > $weight[1] ) {
			return null;
		}
		$clean['name'] = basename( $clean['url'] );
		if ( ! preg_match( '/^[A-Za-z0-9_-]+\.woff2$/D', $clean['name'] ) ) {
			return null;
		}
		$clean['family'] = $family;
		$clean['weight'] = $weight;
		$clean['style']  = 'italic' === ( $file['style'] ?? '' ) ? 'italic' : 'normal';
		$files[]         = $clean;
	}

	$notes = array();
	foreach ( is_array( $release['notes'] ?? null ) ? $release['notes'] : array() as $note ) {
		if ( is_array( $note ) && is_string( $note['version'] ?? null ) && is_string( $note['text'] ?? null ) ) {
			$notes[] = array(
				'version' => sanitize_text_field( $note['version'] ),
				'text'    => sanitize_textarea_field( $note['text'] ),
			);
		}
	}

	return array(
		'version' => $version,
		'date'    => geshmak_typefaces_clean_text( $release['date'] ?? '' ),
		'spacing' => geshmak_typefaces_clean_text( $release['spacing'] ?? '' ),
		'licence' => $licence,
		'files'   => $files,
		'notes'   => $notes,
	);
}

/**
 * Check a downloadable file's address, fingerprint and size.
 *
 * @param mixed $file { url, sha256, bytes }.
 * @return array|null
 */
function geshmak_typefaces_clean_file( $file ) {
	if ( ! is_array( $file ) ) {
		return null;
	}
	$url    = geshmak_typefaces_clean_url( $file['url'] ?? '', GESHMAK_TYPEFACES_DOWNLOAD_BASE );
	$sha256 = is_string( $file['sha256'] ?? null ) ? $file['sha256'] : '';
	$bytes  = absint( is_scalar( $file['bytes'] ?? 0 ) ? $file['bytes'] ?? 0 : 0 );
	if ( '' === $url || ! preg_match( '/^[a-f0-9]{64}$/D', $sha256 ) || $bytes < 1 || $bytes > GESHMAK_TYPEFACES_MAX_BYTES ) {
		return null;
	}
	return compact( 'url', 'sha256', 'bytes' );
}

/**
 * Keep an address only if it starts with the expected base and has no odd parts.
 *
 * @param mixed  $url  Address.
 * @param string $base What it must start with.
 * @return string The address, or '' if it is not acceptable.
 */
function geshmak_typefaces_clean_url( $url, $base ) {
	if ( ! is_string( $url ) || 0 !== strpos( $url, $base ) || false !== strpos( $url, '..' ) || ! preg_match( '#^https://[A-Za-z0-9._/-]+$#D', $url ) ) {
		return '';
	}
	return $url;
}

/**
 * One line of plain text.
 *
 * @param mixed $text Value from the catalogue.
 * @return string
 */
function geshmak_typefaces_clean_text( $text ) {
	return is_string( $text ) ? sanitize_text_field( $text ) : '';
}
