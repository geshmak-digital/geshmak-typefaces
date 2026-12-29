<?php
/** בס״ד
 * TYPEFACES ON GESHMAK > UPDATES
 *
 * Adds a table of installed typefaces to the shared Updates screen, below the plugins,
 * with the same Production / Development channels. It is a settings section on that
 * screen's own slug and group, so it works whichever Geshmak plugin draws the screen.
 *
 * "Check for updates" covers typefaces too (see geshmak-typefaces-actions.php).
 * "Update all" does not: a font update can move line breaks, so each is a choice.
 *
 * DEVELOPED BY TOM KRIHA GOLDSTEIN // GESHMAK // https://geshmak.com.au/
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_init', 'geshmak_typefaces_register_updates', 30 );

/**
 * Register the channel option and the table.
 *
 * @return void
 */
function geshmak_typefaces_register_updates() {
	register_setting(
		defined( 'GESHMAK_UPDATES_SETTINGS_GROUP' ) ? GESHMAK_UPDATES_SETTINGS_GROUP : 'geshmak_updates_settings_group',
		GESHMAK_TYPEFACES_CHANNELS_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'geshmak_typefaces_sanitize_channels',
			'default'           => array(),
		)
	);
	add_settings_section( 'geshmak_typefaces_updates', __( 'Typefaces', 'geshmak-typefaces' ), 'geshmak_typefaces_render_updates', GESHMAK_UPDATES_SETTINGS_SLUG );
}

/**
 * Keep only 'development' choices, for typefaces that are installed.
 *
 * @param mixed $value Posted slug => channel array.
 * @return array
 */
function geshmak_typefaces_sanitize_channels( $value ) {
	$clean = array();
	foreach ( array_keys( geshmak_typefaces_installed() ) as $slug ) {
		if ( is_array( $value ) && isset( $value[ $slug ] ) && 'development' === $value[ $slug ] ) {
			$clean[ $slug ] = 'development';
		}
	}
	return $clean;
}

/**
 * Render the table.
 *
 * @return void
 */
function geshmak_typefaces_render_updates() {
	$screen    = admin_url( 'admin.php?page=geshmak-typefaces' );
	$installed = geshmak_typefaces_installed();
	if ( ! $installed ) {
		echo '<p>' . esc_html__( 'No typefaces are installed.', 'geshmak-typefaces' ) . ' <a href="' . esc_url( $screen ) . '">' . esc_html__( 'Choose typefaces', 'geshmak-typefaces' ) . '</a></p>';
		return;
	}
	?>
	<p><?php esc_html_e( 'Update typefaces one at a time on the Typefaces screen, where you can see what has changed. “Update all” above is for plugins only.', 'geshmak-typefaces' ); ?></p>
	<table class="widefat striped" style="max-width:70rem">
		<thead><tr>
			<th scope="col"><?php esc_html_e( 'Typeface', 'geshmak-typefaces' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Version', 'geshmak-typefaces' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Actions', 'geshmak-typefaces' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Channel', 'geshmak-typefaces' ); ?></th>
		</tr></thead>
		<tbody>
		<?php
		foreach ( $installed as $slug => $typeface ) :
			$update  = geshmak_typefaces_update_for( $slug );
			$channel = geshmak_typefaces_channel( $slug );
			?>
			<tr>
				<th scope="row"><?php echo esc_html( $typeface['name'] ); ?></th>
				<td>
					<?php echo esc_html( $typeface['version'] ); ?>
					<?php if ( $update ) : ?>
						<?php /* translators: %s: version. */ ?>
						<br /><strong><?php echo esc_html( sprintf( __( 'Update available: %s', 'geshmak-typefaces' ), $update['version'] ) ); ?></strong>
					<?php endif; ?>
				</td>
				<td><a href="<?php echo esc_url( $screen . '#typeface-' . $slug ); ?>"><?php echo $update ? esc_html__( 'See what has changed, and update', 'geshmak-typefaces' ) : esc_html__( 'View', 'geshmak-typefaces' ); ?></a></td>
				<td>
					<?php /* translators: %s: typeface name. */ ?>
					<select name="<?php echo esc_attr( GESHMAK_TYPEFACES_CHANNELS_OPTION . '[' . $slug . ']' ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Update channel for %s', 'geshmak-typefaces' ), $typeface['name'] ) ); ?>">
						<option value="production" <?php selected( 'production', $channel ); ?>><?php esc_html_e( 'Production', 'geshmak-typefaces' ); ?></option>
						<option value="development" <?php selected( 'development', $channel ); ?>><?php esc_html_e( 'Development', 'geshmak-typefaces' ); ?></option>
					</select>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}
