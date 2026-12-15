<?php
/**
 * Migration that creates the emag_invoice_map table.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Invoicing\Migrations;

use AppForge\EmagWooCommerce\Db\Migration;
use AppForge\EmagWooCommerce\Db\Schema;
use wpdb;

/**
 * Creates the `emag_invoice_map` table used by
 * {@see \AppForge\EmagWooCommerce\Invoicing\InvoiceMapRepository}.
 */
final class CreateInvoiceMapTable implements Migration {

	/**
	 * Chronologically-sortable version identifier.
	 *
	 * @return string
	 */
	public function version(): string {
		return '2026_12_15_0009_invoice_number';
	}

	/**
	 * Apply the migration.
	 *
	 * @param wpdb $wpdb WordPress database handle.
	 *
	 * @return void
	 */
	public function up( wpdb $wpdb ): void {
		$table           = $wpdb->prefix . 'emag_invoice_map';
		$charset_collate = Schema::charsetCollate( $wpdb );

		$sql = "CREATE TABLE {$table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			account_id BIGINT UNSIGNED NOT NULL,
			emag_invoice_id VARCHAR(128) NOT NULL,
			wc_order_id BIGINT UNSIGNED NOT NULL,
			type VARCHAR(32) NOT NULL,
			emitted_at DATETIME NULL,
			pdf_cached_at DATETIME NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY uniq_account_invoice_type (account_id, emag_invoice_id, type),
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
		$table = $wpdb->prefix . 'emag_invoice_map';
		$wpdb->query( (string) $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}
}
