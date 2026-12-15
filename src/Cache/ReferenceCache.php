<?php
/**
 * Repository for the emag_reference_cache table.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Cache;

use AppForge\EmagWooCommerce\Support\Clock;
use DateTimeImmutable;
use Exception;
use wpdb;

/**
 * CRUD gateway for cached reference resource payloads.
 *
 * Resource clients call {@see self::get()} before hitting the eMAG API
 * and {@see self::put()} after a successful fetch. Entries are keyed
 * by `(account_id, type, cache_key)` and store a JSON-encoded payload
 * alongside their `fetched_at`/`expires_at` window.
 *
 * phpcs:disable WordPress.DB.DirectDatabaseQuery -- Custom table requires direct wpdb access; no WP cache applies.
 * phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is composed from $wpdb->prefix, not user input.
 */
final class ReferenceCache {

	/**
	 * Construct the cache gateway.
	 *
	 * @param wpdb  $wpdb  Database handle.
	 * @param Clock $clock Clock used to stamp fetched_at and expires_at.
	 */
	public function __construct(
		private readonly wpdb $wpdb,
		private readonly Clock $clock,
	) {
	}

	/**
	 * Load a cached entry for the given (account, type, key) triple.
	 *
	 * @param int|null $account_id Account primary key, or null for platform-level entries.
	 * @param string   $type       Resource type label (e.g. `vat`, `categories`).
	 * @param string   $cache_key  Key within the type namespace.
	 *
	 * @return CachedEntry|null
	 */
	public function get( ?int $account_id, string $type, string $cache_key ): ?CachedEntry {
		$table = $this->tableName();

		if ( null === $account_id ) {
			$sql = $this->wpdb->prepare( 'SELECT * FROM %i WHERE account_id IS NULL AND type = %s AND cache_key = %s LIMIT 1', $table, $type, $cache_key );
		} else {
			$sql = $this->wpdb->prepare( 'SELECT * FROM %i WHERE account_id = %d AND type = %s AND cache_key = %s LIMIT 1', $table, $account_id, $type, $cache_key );
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql was just produced by $wpdb->prepare().
		$row = $this->wpdb->get_row( $sql, ARRAY_A );
		if ( ! is_array( $row ) ) {
			return null;
		}

		$payload_raw = $row['payload'] ?? '';
		if ( ! is_string( $payload_raw ) ) {
			return null;
		}

		$decoded = json_decode( $payload_raw, true );
		if ( ! is_array( $decoded ) ) {
			return null;
		}

		$fetched_at = $this->parseDateTime( $row['fetched_at'] ?? null );
		$expires_at = $this->parseDateTime( $row['expires_at'] ?? null );
		if ( null === $fetched_at || null === $expires_at ) {
			return null;
		}

		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline @var hint narrowing the decoded payload for PHPStan.
		/** @var array<string, mixed> $decoded */
		return new CachedEntry( $decoded, $fetched_at, $expires_at );
	}

	/**
	 * Upsert a cache entry with a TTL in seconds.
	 *
	 * @param int|null $account_id   Account primary key, or null for platform-level entries.
	 * @param string   $type         Resource type label.
	 * @param string   $cache_key    Key within the type namespace.
	 * @param array    $payload      Decoded payload to persist as JSON.
	 * @phpstan-param array<string, mixed> $payload
	 * @param int      $ttl_seconds  Time-to-live applied to the entry.
	 *
	 * @return void
	 */
	public function put( ?int $account_id, string $type, string $cache_key, array $payload, int $ttl_seconds ): void {
		$now        = $this->clock->now();
		$expires_at = $now->modify( '+' . max( 1, $ttl_seconds ) . ' seconds' );
		if ( false === $expires_at ) {
			$expires_at = $now;
		}

		$payload_json = wp_json_encode( $payload );
		if ( false === $payload_json ) {
			$payload_json = '{}';
		}

		$data = array(
			'account_id' => $account_id,
			'type'       => $type,
			'cache_key'  => $cache_key,
			'payload'    => $payload_json,
			'fetched_at' => $now->format( 'Y-m-d H:i:s' ),
			'expires_at' => $expires_at->format( 'Y-m-d H:i:s' ),
		);

		$this->wpdb->replace( $this->tableName(), $data );
	}

	/**
	 * Delete a single cache entry.
	 *
	 * @param int|null $account_id Account primary key, or null for platform-level entries.
	 * @param string   $type       Resource type label.
	 * @param string   $cache_key  Key within the type namespace.
	 *
	 * @return void
	 */
	public function invalidate( ?int $account_id, string $type, string $cache_key ): void {
		$this->wpdb->delete(
			$this->tableName(),
			array(
				'account_id' => $account_id,
				'type'       => $type,
				'cache_key'  => $cache_key,
			)
		);
	}

	/**
	 * Delete every cache entry matching a type for an account.
	 *
	 * @param int|null $account_id Account primary key, or null for platform-level entries.
	 * @param string   $type       Resource type label.
	 *
	 * @return void
	 */
	public function invalidateAll( ?int $account_id, string $type ): void {
		$table = $this->tableName();

		if ( null === $account_id ) {
			$sql = $this->wpdb->prepare( 'DELETE FROM %i WHERE account_id IS NULL AND type = %s', $table, $type );
		} else {
			$sql = $this->wpdb->prepare( 'DELETE FROM %i WHERE account_id = %d AND type = %s', $table, $account_id, $type );
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql was just produced by $wpdb->prepare().
		$this->wpdb->query( (string) $sql );
	}

	/**
	 * Return the fully-qualified cache table name.
	 *
	 * @return string
	 */
	private function tableName(): string {
		return $this->wpdb->prefix . 'emag_reference_cache';
	}

	/**
	 * Parse a MySQL DATETIME string defensively.
	 *
	 * @param mixed $raw Raw value from a row column.
	 *
	 * @return DateTimeImmutable|null
	 */
	private function parseDateTime( mixed $raw ): ?DateTimeImmutable {
		if ( ! is_string( $raw ) || '' === $raw ) {
			return null;
		}
		try {
			return new DateTimeImmutable( $raw );
		} catch ( Exception $e ) {
			unset( $e );
			return null;
		}
	}
}
