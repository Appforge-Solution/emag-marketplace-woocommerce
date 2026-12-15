---
name: emag-marketplace-woocommerce
description: Install, configure, and extend the open-source Marketplace Connector for eMAG and WooCommerce (emag-marketplace-woocommerce) covering eMAG RO/BG/HU and Fashion Days RO/BG API v4.5.1, HPOS orders, AWB labels, RMA returns, and Action Scheduler sync.
---

# eMAG Marketplace WooCommerce Connector

Configure or extend `Appforge-Solution/emag-marketplace-woocommerce` (GPL-2.0-or-later, PHP 8.2+, WordPress 6.5+, WooCommerce 9.0+ with HPOS).

## Prerequisites & Security Setup

1. Require PHP 8.2+, `ext-openssl`, WordPress 6.5+, WooCommerce 9.0+.
2. Request API access from eMAG / Fashion Days Marketplace and allowlist the store server's outbound IP address.
3. Before saving any seller credentials, generate a 64-character hex encryption key **once** from the terminal:
   ```sh
   php -r 'echo bin2hex(random_bytes(32)), "\n";'
   ```
   Then persist that static hexadecimal string in `wp-config.php` (never call `random_bytes()` inside `wp-config.php`, or every request generates a different key and stored credentials cannot be decrypted):
   ```php
   define( 'EMAG_WC_ENCRYPTION_KEY', 'paste-your-64-char-hex-key-here' );
   ```
   Never rotate `EMAG_WC_ENCRYPTION_KEY` without re-entering credentials, or stored passwords become unreadable.
4. Build a clean runtime ZIP with `bash bin/build-dist.sh` (`dist/emag-marketplace-woocommerce-<version>.zip`) or upload via **Plugins -> Add Plugin -> Upload Plugin**. Composer is dev-only.

## Seller Account Onboarding

1. Navigate to **eMAG Marketplace -> Accounts**, select the platform (`emag_ro`, `emag_bg`, `emag_hu`, `fd_ro`, `fd_bg`), enter the API username and password, and save with sync disabled.
2. Click **Test connection** before enabling automated sync.
3. Sync reference data (VAT rates, handling times, categories) and map WooCommerce categories to approved marketplace categories.
4. Set per-product fields in the **eMAG** product tab: brand, part number / SKU, EAN barcode, warranty (when category mandates it), min/max ex-VAT price bounds, and stock management.

## Architecture & API v4.5.1 Boundaries

- **Namespace:** `AppForge\EmagWooCommerce\` mapped to `src/` via built-in PSR-4 autoloader in `emag-woocommerce.php`.
- **Rate limits:** Shared per-account WordPress transient windows (orders: 12/s & 720/min; other routes: 3/s & 180/min; EAN lookup: 5/s, 200/min, 5,000/day). Never auto-replay ambiguous write failures.
- **Orders & Callbacks:** Action Scheduler polls orders, returns, invoices, and validation results. Optional push callbacks listen at `/wp-json/emag/v1/callback/{order.new|order.updated|order.canceled}` authenticated via `X-Emag-Secret` (preferred) or `token` parameter against the `emag_wc_callback_secret` option (read via `wp option get emag_wc_callback_secret`).
- **Shipping Labels (AWB):** Generated from the WooCommerce order editor; PDF bytes are streamed and ZPL labels are base64-decoded.
- **Returns (RMA):** Finalized monetary returns record local WooCommerce refunds without triggering payment gateway refunds; reconcile amounts manually against seller portal statements.

## Development & Verification Commands

```sh
composer install
composer test          # PHPUnit unit suite
composer stan          # PHPStan + WordPress & WooCommerce stubs
composer cs            # WordPress Coding Standards (WPCS) + PHPCompatibility
bash bin/build-dist.sh # Creates runtime-only installable ZIP
```

Full API coverage details live in `docs/API.md` and `llms.txt`.
