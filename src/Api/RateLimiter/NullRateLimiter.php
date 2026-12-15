<?php
/**
 * Null-object rate limiter used when the real limiter is not wired.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\RateLimiter;

/**
 * {@see RateLimiter} implementation that never throttles.
 *
 * Serves two purposes:
 *  - default binding while the token-bucket limiter is being bootstrapped
 *    (sub-project 3, task 1) so tests for {@see \AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClient}
 *    can be written before the token-bucket exists;
 *  - explicit opt-out for callers that run inside a context where the
 *    ambient HTTP client is already rate limited.
 */
final class NullRateLimiter implements RateLimiter {

	/**
	 * Acquire a slot. This implementation unconditionally succeeds.
	 *
	 * @param int    $account_id   Account primary key (ignored).
	 * @param string $resource_key API resource identifier (ignored).
	 * @param string $action       API action identifier (ignored).
	 *
	 * @return void
	 */
	public function acquire( int $account_id, string $resource_key, string $action ): void {
		unset( $account_id, $resource_key, $action );
	}
}
