<?php
/** בס״ד
 * GESHMAK UPDATES SETTINGS PAGE
 *
 * Registers the shared top-level "Geshmak" admin menu (branded icon, generic —
 * not update-specific) and, under it, the "Updates" screen for entering the
 * GitHub Personal Access Token (PAT) that authenticates this site's Geshmak
 * plugin auto-updaters. Stored in wp_options — the one place an auto-update
 * itself never overwrites.
 *
 * Identical in every Geshmak plugin on purpose: every function/constant below
 * uses the shared `geshmak_updates_` namespace (not this plugin's own prefix),
 * and every registration is function_exists()-guarded. When several Geshmak
 * plugins are active on one site, only the first-loaded one registers the menu —
 * the rest silently read/write the same `geshmak_github_pat` option, so the
 * token only needs entering once per site regardless of how many Geshmak
 * plugins run there.
 *
 * REGISTERING A PLUGIN FOR THE "TEST CONNECTION" BUTTON
 * Each plugin adds itself to a plain global array — not a function call, so it
 * works regardless of which Geshmak plugin (and therefore which copy of this
 * file) loads first — right after its own PUC setAuthentication() call:
 *
 *   $GLOBALS['geshmak_update_sources']['geshmak-my-plugin'] = array(
 *       'label' => 'Geshmak My Plugin',
 *       'repo'  => 'geshmak-digital/geshmak-my-plugin',   // GitHub owner/name
 *       // 'public' => true,   // only for repos with no setAuthentication() call
 *   );
 *
 * The test button reads $GLOBALS['geshmak_update_sources'] at click time (well
 * after every plugin has loaded), so there's no load-order dependency.
 *
 * ADDING A PER-PLUGIN SETTINGS PAGE UNDER "GESHMAK"
 * Any plugin can hang its own settings screen off this same top-level menu —
 * no dependency on this file's load order — by calling, on its own admin_menu
 * hook:
 *
 *   add_submenu_page(
 *       GESHMAK_UPDATES_SETTINGS_SLUG,   // shared parent slug — always 'geshmak-updates'
 *       'My Plugin Settings',            // page title
 *       'My Plugin',                     // menu label
 *       'manage_options',
 *       'geshmak-my-plugin',             // this plugin's OWN unique slug
 *       'my_plugin_render_settings_page'
 *   );
 *
 * Just give it its own unique page slug (last one wins if two plugins clash) —
 * do not reuse GESHMAK_UPDATES_SETTINGS_SLUG as the child slug except in the
 * one relabelling call below, which intentionally matches the parent slug.
 *
 * DEVELOPED BY TOM KRIHA GOLDSTEIN // GESHMAK // https://geshmak.com.au/
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'GESHMAK_UPDATES_OPTION' ) ) {
	define( 'GESHMAK_UPDATES_OPTION', 'geshmak_github_pat' );
}
if ( ! defined( 'GESHMAK_UPDATES_SETTINGS_GROUP' ) ) {
	define( 'GESHMAK_UPDATES_SETTINGS_GROUP', 'geshmak_updates_settings_group' );
}
if ( ! defined( 'GESHMAK_UPDATES_SETTINGS_SLUG' ) ) {
	define( 'GESHMAK_UPDATES_SETTINGS_SLUG', 'geshmak-updates' );
}

// Mono "G!" mark, base64-encoded so the icon needs no external asset file.
// WordPress recolors single-shape SVG data URIs to match the admin colour
// scheme, so the source fill doesn't matter.
if ( ! defined( 'GESHMAK_MENU_ICON' ) ) {
	define(
		'GESHMAK_MENU_ICON',
		'data:image/svg+xml;base64,PD94bWwgdmVyc2lvbj0iMS4wIiBlbmNvZGluZz0iVVRGLTgiIHN0YW5kYWxvbmU9Im5vIj8+CjwhRE9DVFlQRSBzdmcgUFVCTElDICItLy9XM0MvL0RURCBTVkcgMS4xLy9FTiIgImh0dHA6Ly93d3cudzMub3JnL0dyYXBoaWNzL1NWRy8xLjEvRFREL3N2ZzExLmR0ZCI+Cjxzdmcgd2lkdGg9IjEwMCUiIGhlaWdodD0iMTAwJSIgdmlld0JveD0iMCAwIDE3NjUgMTIyMyIgdmVyc2lvbj0iMS4xIiB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHhtbG5zOnhsaW5rPSJodHRwOi8vd3d3LnczLm9yZy8xOTk5L3hsaW5rIiB4bWw6c3BhY2U9InByZXNlcnZlIiB4bWxuczpzZXJpZj0iaHR0cDovL3d3dy5zZXJpZi5jb20vIiBzdHlsZT0iZmlsbC1ydWxlOmV2ZW5vZGQ7Y2xpcC1ydWxlOmV2ZW5vZGQ7c3Ryb2tlLWxpbmVqb2luOnJvdW5kO3N0cm9rZS1taXRlcmxpbWl0OjI7Ij4KICAgIDxnIHRyYW5zZm9ybT0ibWF0cml4KDEsMCwwLDEsMC4wMDA3NzUsLTAuMDAwOTcxKSI+CiAgICAgICAgPGcgdHJhbnNmb3JtPSJtYXRyaXgoMSwwLDAsMSwtMzE3Ljg5MDU3MSwtNTg4LjU1NjMxMSkiPgogICAgICAgICAgICA8ZyB0cmFuc2Zvcm09Im1hdHJpeCg0LjM1MDU3NSwwLDAsNC4zNTA1NzUsLTUyMy40Mjg3NDgsNTg1LjU4MTQ4OSkiPgogICAgICAgICAgICAgICAgPHBhdGggZD0iTTQxOSwyNjEuNTMyTDQzNi45ODksMTQ3LjIyM0wzNjIuNDA4LDE0Ny4yMjNMMzUyLjY2MywyMDkuODEyQzM0Ni4yOTIsMjEwLjU2MiAzMzkuMTcxLDIxMC45MzYgMzMyLjA1LDIxMC45MzZDMjkyLjMyNCwyMTAuOTM2IDI3Mi44MzUsMTgzLjIwMyAyNzIuODM1LDE1MS43MjFDMjcyLjgzNSwxMTEuNjE5IDMwNC42OTEsNzIuMjY3IDM1Ny45MSw3Mi4yNjdDMzk1LjAxNCw3Mi4yNjcgNDE5Ljc0OSw4Mi4wMTEgNDM1Ljg2NSw4OS41MDdMNDQ3LjEwOCwxOC4yOTlDNDI3LjYyLDguNTU0IDQwMC4yNjEsMC42ODQgMzYxLjI4MywwLjY4NEMyNjcuOTYzLDAuNjg0IDE5My4zODEsNzQuNTE2IDE5My4zODEsMTYwLjcxNkMxOTMuMzgxLDIyOC45MjYgMjQwLjYwNCwyODEuNzcgMzIwLjgwNywyODEuNzdDMzU0LjE2MywyODEuNzcgMzkwLjg5MSwyNzQuMjc1IDQxOSwyNjEuNTMyWiIgc3R5bGU9ImZpbGwtcnVsZTpub256ZXJvOyIvPgogICAgICAgICAgICAgICAgPHBhdGggZD0iTTUwMS40NTIsMTg5LjU3NEw1NjIuMTY2LDE4OS41NzRMNTk4Ljg5NSw2LjMwNkw1MjIuNDQsNi4zMDZMNTAxLjQ1MiwxODkuNTc0Wk00ODIuMzM4LDI0OS41MzlDNDgyLjMzOCwyNjkuNDAyIDQ5NS4wODEsMjgxLjc3IDUxNy4xOTMsMjgxLjc3QzU0NC45MjcsMjgxLjc3IDU2NC4wNCwyNjQuMTU1IDU2NC4wNCwyMzYuNzk2QzU2NC4wNCwyMTYuOTMzIDU1MS4yOTgsMjA0LjU2NSA1MjkuMTg2LDIwNC41NjVDNTAxLjQ1MiwyMDQuNTY1IDQ4Mi4zMzgsMjIyLjE4IDQ4Mi4zMzgsMjQ5LjUzOVoiIHN0eWxlPSJmaWxsLXJ1bGU6bm9uemVybzsiLz4KICAgICAgICAgICAgPC9nPgogICAgICAgIDwvZz4KICAgIDwvZz4KPC9zdmc+Cg=='
	);
}

// ---------------------------------------------------------------------------
// MENU
// ---------------------------------------------------------------------------

if ( ! function_exists( 'geshmak_updates_register_menu' ) ) {

	add_action( 'admin_menu', 'geshmak_updates_register_menu' );

	/**
	 * Register the shared top-level "Geshmak" menu, with "Updates" as its
	 * first submenu item. Other plugins add sibling submenu items under the
	 * same GESHMAK_UPDATES_SETTINGS_SLUG parent — see the file header.
	 *
	 * @return void
	 */
	function geshmak_updates_register_menu() {
		add_menu_page(
			__( 'Geshmak', 'geshmak-updates' ),
			__( 'Geshmak', 'geshmak-updates' ),
			'manage_options',
			GESHMAK_UPDATES_SETTINGS_SLUG,
			'geshmak_updates_render_settings_page',
			GESHMAK_MENU_ICON,
			80
		);

		// Relabel the auto-added first submenu item (else it repeats "Geshmak").
		// Slug MUST match the parent slug here — that's what overwrites the
		// default entry instead of creating a duplicate.
		add_submenu_page(
			GESHMAK_UPDATES_SETTINGS_SLUG,
			__( 'Geshmak Updates', 'geshmak-updates' ),
			__( 'Updates', 'geshmak-updates' ),
			'manage_options',
			GESHMAK_UPDATES_SETTINGS_SLUG,
			'geshmak_updates_render_settings_page'
		);
	}
}

// ---------------------------------------------------------------------------
// SETTINGS REGISTRATION
// ---------------------------------------------------------------------------

if ( ! function_exists( 'geshmak_updates_register_settings' ) ) {

	add_action( 'admin_init', 'geshmak_updates_register_settings' );

	/**
	 * Register the option, section and field.
	 *
	 * @return void
	 */
	function geshmak_updates_register_settings() {

		register_setting(
			GESHMAK_UPDATES_SETTINGS_GROUP,
			GESHMAK_UPDATES_OPTION,
			array(
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
				'default'           => '',
			)
		);

		add_settings_section(
			'geshmak_updates_main',
			__( 'GitHub access', 'geshmak-updates' ),
			'geshmak_updates_section_main',
			GESHMAK_UPDATES_SETTINGS_SLUG
		);

		add_settings_field(
			'geshmak_github_pat',
			__( 'GitHub Personal Access Token', 'geshmak-updates' ),
			'geshmak_updates_field_pat',
			GESHMAK_UPDATES_SETTINGS_SLUG,
			'geshmak_updates_main'
		);
	}
}

// ---------------------------------------------------------------------------
// FIELD RENDERERS
// ---------------------------------------------------------------------------

if ( ! function_exists( 'geshmak_updates_section_main' ) ) {
	/**
	 * Intro copy for the settings section.
	 *
	 * @return void
	 */
	function geshmak_updates_section_main() {
		echo '<p>' . esc_html__( 'Used to check for and download updates to Geshmak plugins on this site from their private GitHub repositories. One token here covers every Geshmak plugin installed on this site.', 'geshmak-updates' ) . '</p>';
	}
}

if ( ! function_exists( 'geshmak_updates_field_pat' ) ) {
	/**
	 * Render the PAT field.
	 *
	 * @return void
	 */
	function geshmak_updates_field_pat() {
		$val = get_option( GESHMAK_UPDATES_OPTION, '' );
		printf(
			'<input type="password" autocomplete="off" name="%1$s" value="%2$s" class="regular-text" placeholder="github_pat_..." />',
			esc_attr( GESHMAK_UPDATES_OPTION ),
			esc_attr( $val )
		);
		echo '<p class="description">' . esc_html__( 'Leave blank to keep using the plugin\'s built-in default token.', 'geshmak-updates' ) . '</p>';
	}
}

// ---------------------------------------------------------------------------
// PAGE RENDER
// ---------------------------------------------------------------------------

if ( ! function_exists( 'geshmak_updates_render_settings_page' ) ) {
	/**
	 * Render the settings page.
	 *
	 * @return void
	 */
	function geshmak_updates_render_settings_page() {

		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Geshmak Updates', 'geshmak-updates' ); ?></h1>
			<form action="options.php" method="post">
				<?php
				settings_fields( GESHMAK_UPDATES_SETTINGS_GROUP );
				do_settings_sections( GESHMAK_UPDATES_SETTINGS_SLUG );
				submit_button();
				?>
			</form>

			<hr />

			<h2><?php echo esc_html__( 'Test connection', 'geshmak-updates' ); ?></h2>
			<p class="description"><?php echo esc_html__( 'Checks the token above against every active Geshmak plugin\'s GitHub repository (public repos are checked too, without the token).', 'geshmak-updates' ); ?></p>
			<p>
				<button type="button" id="geshmak-updates-test-btn" class="button button-secondary">
					<?php echo esc_html__( 'Test PAT for all Geshmak plugins', 'geshmak-updates' ); ?>
				</button>
			</p>
			<ul id="geshmak-updates-test-results" style="list-style:none;margin:0;padding:0;"></ul>
		</div>
		<script>
		( function() {
			var btn        = document.getElementById( 'geshmak-updates-test-btn' );
			var list       = document.getElementById( 'geshmak-updates-test-results' );
			var nonce      = <?php echo wp_json_encode( wp_create_nonce( 'geshmak_updates_test_sources' ) ); ?>;
			var ajaxUrl    = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;
			var labelIdle  = <?php echo wp_json_encode( __( 'Test PAT for all Geshmak plugins', 'geshmak-updates' ) ); ?>;
			var labelBusy  = <?php echo wp_json_encode( __( 'Testing…', 'geshmak-updates' ) ); ?>;
			var labelFail  = <?php echo wp_json_encode( __( 'Request failed.', 'geshmak-updates' ) ); ?>;

			if ( ! btn || ! list ) {
				return;
			}

			function addRow( text, ok ) {
				var li  = document.createElement( 'li' );
				var dot = document.createElement( 'span' );

				li.style.margin = '6px 0';
				dot.style.cssText = 'display:inline-block;width:10px;height:10px;border-radius:50%;margin-right:8px;background:' + ( ok ? '#46b450' : '#dc3232' );

				li.appendChild( dot );
				li.appendChild( document.createTextNode( text ) );
				list.appendChild( li );
			}

			btn.addEventListener( 'click', function() {
				btn.disabled = true;
				btn.textContent = labelBusy;
				list.innerHTML = '';

				var body = new URLSearchParams();
				body.set( 'action', 'geshmak_updates_test_sources' );
				body.set( 'nonce', nonce );

				fetch( ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
					.then( function( r ) { return r.json(); } )
					.then( function( data ) {
						btn.disabled = false;
						btn.textContent = labelIdle;

						if ( ! data.success ) {
							addRow( ( data.data && data.data.message ) ? data.data.message : labelFail, false );
							return;
						}

						data.data.results.forEach( function( row ) {
							addRow( row.label + ' — ' + row.message, row.ok );
						} );
					} )
					.catch( function() {
						btn.disabled = false;
						btn.textContent = labelIdle;
						addRow( labelFail, false );
					} );
			} );
		} )();
		</script>
		<?php
	}
}

// ---------------------------------------------------------------------------
// TEST CONNECTION (AJAX)
// ---------------------------------------------------------------------------

if ( ! function_exists( 'geshmak_updates_ajax_test_sources' ) ) {

	add_action( 'wp_ajax_geshmak_updates_test_sources', 'geshmak_updates_ajax_test_sources' );

	/**
	 * AJAX handler: test the configured PAT (or plain public access) against
	 * every Geshmak plugin that registered itself in $GLOBALS['geshmak_update_sources'].
	 *
	 * @return void
	 */
	function geshmak_updates_ajax_test_sources() {

		check_ajax_referer( 'geshmak_updates_test_sources', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Not allowed.', 'geshmak-updates' ) ), 403 );
		}

		$sources = ( isset( $GLOBALS['geshmak_update_sources'] ) && is_array( $GLOBALS['geshmak_update_sources'] ) )
			? $GLOBALS['geshmak_update_sources']
			: array();

		if ( empty( $sources ) ) {
			wp_send_json_error( array( 'message' => __( 'No Geshmak plugins registered themselves for testing.', 'geshmak-updates' ) ) );
		}

		ksort( $sources );

		$pat     = get_option( GESHMAK_UPDATES_OPTION, '' );
		$results = array();

		foreach ( $sources as $slug => $source ) {
			$results[] = array_merge( array( 'slug' => $slug ), geshmak_updates_test_source( $source, $pat ) );
		}

		wp_send_json_success( array( 'results' => $results ) );
	}
}

if ( ! function_exists( 'geshmak_updates_test_source' ) ) {
	/**
	 * Test whether one registered plugin's GitHub repo is reachable.
	 *
	 * @param array  $source { label: string, repo: 'owner/name', public?: bool }
	 * @param string $pat
	 * @return array { label: string, ok: bool, message: string }
	 */
	function geshmak_updates_test_source( $source, $pat ) {

		$label  = isset( $source['label'] ) ? $source['label'] : ( isset( $source['repo'] ) ? $source['repo'] : '?' );
		$repo   = isset( $source['repo'] ) ? $source['repo'] : '';
		$public = ! empty( $source['public'] );

		if ( '' === $repo || false === strpos( $repo, '/' ) ) {
			return array(
				'label'   => $label,
				'ok'      => false,
				'message' => __( 'No repository configured.', 'geshmak-updates' ),
			);
		}

		if ( ! $public && '' === $pat ) {
			return array(
				'label'   => $label,
				'ok'      => false,
				'message' => __( 'No token configured — enter and save one above first.', 'geshmak-updates' ),
			);
		}

		list( $owner, $name ) = explode( '/', $repo, 2 );

		$args = array(
			'timeout' => 10,
			'headers' => array( 'Accept' => 'application/vnd.github+json' ),
		);

		if ( ! $public ) {
			$args['headers']['Authorization'] = 'Basic ' . base64_encode( $owner . ':' . $pat );
		}

		$url      = 'https://api.github.com/repos/' . rawurlencode( $owner ) . '/' . rawurlencode( $name );
		$response = wp_remote_get( $url, $args );

		if ( is_wp_error( $response ) ) {
			return array( 'label' => $label, 'ok' => false, 'message' => $response->get_error_message() );
		}

		$code = wp_remote_retrieve_response_code( $response );

		if ( 200 === $code ) {
			return array( 'label' => $label, 'ok' => true, 'message' => __( 'OK', 'geshmak-updates' ) );
		}

		if ( 404 === $code ) {
			return array(
				'label'   => $label,
				'ok'      => false,
				'message' => $public
					? __( 'Repository not found.', 'geshmak-updates' )
					: __( 'Token has no access to this repository — check repository access + "Contents: Read-only" permission.', 'geshmak-updates' ),
			);
		}

		if ( 401 === $code ) {
			return array( 'label' => $label, 'ok' => false, 'message' => __( 'Token is invalid or expired.', 'geshmak-updates' ) );
		}

		if ( 403 === $code ) {
			$remaining = wp_remote_retrieve_header( $response, 'x-ratelimit-remaining' );
			$message   = ( '0' === $remaining )
				? __( 'GitHub API rate limit exceeded — try again shortly.', 'geshmak-updates' )
				: __( 'Forbidden.', 'geshmak-updates' );
			return array( 'label' => $label, 'ok' => false, 'message' => $message );
		}

		return array(
			'label'   => $label,
			'ok'      => false,
			/* translators: %d: HTTP status code. */
			'message' => sprintf( __( 'Unexpected response (HTTP %d).', 'geshmak-updates' ), $code ),
		);
	}
}
