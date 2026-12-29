<?php
/** בס״ד
 * ELEMENTOR: THE FONT MENU AND THE EDITOR
 *
 * Adds a "Goldstein Press Foundry" group to Elementor's font menu through Elementor's
 * own filters. V3 controls, Atomic controls and Atomic font variables all read that
 * list. Elementor Pro is not needed.
 *
 * The page being edited is an ordinary front-end page, so geshmak_typefaces_css()
 * already reaches it. The editor around it, which previews fonts in its menu, needs
 * the styles added separately.
 *
 * DEVELOPED BY TOM KRIHA GOLDSTEIN // GESHMAK // https://geshmak.com.au/
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GESHMAK_TYPEFACES_ELEMENTOR_GROUP', 'geshmak-typefaces' );

add_action( 'plugins_loaded', 'geshmak_typefaces_elementor_setup' );

/**
 * Register the Elementor hooks, if Elementor is active.
 *
 * @return void
 */
function geshmak_typefaces_elementor_setup() {
	if ( ! did_action( 'elementor/loaded' ) ) {
		return;
	}
	add_filter( 'elementor/fonts/groups', 'geshmak_typefaces_elementor_group' );
	// Late, so that an installed typeface wins over an upload of the same name.
	add_filter( 'elementor/fonts/additional_fonts', 'geshmak_typefaces_elementor_fonts', 50 );
	add_action( 'elementor/editor/after_enqueue_styles', 'geshmak_typefaces_enqueue_css' );
}

/**
 * Put the group at the top of the font menu.
 *
 * @param array $groups Group key => label.
 * @return array
 */
function geshmak_typefaces_elementor_group( $groups ) {
	if ( ! geshmak_typefaces_installed() ) {
		return $groups;
	}
	return array( GESHMAK_TYPEFACES_ELEMENTOR_GROUP => __( 'Goldstein Press Foundry', 'geshmak-typefaces' ) ) + $groups;
}

/**
 * Add the installed families.
 *
 * @param array $fonts Family name => group key.
 * @return array
 */
function geshmak_typefaces_elementor_fonts( $fonts ) {
	foreach ( geshmak_typefaces_installed() as $typeface ) {
		foreach ( $typeface['files'] as $file ) {
			$fonts[ $file['family'] ] = GESHMAK_TYPEFACES_ELEMENTOR_GROUP;
		}
	}
	return $fonts;
}

/**
 * Families of a release that Elementor already has from somewhere else, such as an
 * upload to Elementor Pro's Custom Fonts.
 *
 * @param array $release Release from the catalogue.
 * @return string[] Family names.
 */
function geshmak_typefaces_elementor_clashes( $release ) {
	if ( ! class_exists( '\Elementor\Fonts' ) ) {
		return array();
	}
	$fonts   = \Elementor\Fonts::get_fonts();
	$clashes = array();
	foreach ( $release['files'] as $file ) {
		$group = isset( $fonts[ $file['family'] ] ) ? $fonts[ $file['family'] ] : GESHMAK_TYPEFACES_ELEMENTOR_GROUP;
		if ( GESHMAK_TYPEFACES_ELEMENTOR_GROUP !== $group ) {
			$clashes[ $file['family'] ] = $file['family'];
		}
	}
	return array_values( $clashes );
}
