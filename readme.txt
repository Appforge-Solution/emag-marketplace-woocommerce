=== Marketplace Connector for eMAG and WooCommerce ===
Contributors: appforgesolution
Tags: woocommerce, emag, marketplace, inventory, orders
Requires at least: 6.5
Tested up to: 6.9
Requires PHP: 8.2
Stable tag: 0.9.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Connect WooCommerce to eMAG and Fashion Days for product listings, stock updates, order imports, shipping labels and returns.

== Description ==

Manage multiple seller accounts in WordPress. Review order and shipping details in the WooCommerce order editor, including stores with HPOS enabled. WooCommerce Action Scheduler runs background tasks. This is an independent integration maintained by AppForge Solution Kft.

= External services =

You need a seller account with API access. When you test or activate an account the plugin sends its credentials over HTTPS to the selected marketplace. Synchronization sends catalog, inventory and offer data and retrieves orders, returns and invoice references. Generating a shipping label sends shipping details, the courier selection and any cash to collect. The plugin does not send analytics to the maintainer.

The selected seller portal provides the applicable seller agreement and privacy information. Review these documents before connecting and include the processing in your store privacy notice.

* [eMAG Romania](https://marketplace.emag.ro/) uses https://marketplace-api.emag.ro
* [eMAG Hungary](https://marketplace.emag.hu/) uses https://marketplace-api.emag.hu
* [eMAG Bulgaria](https://marketplace.emag.bg/) uses https://marketplace-api.emag.bg
* [Fashion Days Romania](https://marketplace-ro.fashiondays.com/) uses https://marketplace-ro-api.fashiondays.com
* [Fashion Days Bulgaria](https://marketplace-bg.fashiondays.com/) uses https://marketplace-bg-api.fashiondays.com

== Installation ==

1. Install and activate WooCommerce 9.0 or later on PHP 8.2 or later.
2. Upload the plugin ZIP under Plugins, then activate it.
3. Enable Marketplace API access and allowlist your server's outbound IP with the marketplace.
4. Open eMAG Marketplace, choose Accounts and add your seller credentials, platform, handling time and VAT ID. Leave sync off while testing the connection.
5. Map product categories. In the eMAG product tab, enter a brand, part number, minimum and maximum net price, and any required barcode or warranty.
6. Enable synchronization when ready to import and acknowledge orders. Save a mapped product and verify the resulting listing in Marketplace.

== Frequently Asked Questions ==

= When do orders synchronize? =

Active accounts use WooCommerce Scheduled Actions. New complete seller orders are acknowledged after import. Only connect an account when the store is ready to process real orders.

= What happens on deletion? =

Deletion removes the plugin's account credentials, caches and mapping tables. WooCommerce orders and refunds remain. Back up your store before deletion. Reconnecting after deletion may reimport orders.

== Changelog ==

= 0.9.0 =
* Initial public release for eMAG and Fashion Days Marketplace API v4.5.1.
