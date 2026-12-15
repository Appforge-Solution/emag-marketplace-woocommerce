<?php
/**
 * Transient-like key/value store abstraction.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\RateLimiter;

/**
 * Minimal transient-style contract used by {@see TokenBucketRateLimiter}.
 *
 * Production wraps WordPress transients via {@see WpTransientStore};
 * tests bind {@see InMemoryTransientStore} so assertions don't need a
 * booted WordPress environment.
 */
interface TransientStore {

	/**
	 * Fetch a previously-stored value by key.
	 *
	 * @param string $key Transient key.
	 *
	 * @return mixed Stored value, or null/false when absent or expired.
	 */
	public function get( string $key ): mixed;

	/**
	 * Persist a value under the given key with a TTL in seconds.
	 *
	 * @param string $key   Transient key.
	 * @param mixed  $value Value to persist.
	 * @param int    $ttl   Time-to-live in seconds.
	 *
	 * @return void
	 */
	public function set( string $key, mixed $value, int $ttl ): void;

	/**
	 * Remove a stored value by key.
	 *
	 * @param string $key Transient key.
	 *
	 * @return void
	 */
	public function delete( string $key ): void;
}
