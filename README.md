# Marketplace Connector for eMAG and WooCommerce

[![CI](https://github.com/Appforge-Solution/emag-marketplace-woocommerce/actions/workflows/ci.yml/badge.svg)](https://github.com/Appforge-Solution/emag-marketplace-woocommerce/actions/workflows/ci.yml)
[![License: GPL-2.0-or-later](https://img.shields.io/badge/license-GPL--2.0--or--later-blue.svg)](LICENSE)
[![PHP 8.2–8.5](https://img.shields.io/badge/PHP-8.2--8.5-777BB4.svg)](composer.json)
[![PHPStan max](https://img.shields.io/badge/PHPStan-level%20max-2a5ea7.svg)](phpstan.neon)

Connect WooCommerce (HPOS compatible) to **eMAG** in Romania, Bulgaria and Hungary or **Fashion Days** in Romania and Bulgaria via Marketplace API v4.5.1. Each seller account has its own encrypted credentials, listings, orders and reference data. Requires PHP 8.2+, WordPress 6.5+, and WooCommerce 9.0+ (unit CI runs on **PHP 8.2–8.5**; HPOS integration CI runs on PHP 8.2, WordPress 6.9, and WooCommerce 10.4.3).

## Get started

1. Install WooCommerce 9.0 or later on WordPress 6.5 or later with PHP 8.2+ and OpenSSL. Upload the release ZIP through **Plugins → Add Plugin → Upload Plugin** and activate it. Composer is only needed for development.
2. Ask the marketplace to grant API access and allowlist the store server’s outbound IP address.
3. Open **eMAG Marketplace → Accounts**. Choose the correct marketplace, enter the API username and password, and save with sync disabled. Use **Test connection** before enabling sync.
4. Set the marketplace VAT ID and handling time in days. Zero means same-day dispatch. Map WooCommerce categories to approved marketplace categories.
5. In the product editor’s **eMAG** tab, enter a brand, part number or SKU, barcode and warranty where required, and minimum and maximum prices excluding VAT. Use the store currency. The plugin does not convert currency. Set quantity tracking for stock updates.
6. Enable the account only when ready to import and acknowledge orders. Save a mapped product and check **Listings** and **WooCommerce → Status → Scheduled Actions**. Confirm pricing, inventory and shipping on a small sample before rolling out.

## How synchronization works

- Product and variation IDs identify seller offers. Existing listings use lightweight price and stock updates. Changing a SKU does not change the seller ID.
- WooCommerce Action Scheduler polls for orders, returns, invoice references and validation results. A complete new seller order is acknowledged after saving its mapping. Check the marketplace before retrying an ambiguous write.
- Use the order editor for shipping labels. Confirm the cash to collect for an unpaid COD order. Manage cancellations, invoice PDFs and payment disputes in the seller portal.
- Finalized monetary returns with positive refund amounts create WooCommerce records without charging the payment gateway. Reconcile amounts against the marketplace.

## Data and development

The plugin stores encrypted credentials locally. Back up the database and encryption key together. To keep the encryption key outside WordPress options, configure a stable 64-character hexadecimal `EMAG_WC_ENCRYPTION_KEY` in wp-config.php **before** adding accounts. Changing the key makes existing credentials unreadable.

See [external services and uninstall behavior](readme.txt), [development and testing](docs/DEVELOPMENT.md), [API coverage](docs/API.md), [LLM reference](llms.txt), and [security reporting](SECURITY.md).

## Agent Skill

```sh
npx skills add Appforge-Solution/emag-marketplace-woocommerce
```

Released under [GPL-2.0-or-later](LICENSE). This is an independent integration.

---

<sub>Maintained by [AppForge Solution Kft.](https://appforge.hu) — custom e-commerce integrations, enterprise ERP, and production AI engineering in Budapest & the EU.</sub>
