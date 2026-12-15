<?php
/**
 * Immutable cache entry value object used by ReferenceCache.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Cache;

use DateTimeImmutable;

/**
 * Snapshot of one row read from the reference cache table.
 *
 * Holds the decoded JSON payload plus the fetch/expiry timestamps so
 * callers can decide whether to serve the cached payload or refresh
 * it by calling the underlying resource client.
 */
final readonly class CachedEntry {

	/**
	 * Construct a cache entry snapshot.
	 *
	 * @param array             $payload   Decoded JSON payload.
	 * @phpstan-param array<string, mixed> $payload
	 * @param DateTimeImmutable $fetchedAt When the payload was written to the cache.
	 * @param DateTimeImmutable $expiresAt When the entry should be considered stale.
	 */
	public function __construct(
		public array $payload,
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly DTO property name is part of the public contract.
		public DateTimeImmutable $fetchedAt,
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly DTO property name is part of the public contract.
		public DateTimeImmutable $expiresAt,
	) {
	}

	/**
	 * Whether this entry is still within its TTL at the given instant.
	 *
	 * @param DateTimeImmutable $now Current wall-clock instant.
	 *
	 * @return bool True when `$now` strictly precedes `$expiresAt`.
	 */
	public function isFresh( DateTimeImmutable $now ): bool {
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Readonly property name is part of the public contract.
		return $now < $this->expiresAt;
	}
}
