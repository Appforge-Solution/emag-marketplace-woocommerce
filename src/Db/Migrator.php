<?php
/**
 * Registered-migration runner with version tracking in wp_options.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Db;

use wpdb;

/**
 * Runs pending Migration instances in chronological version order and
 * records the latest applied version in a single `wp_options` row.
 *
 * Sub-projects register their Migration objects with {@see self::register()}
 * and call {@see self::run()} from their activation/bootstrap hook.
 */
final class Migrator {

	/**
	 * Registered migrations keyed by version identifier.
	 *
	 * @var array<string, Migration>
	 */
	private array $migrations = array();

	/**
	 * Constructor.
	 *
	 * @param wpdb   $wpdb           WordPress database handle passed to each migration.
	 * @param string $version_option Name of the `wp_options` row that stores the latest
	 *                               applied migration version.
	 */
	public function __construct(
		private readonly wpdb $wpdb,
		private readonly string $version_option = 'emag_wc_db_version'
	) {
	}

	/**
	 * Register a migration. Later registrations with the same version overwrite earlier ones.
	 *
	 * @param Migration $migration Migration to register.
	 */
	public function register( Migration $migration ): void {
		$this->migrations[ $migration->version() ] = $migration;
	}

	/**
	 * Apply all registered migrations whose version is greater than the currently stored one.
	 *
	 * After each successful `up()` the stored version is advanced, so an
	 * interrupted run can be safely resumed on the next invocation.
	 */
	public function run(): void {
		$raw     = get_option( $this->version_option, '' );
		$applied = is_scalar( $raw ) ? (string) $raw : '';
		$pending = $this->pendingSorted( $applied );

		foreach ( $pending as $migration ) {
			$migration->up( $this->wpdb );
			update_option( $this->version_option, $migration->version() );
		}
	}

	/**
	 * Return pending migrations sorted in ascending version order.
	 *
	 * @param string $current_version Version currently recorded in options, or empty string.
	 *
	 * @return list<Migration>
	 */
	private function pendingSorted( string $current_version ): array {
		$versions = array_keys( $this->migrations );
		sort( $versions );

		$pending = array();
		foreach ( $versions as $v ) {
			if ( '' === $current_version || strcmp( $v, $current_version ) > 0 ) {
				$pending[] = $this->migrations[ $v ];
			}
		}

		return $pending;
	}
}
