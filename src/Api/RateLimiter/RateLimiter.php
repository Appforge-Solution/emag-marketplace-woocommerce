<?php
/**
 * Rate limiter contract guarding outbound eMAG API calls.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\RateLimiter;

use AppForge\EmagWooCommerce\Exceptions\RateLimitException;

/**
 * Token-bucket style gate applied before every eMAG API call.
 *
 * Implementations are keyed by `(account_id, resource, action)` and
 * decide whether the caller has budget for another request. When the
 * budget is exhausted, implementations throw
 * {@see RateLimitException} carrying a `retry_after_seconds` hint.
 */
interface RateLimiter {

	/**
	 * Acquire a slot for the given account + resource + action.
	 *
	 * @param int    $account_id   Account primary key.
	 * @param string $resource_key API resource identifier (e.g. `category`).
	 * @param string $action       API action identifier (e.g. `read`).
	 *
	 * @return void
	 *
	 * @throws RateLimitException When the per-(account, resource, action) budget is exhausted.
	 */
	public function acquire( int $account_id, string $resource_key, string $action ): void;
}
