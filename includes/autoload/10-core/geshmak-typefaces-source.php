<?php
/** בס״ד
 * DOWNLOADING FILES
 *
 * Every download goes through geshmak_typefaces_download(). When paid typefaces are
 * added, this is the only function that needs to know about keys.
 *
 * DEVELOPED BY TOM KRIHA GOLDSTEIN // GESHMAK // https://geshmak.com.au/
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Download one file and check it against the catalogue.
 *
 * @param array $file { url, sha256, bytes }, already checked by geshmak_typefaces_clean_file().
 * @return string|WP_Error The file's contents.
 */
function geshmak_typefaces_download( $file ) {
	if ( 0 !== strpos( $file['url'], GESHMAK_TYPEFACES_DOWNLOAD_BASE ) ) {
		return new WP_Error( 'geshmak_typefaces_download', __( 'That address is not allowed.', 'geshmak-typefaces' ) );
	}

	$name  = basename( $file['url'] );
	$reply = wp_safe_remote_get(
		$file['url'],
		array(
			'timeout'             => 30,
			'redirection'         => 0,
			'limit_response_size' => GESHMAK_TYPEFACES_MAX_BYTES + 1,
		)
	);

	if ( is_wp_error( $reply ) ) {
		/* translators: 1: file name, 2: error message. */
		return new WP_Error( 'geshmak_typefaces_download', sprintf( __( '%1$s could not be downloaded: %2$s', 'geshmak-typefaces' ), $name, $reply->get_error_message() ) );
	}
	$code = (int) wp_remote_retrieve_response_code( $reply );
	if ( 200 !== $code ) {
		/* translators: 1: file name, 2: HTTP status code. */
		return new WP_Error( 'geshmak_typefaces_download', sprintf( __( '%1$s could not be downloaded (error %2$d).', 'geshmak-typefaces' ), $name, $code ) );
	}

	$body = wp_remote_retrieve_body( $reply );
	if ( ! hash_equals( $file['sha256'], hash( 'sha256', $body ) ) ) {
		/* translators: %s: file name. */
		return new WP_Error( 'geshmak_typefaces_download', sprintf( __( '%s does not match the catalogue, so it was not installed.', 'geshmak-typefaces' ), $name ) );
	}
	if ( '.woff2' === substr( $name, -6 ) && 'wOF2' !== substr( $body, 0, 4 ) ) {
		/* translators: %s: file name. */
		return new WP_Error( 'geshmak_typefaces_download', sprintf( __( '%s is not a web font.', 'geshmak-typefaces' ), $name ) );
	}
	return $body;
}
