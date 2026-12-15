# Development

Use PHP 8.2–8.5 with Composer 2. Install the locked development dependencies and run the checks from the plugin root.

```sh
composer install
find src tests bin -name '*.php' -print0 | xargs -0 -n1 php -l
php -l emag-woocommerce.php
php -l uninstall.php
composer test
composer stan
composer cs
```

The integration suite requires a **disposable** WordPress test database. Configure the WordPress PHPUnit test library through `WP_TESTS_DIR` or set `WP_PHPUNIT__TESTS_CONFIG` to an isolated wp-tests-config.php for the Composer library. Set `WC_PLUGIN_PATH` to WooCommerce's entry point. Run `composer test:int`. The suite reinstalls test tables and exercises real WooCommerce storage with intercepted marketplace traffic.

The optional read-only live check uses `EMAG_API_USER`, `EMAG_API_PASS` and `EMAG_PLATFORM` from the process environment. Run `php bin/emag-sandbox-smoke.php` only with an authorized account and an allowlisted server. It uses the actual platform selected. Never put credentials or customer payloads in fixtures or logs.

## Packaging

Regenerate the translation template with `php bin/build-pot.php > languages/emag-marketplace-woocommerce.pot`. Merge the updated template into each PO catalog with gettext, review translations and compile with msgfmt.

Run `bash bin/build-dist.sh` to create the installable ZIP in dist. The build copies only runtime files and removes the duplicate WordPress compatibility field from the PHP header for Plugin Check. The packaged readme is authoritative. Install the ZIP on a disposable site and run `wp plugin check emag-marketplace-woocommerce`.

Before a directory submission, confirm the WordPress.org contributor account and slug. Plugin Check flags the requested slug because WooCommerce is a protected name. A slug change must also update the translation domain, catalogs, packaging and documentation.
