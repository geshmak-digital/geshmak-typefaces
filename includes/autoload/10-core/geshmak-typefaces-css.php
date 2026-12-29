<?php
/** בס״ד
 * THE @FONT-FACE STYLES
 *
 * A short block of CSS that names every installed font. It is the same on every page:
 * a browser downloads a font file only when the page has text in that font, so listing
 * them all costs a few hundred bytes and works for Elementor, themes and custom CSS alike.
 *
 * DEVELOPED BY TOM KRIHA GOLDSTEIN // GESHMAK // https://geshmak.com.au/
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The @font-face rules for every installed typeface.
 *
 * @return string CSS.
 */
function geshmak_typefaces_css() {
	$display = get_option( 'elementor_font_display', 'swap' ); // Elementor > Settings > Performance.
	$display = in_array( $display, array( 'block', 'swap', 'fallback', 'optional' ), true ) ? $display : 'swap';

	$css = '';
	foreach ( geshmak_typefaces_installed() as $slug => $typeface ) {
		foreach ( $typeface['files'] as $file ) {
			// A font with one weight is declared for all of them, so browsers do not fake a bold.
			list( $min, $max ) = $file['weight'][0] === $file['weight'][1] ? array( 1, 1000 ) : $file['weight'];

			$css .= sprintf(
				'@font-face{font-family:"%1$s";font-style:%2$s;font-weight:%3$d %4$d;font-display:%5$s;src:url("%6$s") format("woff2")}',
				$file['family'],
				$file['style'],
				$min,
				$max,
				$display,
				esc_url_raw( geshmak_typefaces_url( $slug, $typeface['version'] ) . '/' . $file['name'] )
			);
		}
	}
	return $css;
}

/**
 * Print the styles through WordPress, wherever fonts are needed.
 *
 * @return void
 */
function geshmak_typefaces_enqueue_css() {
	$css = geshmak_typefaces_css();
	if ( '' === $css ) {
		return;
	}
	wp_register_style( 'geshmak-typefaces', false, array(), GESHMAK_TYPEFACES_VERSION );
	wp_enqueue_style( 'geshmak-typefaces' );
	wp_add_inline_style( 'geshmak-typefaces', $css );
}

add_action( 'wp_enqueue_scripts', 'geshmak_typefaces_enqueue_css', 5 );
