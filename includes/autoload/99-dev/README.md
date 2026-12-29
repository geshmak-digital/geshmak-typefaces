# includes/autoload/99-dev/

Development-only utilities. **Remove or disable all files here before going to production.**

Use this folder for:

- Debug output and logging helpers
- Test data generators or seed scripts
- Temporary diagnostic hooks (e.g. dumping query vars, checking option values)
- Anything that should never run on a live site

## Conventions

- Wrap everything in a check so it only runs in a development environment:

```php
if ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG ) {
    return;
}
```

- Never commit sensitive data or credentials in dev files.
- Each file must begin with:

```php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
```
