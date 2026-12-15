<?php
/**
 * Array-backed TransientStore used in unit tests.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\RateLimiter;

/**
 * Deterministic in-memory {@see TransientStore}.
 *
 * TTLs are honoured only relative to the wall clock the tests pass in
 * via an explicit {@see \AppForge\EmagWooCommerce\Support\Clock} to
 * the consumer; this implementation does not expire entries on its
 * own — the RateLimiter is responsible for resetting stale buckets
 * using the injected clock. That keeps tests deterministic.
 */
final class InMemoryTransientStore implements TransientStore {

	/**
	 * Underlying key/value map.
	 *
	 * @var array<string, mixed>
	 */
	private array $store = array();

	/**
	 * Fetch a previously-stored value.
	 *
	 * @param string $key Transient key.
	 *
	 * @return mixed
	 */
	public function get( string $key ): mixed {
		return $this->store[ $key ] ?? null;
	}

	/**
	 * Persist a value under the given key.
	 *
	 * @param string $key   Transient key.
	 * @param mixed  $value Value to store.
	 * @param int    $ttl   Ignored in the in-memory implementation.
	 *
	 * @return void
	 */
	public function set( string $key, mixed $value, int $ttl ): void {
		unset( $ttl );
		$this->store[ $key ] = $value;
	}

	/**
	 * Remove a stored value by key.
	 *
	 * @param string $key Transient key.
	 *
	 * @return void
	 */
	public function delete( string $key ): void {
		unset( $this->store[ $key ] );
	}
}
