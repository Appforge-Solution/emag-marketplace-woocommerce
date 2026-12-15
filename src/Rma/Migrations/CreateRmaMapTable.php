<?php
/**
 * Migration that creates the emag_rma_map table.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Rma\Migrations;

use AppForge\EmagWooCommerce\Db\Migration;
use AppForge\EmagWooCommerce\Db\Schema;
use wpdb;

/**
 * Creates the `emag_rma_map` table used by
 * {@see \AppForge\EmagWooCommerce\Rma\RmaMapRepository}.
 */
final class CreateRmaMapTable implements Migration {

	/**
	 * Chronologically-sortable version identifier.
	 *
	 * @return string
	 */
	public function version(): string {
		return '2026_04_23_0007_rma_map';
	}

	/**
	 * Apply the migration.
	 *
	 * @param wpdb $wpdb WordPress database handle.
	 *
	 * @return void
	 */
	public function up( wpdb $wpdb ): void {
		$table           = $wpdb->prefix . 'emag_rma_map';
		$charset_collate = Schema::charsetCollate( $wpdb );

		$sql = "CREATE TABLE {$table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			account_id BIGINT UNSIGNED NOT NULL,
			emag_rma_id BIGINT UNSIGNED NOT NULL,
			wc_order_id BIGINT UNSIGNED NOT NULL,
			wc_refund_id BIGINT UNSIGNED NULL,
			status SMALLINT UNSIGNED NOT NULL,
			last_synced_at DATETIME NOT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY uniq_account_rma (account_id, emag_rma_id),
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
		$table = $wpdb->prefix . 'emag_rma_map';
		$wpdb->query( (string) $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}
}
