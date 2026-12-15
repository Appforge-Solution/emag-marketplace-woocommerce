<?php
/**
 * Schema helpers for Migration implementations.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Db;

use wpdb;

/**
 * Thin wrappers around WordPress schema primitives used by migrations.
 */
final class Schema {

	/**
	 * Run a `CREATE TABLE` statement through WordPress's `dbDelta()`.
	 *
	 * `dbDelta()` lives in `wp-admin/includes/upgrade.php`, which is not
	 * loaded on every request, so we include it lazily. The `$wpdb`
	 * parameter is kept in the signature to allow swapping this out for
	 * a `$wpdb->query()` based approach without changing callers.
	 *
	 * @param wpdb   $wpdb       WordPress database handle (currently unused).
	 * @param string $create_sql Full `CREATE TABLE` statement.
	 */
	public static function dbDelta( wpdb $wpdb, string $create_sql ): void {
		unset( $wpdb );

		if ( ! function_exists( 'dbDelta' ) ) {
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		}

		dbDelta( $create_sql );
	}

	/**
	 * Return the charset/collation clause for a `CREATE TABLE` statement.
	 *
	 * @param wpdb $wpdb WordPress database handle.
	 *
	 * @return string
	 */
	public static function charsetCollate( wpdb $wpdb ): string {
		return $wpdb->get_charset_collate();
	}
}
