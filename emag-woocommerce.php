<?php
/**
 * Plugin Name: Marketplace Connector for eMAG and WooCommerce
 * Description: Sync products, inventory, orders and returns with eMAG and Fashion Days.
 * Version: 0.9.0
 * Author: AppForge Solution Kft.
 * Author URI: https://appforge.hu
 * Requires at least: 6.5
 * Tested up to: 6.9
 * Requires PHP: 8.2
 * Requires Plugins: woocommerce
 * WC requires at least: 9.0
 * WC tested up to: 10.4.3
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: emag-marketplace-woocommerce
 * Domain Path: /languages
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

define( 'EMAG_WC_PLUGIN_FILE', __FILE__ );
define( 'EMAG_WC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'EMAG_WC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'EMAG_WC_PLUGIN_VERSION', '0.9.0' );

spl_autoload_register(
	static function ( string $class_name ): void {
		$prefix = 'AppForge\\EmagWooCommerce\\';
		if ( ! str_starts_with( $class_name, $prefix ) || ! preg_match( '/^[a-zA-Z0-9_\\\\]+$/D', $class_name ) ) {
			return;
		}
		$file = __DIR__ . '/src/' . str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) ) . '.php';
		if ( is_file( $file ) ) {
			require_once $file;
		}
	}
);

\AppForge\EmagWooCommerce\Plugin::instance()->boot();
register_deactivation_hook( __FILE__, array( \AppForge\EmagWooCommerce\Plugin::class, 'unschedule' ) );
