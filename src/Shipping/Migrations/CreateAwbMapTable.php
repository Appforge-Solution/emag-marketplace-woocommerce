<?php
/**
 * Migration that creates the emag_awb_map table.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Shipping\Migrations;

use AppForge\EmagWooCommerce\Db\Migration;
use AppForge\EmagWooCommerce\Db\Schema;
use wpdb;

/**
 * Creates the `emag_awb_map` table used by
 * {@see \AppForge\EmagWooCommerce\Shipping\AwbMapRepository}.
 *
 * Maps an eMAG AWB id onto a WooCommerce order id, remembering the
 * courier account, last known status, and PDF cache timestamp.
 */
final class CreateAwbMapTable implements Migration {

	/**
	 * Chronologically-sortable version identifier.
	 *
	 * @return string
	 */
	public function version(): string {
		return '2026_04_23_0006_awb_map';
	}

	/**
	 * Apply the migration.
	 *
	 * @param wpdb $wpdb WordPress database handle.
	 *
	 * @return void
	 */
	public function up( wpdb $wpdb ): void {
		$table           = $wpdb->prefix . 'emag_awb_map';
		$charset_collate = Schema::charsetCollate( $wpdb );

		$sql = "CREATE TABLE {$table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			account_id BIGINT UNSIGNED NOT NULL,
			emag_awb_id BIGINT UNSIGNED NOT NULL,
			wc_order_id BIGINT UNSIGNED NOT NULL,
			courier_account_id INT UNSIGNED NOT NULL,
			status VARCHAR(40) NOT NULL,
			tracking_url TEXT NULL,
			pdf_cached_at DATETIME NULL,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY uniq_account_awb (account_id, emag_awb_id),
			KEY idx_wc_order (wc_order_id)
		) {$charset_collate};";

		Schema::dbDelta( $wpdb, $sql );
	}

	/**
	 * Revert the migration.
	 *
	 * @param wpdb $wpdb WordPress database handle.
	 *
	 * @return void
	 */
	public function down( wpdb $wpdb ): void {
		$table = $wpdb->prefix . 'emag_awb_map';
		$wpdb->query( (string) $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}
}
