<?php
/**
 * Remove marketplace configuration and derived data. Preserve WooCommerce orders.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

foreach ( array( 'emag_accounts', 'emag_reference_cache', 'emag_category_map', 'emag_listings', 'emag_order_map', 'emag_awb_map', 'emag_rma_map', 'emag_invoice_map' ) as $emag_wc_table ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Uninstall only, limited to plugin tables.
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . $emag_wc_table ) );
}
foreach ( array( 'emag_wc_db_version', 'emag_wc_encryption_key', 'emag_wc_callback_secret' ) as $emag_wc_option ) {
	delete_option( $emag_wc_option );
}
foreach ( array( 'emag_rl_', 'emag_publish_lock_', 'emag_stock_lock_', 'emag_smart_deals_' ) as $emag_wc_prefix ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Discover only this plugin's transient keys during uninstall.
	$emag_wc_keys = $wpdb->get_col( $wpdb->prepare( 'SELECT option_name FROM %i WHERE option_name LIKE %s', $wpdb->options, $wpdb->esc_like( '_transient_' . $emag_wc_prefix ) . '%' ) );
	foreach ( $emag_wc_keys as $emag_wc_key ) {
		delete_transient( substr( $emag_wc_key, strlen( '_transient_' ) ) );
	}
}
