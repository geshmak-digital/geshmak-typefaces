<?php
/** בס״ד
 * THE TYPEFACES SCREEN
 *
 * Geshmak > Typefaces: a card for every typeface in the catalogue, with a preview and
 * buttons to install, update, go back and remove.
 *
 * DEVELOPED BY TOM KRIHA GOLDSTEIN // GESHMAK // https://geshmak.com.au/
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', 'geshmak_typefaces_register_screen', 20 );
add_action( 'admin_enqueue_scripts', 'geshmak_typefaces_screen_assets' );
add_filter( 'plugin_action_links_' . plugin_basename( GESHMAK_TYPEFACES_PLUGIN_FILE ), 'geshmak_typefaces_plugin_link' );

/**
 * Add the screen under the shared Geshmak menu, with a count of waiting updates.
 *
 * @return void
 */
function geshmak_typefaces_register_screen() {
	$count = geshmak_typefaces_update_count();
	$badge = $count ? ' <span class="update-plugins count-' . $count . '"><span class="update-count">' . number_format_i18n( $count ) . '</span></span>' : '';
	add_submenu_page(
		GESHMAK_UPDATES_SETTINGS_SLUG,
		__( 'Geshmak Typefaces', 'geshmak-typefaces' ),
		esc_html__( 'Typefaces', 'geshmak-typefaces' ) . $badge,
		'manage_options',
		'geshmak-typefaces',
		'geshmak_typefaces_render_screen'
	);
}

/**
 * Link to the screen from the Plugins page.
 *
 * @param string[] $links Existing links.
 * @return string[]
 */
function geshmak_typefaces_plugin_link( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=geshmak-typefaces' ) ) . '">' . esc_html__( 'Typefaces', 'geshmak-typefaces' ) . '</a>' );
	return $links;
}

/**
 * Load the screen's styles and script, and the installed fonts for the samples.
 *
 * @param string $hook Current admin screen.
 * @return void
 */
function geshmak_typefaces_screen_assets( $hook ) {
	if ( 'geshmak-typefaces' !== substr( $hook, -17 ) ) {
		return;
	}
	wp_enqueue_style( 'geshmak-typefaces-screen', GESHMAK_TYPEFACES_PLUGIN_URL . 'assets/typefaces-screen.css', array(), GESHMAK_TYPEFACES_VERSION );
	wp_enqueue_script( 'geshmak-typefaces-screen', GESHMAK_TYPEFACES_PLUGIN_URL . 'assets/typefaces-screen.js', array(), GESHMAK_TYPEFACES_VERSION, true );
	wp_localize_script( 'geshmak-typefaces-screen', 'geshmakTypefaces', array( 'busy' => __( 'Working…', 'geshmak-typefaces' ) ) );
	geshmak_typefaces_enqueue_css();
}

/**
 * Render the screen.
 *
 * @return void
 */
function geshmak_typefaces_render_screen() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$record = geshmak_typefaces_catalogue_record();
	if ( ! $record['typefaces'] && $record['checked'] < time() - MINUTE_IN_SECONDS ) {
		geshmak_typefaces_refresh_catalogue(); // First visit.
		$record = geshmak_typefaces_catalogue_record();
	}
	$message = get_transient( 'geshmak_typefaces_message_' . get_current_user_id() );
	delete_transient( 'geshmak_typefaces_message_' . get_current_user_id() );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Typefaces', 'geshmak-typefaces' ); ?></h1>
		<?php if ( is_array( $message ) ) : ?>
			<div class="notice <?php echo $message['error'] ? 'notice-error' : 'notice-success'; ?> is-dismissible"><p><?php echo esc_html( $message['text'] ); ?></p></div>
		<?php endif; ?>
		<?php if ( $record['error'] && ( ! is_array( $message ) || $message['text'] !== $record['error'] ) ) : ?>
			<div class="notice notice-warning"><p>
				<?php echo esc_html( $record['error'] ); ?>
				<?php esc_html_e( 'Installed typefaces are not affected.', 'geshmak-typefaces' ); ?>
			</p></div>
		<?php endif; ?>

		<p><?php esc_html_e( 'Typefaces from Goldstein Press Foundry. The ones you install are copied to this website and added to Elementor’s font menu.', 'geshmak-typefaces' ); ?></p>
		<div class="geshmak-typefaces-check">
			<?php geshmak_typefaces_button( 'check', '', __( 'Check for updates', 'geshmak-typefaces' ) ); ?>
			<?php if ( $record['checked'] ) : ?>
				<span class="description">
					<?php
					/* translators: %s: how long ago, for example "2 days". */
					echo esc_html( sprintf( __( 'Last checked %s ago. Checks run once a week.', 'geshmak-typefaces' ), human_time_diff( $record['checked'] ) ) );
					?>
				</span>
			<?php endif; ?>
		</div>

		<div class="geshmak-typefaces-grid">
			<?php
			$installed = geshmak_typefaces_installed();
			foreach ( $record['typefaces'] as $slug => $typeface ) {
				geshmak_typefaces_render_card( $typeface, isset( $installed[ $slug ] ) ? $installed[ $slug ] : null );
			}
			// Installed, but no longer in the catalogue: it keeps working and can be removed.
			foreach ( array_diff_key( $installed, $record['typefaces'] ) as $slug => $release ) {
				geshmak_typefaces_render_card( array( 'slug' => $slug, 'name' => $release['name'] ), $release );
			}
			?>
		</div>
	</div>
	<?php
}

/**
 * Render one card.
 *
 * @param array      $typeface  Typeface from the catalogue, or just { slug, name }.
 * @param array|null $installed Installed record.
 * @return void
 */
function geshmak_typefaces_render_card( $typeface, $installed ) {
	$slug    = $typeface['slug'];
	$name    = $typeface['name'];
	$listed  = isset( $typeface['production'] );
	$release = $listed ? geshmak_typefaces_release( $typeface ) : null;
	$update  = $installed ? geshmak_typefaces_update_for( $slug ) : null;
	$missing = $installed && ! geshmak_typefaces_files_exist( $slug, $installed );
	$clashes = ( $release && ! $installed ) ? geshmak_typefaces_elementor_clashes( $release ) : array();
	?>
	<section class="geshmak-typefaces-card" aria-labelledby="typeface-<?php echo esc_attr( $slug ); ?>">
		<?php if ( ! empty( $typeface['cover'] ) ) : ?>
			<img src="<?php echo esc_url( $typeface['cover'] ); ?>" alt="" loading="lazy" width="1280" height="640" />
		<?php endif; ?>
		<div class="geshmak-typefaces-body">
			<h2 id="typeface-<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $name ); ?></h2>
			<p class="geshmak-typefaces-version">
				<?php
				if ( $installed ) {
					/* translators: %s: version. */
					echo '<strong>' . esc_html( sprintf( __( 'Installed: %s', 'geshmak-typefaces' ), $installed['version'] ) ) . '</strong>';
				} else {
					/* translators: %s: version. */
					echo esc_html( sprintf( __( 'Version %s', 'geshmak-typefaces' ), $release['version'] ) );
				}
				if ( $release ) {
					echo ' · ' . esc_html( geshmak_typefaces_styles_text( $release ) );
					echo ' · ' . esc_html( size_format( array_sum( wp_list_pluck( $release['files'], 'bytes' ) ) ) );
				}
				?>
			</p>
			<?php if ( ! empty( $typeface['description'] ) ) : ?>
				<p><?php echo esc_html( $typeface['description'] ); ?></p>
			<?php endif; ?>

			<?php if ( ! $listed ) : ?>
				<p class="description"><?php esc_html_e( 'This typeface is no longer in the catalogue. It keeps working, but will not get updates.', 'geshmak-typefaces' ); ?></p>
			<?php endif; ?>
			<?php if ( $clashes ) : ?>
				<div class="notice notice-warning inline"><p>
					<?php
					/* translators: %s: font names. */
					echo esc_html( sprintf( __( 'Elementor already has a font called %s, added another way. If you install this typeface, pages will use this version instead.', 'geshmak-typefaces' ), implode( ', ', $clashes ) ) );
					?>
				</p></div>
			<?php endif; ?>
			<?php if ( $missing ) : ?>
				<div class="notice notice-error inline"><p><?php esc_html_e( 'The font files are missing from the uploads folder. Reinstall to put them back.', 'geshmak-typefaces' ); ?></p></div>
			<?php endif; ?>
			<?php
			if ( $update ) {
				geshmak_typefaces_render_update( $slug, $installed, $update );
			}
			?>

			<div class="geshmak-typefaces-buttons">
				<?php
				if ( ! $installed ) {
					geshmak_typefaces_button( 'install', $slug, __( 'Install', 'geshmak-typefaces' ), 'button button-primary', '', $name );
				} elseif ( $update ) {
					/* translators: %s: version. */
					geshmak_typefaces_button( 'install', $slug, sprintf( __( 'Update to %s', 'geshmak-typefaces' ), $update['version'] ), 'button button-primary', '', $name );
				} elseif ( $missing && $listed ) {
					geshmak_typefaces_button( 'install', $slug, __( 'Reinstall', 'geshmak-typefaces' ), 'button button-primary', '', $name );
				}
				if ( $installed ) {
					if ( $installed['previous'] && version_compare( $installed['previous']['version'], $installed['version'], '<' ) ) {
						/* translators: %s: version. */
						geshmak_typefaces_button( 'back', $slug, sprintf( __( 'Go back to %s', 'geshmak-typefaces' ), $installed['previous']['version'] ), 'button', '', $name );
					}
					/* translators: %s: typeface name. */
					geshmak_typefaces_button( 'remove', $slug, __( 'Remove', 'geshmak-typefaces' ), 'button button-link-delete', sprintf( __( 'Remove %s? Any text that uses it will change to another font.', 'geshmak-typefaces' ), $name ), $name );
				}
				?>
			</div>

			<?php if ( $installed && $listed ) : ?>
				<div class="geshmak-typefaces-auto">
					<span><?php echo $installed['auto'] ? esc_html__( 'Automatic updates are on.', 'geshmak-typefaces' ) : esc_html__( 'Automatic updates are off.', 'geshmak-typefaces' ); ?></span>
					<?php
					geshmak_typefaces_button(
						$installed['auto'] ? 'auto-off' : 'auto-on',
						$slug,
						$installed['auto'] ? __( 'Turn off', 'geshmak-typefaces' ) : __( 'Turn on', 'geshmak-typefaces' ),
						'button-link',
						'',
						/* translators: %s: typeface name. */
						sprintf( __( 'automatic updates for %s', 'geshmak-typefaces' ), $name )
					);
					?>
				</div>
			<?php endif; ?>

			<?php if ( $listed ) : ?>
				<p class="geshmak-typefaces-links">
					<?php if ( $typeface['specimen'] ) : ?>
						<a href="<?php echo esc_url( $typeface['specimen'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Specimen', 'geshmak-typefaces' ); ?></a>
					<?php endif; ?>
					<?php if ( $typeface['homepage'] ) : ?>
						<a href="<?php echo esc_url( $typeface['homepage'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'About and desktop fonts', 'geshmak-typefaces' ); ?></a>
						<a href="<?php echo esc_url( $typeface['homepage'] . '/blob/main/OFL.txt' ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Licence (OFL)', 'geshmak-typefaces' ); ?></a>
					<?php endif; ?>
				</p>
			<?php endif; ?>
		</div>
	</section>
	<?php
}

/**
 * What is new in an update, and whether it can move line breaks.
 *
 * @param string $slug      Typeface slug.
 * @param array  $installed Installed record.
 * @param array  $update    Release on offer.
 * @return void
 */
function geshmak_typefaces_render_update( $slug, $installed, $update ) {
	?>
	<div class="geshmak-typefaces-update">
		<p>
			<?php
			echo geshmak_typefaces_changes_spacing( $slug, $update )
				? esc_html__( 'This update changes the width of some letters, so check line breaks afterwards.', 'geshmak-typefaces' )
				: esc_html__( 'This update does not change letter spacing, so line breaks stay the same.', 'geshmak-typefaces' );
			?>
		</p>
		<details>
			<summary><?php esc_html_e( 'What has changed', 'geshmak-typefaces' ); ?></summary>
			<?php
			foreach ( $update['notes'] as $note ) {
				if ( version_compare( $note['version'], $installed['version'], '>' ) && version_compare( $note['version'], $update['version'], '<=' ) ) {
					echo '<h3>' . esc_html( $note['version'] ) . '</h3><p>' . nl2br( esc_html( $note['text'] ) ) . '</p>';
				}
			}
			?>
		</details>
	</div>
	<?php
}

/**
 * The styles in a release, in words.
 *
 * @param array $release Release from the catalogue.
 * @return string For example "weights 300–900, italic".
 */
function geshmak_typefaces_styles_text( $release ) {
	$min = min( array_map( 'min', wp_list_pluck( $release['files'], 'weight' ) ) );
	$max = max( array_map( 'max', wp_list_pluck( $release['files'], 'weight' ) ) );
	/* translators: 1: lightest weight, 2: heaviest weight. */
	$parts = array( $min === $max ? __( 'one weight', 'geshmak-typefaces' ) : sprintf( __( 'weights %1$d–%2$d', 'geshmak-typefaces' ), $min, $max ) );
	if ( in_array( 'italic', wp_list_pluck( $release['files'], 'style' ), true ) ) {
		$parts[] = __( 'italic', 'geshmak-typefaces' );
	}
	$families = count( array_unique( wp_list_pluck( $release['files'], 'family' ) ) );
	if ( $families > 1 ) {
		/* translators: %d: number of families. */
		$parts[] = sprintf( _n( '%d family', '%d families', $families, 'geshmak-typefaces' ), $families );
	}
	return implode( ', ', $parts );
}
