<?php
/** בס״ד
 * TYPEFACES: BUTTONS
 *
 * The links behind Install, Update, Go back, Remove, Automatic updates and Check for
 * updates, used by both the Typefaces screen and the table on Geshmak > Updates.
 * Every action is a nonce-protected admin-post request for administrators only.
 *
 * DEVELOPED BY TOM KRIHA GOLDSTEIN // GESHMAK // https://geshmak.com.au/
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_post_geshmak_typefaces', 'geshmak_typefaces_handle_action' );
add_action( 'admin_post_geshmak_updates_check_all', 'geshmak_typefaces_check_with_plugins', 5 );

/**
 * A button that posts one action.
 *
 * @param string $do      install, back, remove, auto-on, auto-off or check.
 * @param string $slug    Typeface slug, or '' for check.
 * @param string $label   Button text.
 * @param string $class   Button classes.
 * @param string $confirm Question to ask first, or ''.
 * @param string $about   Name added for screen readers.
 * @return void
 */
function geshmak_typefaces_button( $do, $slug, $label, $class = 'button', $confirm = '', $about = '' ) {
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="geshmak-typefaces-form"<?php echo '' !== $confirm ? ' data-confirm="' . esc_attr( $confirm ) . '"' : ''; ?>>
		<input type="hidden" name="action" value="geshmak_typefaces" />
		<input type="hidden" name="do" value="<?php echo esc_attr( $do ); ?>" />
		<input type="hidden" name="slug" value="<?php echo esc_attr( $slug ); ?>" />
		<?php wp_nonce_field( 'geshmak_typefaces_' . $do . '_' . $slug, '_wpnonce', false ); ?>
		<button type="submit" class="<?php echo esc_attr( $class ); ?>"><?php echo esc_html( $label ); ?><?php if ( '' !== $about ) : ?><span class="screen-reader-text">: <?php echo esc_html( $about ); ?></span><?php endif; ?></button>
	</form>
	<?php
}

/**
 * Run one action, then return to the Typefaces screen with a message.
 *
 * @return void
 */
function geshmak_typefaces_handle_action() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to manage typefaces.', 'geshmak-typefaces' ), '', array( 'response' => 403 ) );
	}
	$do   = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
	$slug = isset( $_POST['slug'] ) ? sanitize_key( wp_unslash( $_POST['slug'] ) ) : '';
	check_admin_referer( 'geshmak_typefaces_' . $do . '_' . $slug );

	$record    = geshmak_typefaces_catalogue_record();
	$installed = geshmak_typefaces_installed();
	$name      = $slug;
	if ( isset( $installed[ $slug ] ) ) {
		$name = $installed[ $slug ]['name'];
	} elseif ( isset( $record['typefaces'][ $slug ] ) ) {
		$name = $record['typefaces'][ $slug ]['name'];
	}

	$result  = true;
	$message = '';
	switch ( $do ) {
		case 'check':
			$result  = geshmak_typefaces_refresh_catalogue();
			$message = __( 'Checked for updates.', 'geshmak-typefaces' );
			break;
		case 'install':
			$updating = isset( $installed[ $slug ] );
			$result   = geshmak_typefaces_install( $slug );
			$installed = geshmak_typefaces_installed();
			$version  = isset( $installed[ $slug ] ) ? $installed[ $slug ]['version'] : '';
			$message  = $updating
				/* translators: 1: typeface name, 2: version. */
				? sprintf( __( '%1$s is now version %2$s. Pages saved in a cache keep the earlier version until the cache is cleared or expires.', 'geshmak-typefaces' ), $name, $version )
				/* translators: %s: typeface name. */
				: sprintf( __( '%s is installed. In Elementor, look under “Goldstein Press Foundry” in the font menu.', 'geshmak-typefaces' ), $name );
			break;
		case 'back':
			$result    = geshmak_typefaces_go_back( $slug );
			$installed = geshmak_typefaces_installed();
			$version   = isset( $installed[ $slug ] ) ? $installed[ $slug ]['version'] : '';
			/* translators: 1: typeface name, 2: version. */
			$message = sprintf( __( '%1$s is back to version %2$s.', 'geshmak-typefaces' ), $name, $version );
			break;
		case 'remove':
			$result = geshmak_typefaces_remove( $slug );
			/* translators: %s: typeface name. */
			$message = sprintf( __( '%s is removed.', 'geshmak-typefaces' ), $name );
			break;
		case 'auto-on':
		case 'auto-off':
			geshmak_typefaces_set_auto( $slug, 'auto-on' === $do );
			$message = 'auto-on' === $do
				/* translators: %s: typeface name. */
				? sprintf( __( '%s will update automatically, except when a new version can move line breaks.', 'geshmak-typefaces' ), $name )
				/* translators: %s: typeface name. */
				: sprintf( __( '%s will wait for you to update it.', 'geshmak-typefaces' ), $name );
			break;
		default:
			$result = new WP_Error( 'geshmak_typefaces_action', __( 'Unknown action.', 'geshmak-typefaces' ) );
	}

	set_transient(
		'geshmak_typefaces_message_' . get_current_user_id(),
		array(
			'error' => is_wp_error( $result ),
			'text'  => is_wp_error( $result ) ? $result->get_error_message() : $message,
		),
		MINUTE_IN_SECONDS
	);
	wp_safe_redirect( admin_url( 'admin.php?page=geshmak-typefaces' ) );
	exit;
}

/**
 * "Check for updates" on Geshmak > Updates checks typefaces as well as plugins.
 *
 * Runs just before the shared handler, which checks the plugins and then redirects.
 *
 * @return void
 */
function geshmak_typefaces_check_with_plugins() {
	if ( ! current_user_can( 'update_plugins' ) ) {
		return; // The shared handler explains.
	}
	check_admin_referer( 'geshmak_updates_check_all' );
	geshmak_typefaces_refresh_catalogue();
}
