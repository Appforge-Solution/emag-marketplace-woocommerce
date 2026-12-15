<?php
/**
 * DB migration contract for sub-projects.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Db;

use wpdb;

/**
 * A single DB migration step.
 *
 * Implementations describe an `up()` that applies the change and a
 * `down()` that reverts it. The `version()` string is used to order
 * and de-duplicate migrations and MUST be chronologically sortable
 * (e.g. `2026_04_23_0001_accounts`).
 */
interface Migration {

	/**
	 * Version identifier, chronologically sortable.
	 *
	 * @return string
	 */
	public function version(): string;

	/**
	 * Apply the migration.
	 *
	 * @param wpdb $wpdb WordPress database handle.
	 */
	public function up( wpdb $wpdb ): void;

	/**
	 * Revert the migration.
	 *
	 * @param wpdb $wpdb WordPress database handle.
	 */
	public function down( wpdb $wpdb ): void;
}
