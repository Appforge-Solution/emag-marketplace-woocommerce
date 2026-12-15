<?php
/**
 * WordPress transient-backed TransientStore implementation.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\RateLimiter;

/**
 * {@see TransientStore} that delegates to WordPress's transient APIs.
 *
 * Returns `null` from {@see self::get()} when the key is missing so
 * callers get a consistent signal instead of WordPress's historical
 * mix of `false` / stored value.
 */
final class WpTransientStore implements TransientStore {

	/**
	 * Fetch a transient, returning null on cache miss.
	 *
	 * @param string $key Transient key.
	 *
	 * @return mixed
	 */
	public function get( string $key ): mixed {
		$value = get_transient( $key );
		return false === $value ? null : $value;
	}

	/**
	 * Persist a transient with a TTL in seconds.
	 *
	 * @param string $key   Transient key.
	 * @param mixed  $value Value to store.
	 * @param int    $ttl   Seconds to retain the value.
	 *
	 * @return void
	 */
	public function set( string $key, mixed $value, int $ttl ): void {
		set_transient( $key, $value, $ttl );
	}

	/**
	 * Delete a transient by key.
	 *
	 * @param string $key Transient key.
	 *
	 * @return void
	 */
	public function delete( string $key ): void {
		delete_transient( $key );
	}
}
