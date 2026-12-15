<?php
/**
 * Migration that creates the emag_listings table.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Catalog\Migrations;

use AppForge\EmagWooCommerce\Db\Migration;
use AppForge\EmagWooCommerce\Db\Schema;
use wpdb;

/**
 * Creates the `emag_listings` table used by
 * {@see \AppForge\EmagWooCommerce\Catalog\ListingRepository}.
 *
 * Binds a WooCommerce (product x variation) pair to an eMAG offer
 * per account. The unique `(account_id, wc_product_id, wc_variation_id)`
 * index ensures one row per mapped offer.
 */
final class CreateListingsTable implements Migration {

	/**
	 * Chronologically-sortable version identifier.
	 *
	 * @return string
	 */
	public function version(): string {
		return '2026_04_23_0003_listings';
	}

	/**
	 * Apply the migration.
	 *
	 * @param wpdb $wpdb WordPress database handle.
	 *
	 * @return void
	 */
	public function up( wpdb $wpdb ): void {
		$table           = $wpdb->prefix . 'emag_listings';
		$charset_collate = Schema::charsetCollate( $wpdb );

		$sql = "CREATE TABLE {$table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			account_id BIGINT UNSIGNED NOT NULL,
			wc_product_id BIGINT UNSIGNED NOT NULL,
			wc_variation_id BIGINT UNSIGNED NULL,
			emag_product_id VARCHAR(64) NULL,
			emag_category_id INT UNSIGNED NULL,
			ean VARCHAR(32) NULL,
			sync_status VARCHAR(20) NOT NULL DEFAULT 'pending',
			validation_status SMALLINT NULL,
			last_error TEXT NULL,
			last_synced_at DATETIME NULL,
			last_sent_payload_hash VARCHAR(64) NULL,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY uniq_account_product_variation (account_id, wc_product_id, wc_variation_id),
			KEY idx_account_sync (account_id, sync_status),
			KEY idx_emag_product (emag_product_id)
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
		$table = $wpdb->prefix . 'emag_listings';
		$wpdb->query( (string) $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}
}
