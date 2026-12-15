<?php
/**
 * Migration that creates the emag_order_map table.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Orders\Migrations;

use AppForge\EmagWooCommerce\Db\Migration;
use AppForge\EmagWooCommerce\Db\Schema;
use wpdb;

/**
 * Creates the `emag_order_map` table used by
 * {@see \AppForge\EmagWooCommerce\Orders\OrderMapRepository}.
 *
 * Maps an eMAG order id onto a WooCommerce order id within a given
 * account, remembering the last observed eMAG status so the importer
 * can skip redundant work.
 */
final class CreateOrderMapTable implements Migration {

	/**
	 * Chronologically-sortable version identifier.
	 *
	 * @return string
	 */
	public function version(): string {
		return '2026_04_23_0005_order_map';
	}

	/**
	 * Apply the migration.
	 *
	 * @param wpdb $wpdb WordPress database handle.
	 *
	 * @return void
	 */
	public function up( wpdb $wpdb ): void {
		$table           = $wpdb->prefix . 'emag_order_map';
		$charset_collate = Schema::charsetCollate( $wpdb );

		$sql = "CREATE TABLE {$table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			account_id BIGINT UNSIGNED NOT NULL,
			emag_order_id BIGINT UNSIGNED NOT NULL,
			wc_order_id BIGINT UNSIGNED NOT NULL,
			emag_status TINYINT UNSIGNED NOT NULL,
			last_synced_at DATETIME NOT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY uniq_account_emag_order (account_id, emag_order_id),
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
		$table = $wpdb->prefix . 'emag_order_map';
		$wpdb->query( (string) $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}
}
