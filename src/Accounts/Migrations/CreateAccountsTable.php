<?php
/**
 * Migration that creates the emag_accounts table.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Accounts\Migrations;

use AppForge\EmagWooCommerce\Db\Migration;
use AppForge\EmagWooCommerce\Db\Schema;
use wpdb;

/**
 * Creates the `emag_accounts` table used by {@see \AppForge\EmagWooCommerce\Accounts\AccountRepository}.
 *
 * Stores multi-tenant marketplace credentials with a unique
 * `(platform, username)` index so the same operator cannot be
 * registered twice against the same platform.
 */
final class CreateAccountsTable implements Migration {

	/**
	 * Chronologically-sortable version identifier.
	 *
	 * @return string
	 */
	public function version(): string {
		return '2026_04_23_0001_accounts';
	}

	/**
	 * Apply the migration.
	 *
	 * @param wpdb $wpdb WordPress database handle.
	 *
	 * @return void
	 */
	public function up( wpdb $wpdb ): void {
		$table           = $wpdb->prefix . 'emag_accounts';
		$charset_collate = Schema::charsetCollate( $wpdb );

		$sql = "CREATE TABLE {$table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			name VARCHAR(150) NOT NULL,
			platform VARCHAR(20) NOT NULL,
			username VARCHAR(190) NOT NULL,
			password_encrypted TEXT NOT NULL,
			is_active TINYINT(1) NOT NULL DEFAULT 1,
			default_vat_id INT UNSIGNED NULL,
			default_handling_time SMALLINT UNSIGNED NOT NULL DEFAULT 1,
			source_language VARCHAR(10) NULL,
			timezone VARCHAR(64) NOT NULL DEFAULT 'UTC',
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY uniq_platform_username (platform, username)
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
		$table = $wpdb->prefix . 'emag_accounts';
		$wpdb->query( (string) $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}
}
