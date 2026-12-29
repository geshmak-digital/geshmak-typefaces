# CLAUDE.md — Geshmak Plugin: Typefaces

> This file is read automatically by Claude Code at the start of every session in this repository.

---

## This Plugin

- **Display name:** Geshmak Typefaces
- **Slug:** `geshmak-typefaces`
- **Main file:** `geshmak-typefaces.php`
- **GitHub repo:** https://github.com/geshmak-digital/geshmak-typefaces/
- **Local path:** `C:\Users\tomas\OneDrive\Documents\GitHub\geshmak-typefaces\`

**What it does:** offers the typefaces in the catalogue at https://github.com/Goldstein-Press/gpf-catalogue, copies the chosen ones to `uploads/geshmak-typefaces/<typeface>/<version>/`, and adds them to Elementor's font menu.

**Rules particular to this plugin**

- This is a PUBLIC repository. Never commit a key, and do not call `setAuthentication()`.
- The family names in the catalogue (`GPF Goldstein Slab`) are saved in Elementor pages. Never change one.
- Font updates wait for a click by default, because a new version can move line breaks. Automatic updates skip versions whose `spacing` value differs from the installed one.
- Never clear the site's page cache. Keep the previous version's files so that cached pages still work.
- All downloads go through `geshmak_typefaces_download()`. Paid typefaces will need a key, and that is the only place to add it.

---

## Geshmak Plugin Conventions

All work in this repo must follow Geshmak plugin conventions.

### Brand name

Write "Geshmak", never "Geshmak!", in everything a plugin contains: plugin names and labels, menus, admin text, comments, readme and changelog. The exclamation mark is for marketing only. No symbol between "Geshmak" and a plugin's name (`Geshmak Luach`, not `Geshmak - Luach`).

### Activation hooks are never the only setup

A site can get a plugin by installing its version 0.0.0 installer stub and then updating it to the real plugin. The plugin stays active through that update, so `register_activation_hook()` callbacks never run there (nor after any normal update). Anything an activation hook sets up – default options, cron events, tables, mu-plugin loaders – must also be set up, or checked and repaired, on a normal hook such as `init` or `admin_init`, or read with a `get_option()` default. Treat the activation hook as a shortcut, not the only path.

### File header — every PHP file

```php
<?php
/** בס״ד
 * [SHORT DESCRIPTION IN CAPS]
 *
 * DEVELOPED BY TOM KRIHA GOLDSTEIN // GESHMAK // https://geshmak.com.au/
 */
```

`בס״ד` must be on the first comment line of every file. Non-negotiable.

### Security guard — every PHP file

```php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
```

Place immediately after the file header, before any executable code.

### Naming

| Thing | Pattern |
|---|---|
| PHP constants | `GESHMAK_TYPEFACES_[KEY]` |
| All functions / methods | `geshmak_` prefix |
| Legacy prefixes `kd_`, `ts_`, `keshet_` | **Rename to `geshmak_` immediately** — update all call sites |

### Autoload structure

Files in `includes/autoload/` are loaded recursively in natural sort order. Add new modules to the correct subfolder — do not touch the main plugin file.

| Folder | Purpose |
|---|---|
| `10-core/` | Helpers, utilities, base classes, CPT registration |
| `20-features/admin/` | WP admin panel features |
| `20-features/frontend/` | Public-facing features |
| `20-features/shortcodes/` | Shortcode definitions |
| `30-integrations/` | Third-party integrations (ACF, Elementor, WooCommerce…) |
| `40-boot/` | Final bootstrap hooks — runs after all other folders |
| `99-dev/` | Dev/debug only — **must be removed before production** |

### Integration files (30-integrations/)

Always check for the third-party plugin's existence before registering hooks:

```php
if ( ! class_exists( 'ACF' ) ) {
    return;
}
```

### Shortcode files (20-features/shortcodes/)

Wrap function definitions in `if ( ! function_exists( ... ) )`.

### Dev files (99-dev/)

Wrap all code in:

```php
if ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG ) {
    return;
}
```

### Code style

- Indentation: **tabs**
- Docblocks on all non-trivial functions (`@param`, `@return`)
- Section separators: `// ---------------------------------------------------------------------------`
- Always escape output: `esc_html`, `esc_url`, `esc_attr`, `wp_kses_post`
- Always sanitize input: `absint`, `sanitize_text_field`, `wp_unslash`
- Use `wp_nonce_field` / `check_admin_referer` on all admin forms and actions
- Use `wp_safe_redirect` not `wp_redirect`

---

## Plugin Update Checker

PUC v6p0 is included at `includes/plugin-update-checker/`. Main file setup:

```php
require __DIR__ . '/includes/plugin-update-checker/plugin-update-checker.php';
use YahnisElsts\PluginUpdateChecker\v6\PucFactory;

$myUpdateChecker = PucFactory::buildUpdateChecker(
    'https://github.com/geshmak-digital/geshmak-typefaces/',
    __FILE__,
    'geshmak-typefaces'
);
$myUpdateChecker->setBranch( 'main' );

// No update check on admin AJAX requests (Heartbeat, editor saves): the check calls
// GitHub and would hold a PHP worker while it waits. Cron, wp-admin pages and update
// runs still check as before.
$myUpdateChecker->addFilter(
	'check_now',
	static function ( $check_now ) {
		return ( wp_doing_ajax() && doing_action( 'admin_init' ) ) ? false : $check_now;
	}
);

// Prefer the site-configured token (wp_options, survives updates), fall back
// to the shared default only until this site has been given its own key.
$geshmak_github_pat = get_option( 'geshmak_github_pat' );
if ( $geshmak_github_pat ) {
	$myUpdateChecker->setAuthentication( $geshmak_github_pat );
}
```

Never hardcode a bare `setAuthentication()` call with no fallback logic — the token must be readable from `wp_options` (`geshmak_github_pat`), because a per-site key living only in this file would be wiped out by the plugin's own next auto-update. The "Geshmak" settings page that provides this option is a required include: `includes/autoload/20-features/admin/geshmak-updates-settings-page.php`, copied verbatim (its functions use the shared `geshmak_updates_` namespace, not this plugin's prefix, so it can be deduplicated across multiple active Geshmak plugins on one site).

Also register this plugin right after the `setAuthentication()` call, so the "Geshmak" > Updates page's "Test PAT" button can check this repo too:

```php
$GLOBALS['geshmak_update_sources']['geshmak-typefaces'] = array(
    'label' => 'Geshmak Typefaces',
    'repo'  => 'geshmak-digital/geshmak-typefaces',
);
```

---

## Admin menu design (plugins with several admin screens)

Everything hangs off the shared top-level **Geshmak** menu (`GESHMAK_UPDATES_SETTINGS_SLUG`, default `geshmak-updates`), registered at `admin_menu` priority 20. WordPress has no third menu level, so a plugin with several screens uses ONE heading plus indented siblings, never several loose top-level-looking entries:

```
Geshmak
  Payments                    <- bold heading; clicking it redirects to Settings
    Settings                  <- real settings page (the stable page slug)
    Payments records          <- list screen (e.g. CPT edit.php?post_type=…)
    Recurring payments records
```

- **Heading:** `add_submenu_page( $parent, …, '<span class="…-menu-heading">Name</span>', 'manage_options', '{plugin}-menu', '__return_null' )`, plus an `admin_init` handler that sees `?page={plugin}-menu` and `wp_safe_redirect()`s to the Settings page (check the capability first).
- **Children:** `add_submenu_page` with the label wrapped in `<span class="…-menu-child">` (escape the label with `esc_html`). Keep the real settings page on its ORIGINAL slug so bookmarks, the Plugins-screen "Settings" link and any `admin_url()` references keep working.
- **Styling:** a tiny stylesheet enqueued on EVERY admin screen (the sidebar is global): heading `font-weight: 600`; child `display: inline-block; padding-left: 12px`. No arrow or other glyph before children (it looked like a carriage-return icon).
- **Highlighting:** for a CPT screen hooked off `edit.php`, filter `parent_file` to return the Geshmak parent and set `$submenu_file` to the CPT entry; a custom `?page=` screen registered under the parent highlights itself.
- **Section strip:** also print a row of links (Settings | each records screen) at the top of every one of those screens (`in_admin_header` for CPT screens, inside `.wrap` for page screens), with `aria-current="page"` on the current one. This covers users who miss the sidebar. Use a distinct class from any settings `nav-tab` markup so settings-tab JS does not grab it.
- **Naming:** list screens are called "… records" (e.g. "Payments records"), the settings screen's first tab is named after the service it connects to.
- **Exports:** a records screen gets a collapsible "Download records" panel (CSV with UTF-8 BOM + JSON, all or `<input type="date">` range, `admin_post_` handler, `manage_options` + nonce, batched `WP_Query`, escape cells starting `= + - @`). Reference implementation: `geshmak-payments` → `includes/autoload/20-features/admin/geshmak-payway-export.php` and `geshmak-payway-admin-menu.php`.

---

## Stack

- WordPress 6.0+, PHP 7.4+
- Hosting: WPMU DEV
- Page builder: Elementor Pro
- Design system: Elementor Atomic (check for atomic CSS compatibility on all new code)
- Reference plugins:
  - `geshmak-plugin-template` — canonical scaffold
  - `geshmak-wordpress-essentials` — most complete module examples

---

## Common Tasks

**Add a module:** create `geshmak-[description].php` in the correct `includes/autoload/` subfolder. No changes to the main plugin file needed.

**Review/audit:** check every file for `בס״ד` header, ABSPATH guard, legacy prefixes, missing sanitization, missing nonces, unguarded third-party hooks, and any `99-dev/` files left in production.

**Debug:** confirm `WP_DEBUG` and `WP_DEBUG_LOG` are on in `wp-config.php`. Check autoload folder assignment if a function is undefined at runtime.
