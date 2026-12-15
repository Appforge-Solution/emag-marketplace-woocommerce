<?php
/**
 * Resource-level rate limit table consulted by the RateLimiter.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\RateLimiter;

/**
 * Shared per-account budgets from sections 1.5 and 2.10.
 */
final class RateLimitConfig {

	/**
	 * Construct the budget table.
	 *
	 * @param array<string,RateLimits> $custom Optional explicit overrides.
	 */
	public function __construct( private readonly array $custom = array() ) {}

	/**
	 * Group all action variants and variable path ids in the same budget.
	 *
	 * @param string $resource_key Resource path.
	 * @param string $action Action path.
	 * @return string
	 */
	public function group( string $resource_key, string $action ): string {
		$key = $resource_key . '/' . $action;
		if ( isset( $this->custom[ $key ] ) ) {
			return $key;
		}
		return match ( explode( '/', $resource_key )[0] ) {
			'order' => 'orders',
			'documentation' => 'ean',
			default => 'other',
		};
	}

	/**
	 * Return the limits for a shared budget.
	 *
	 * @param string $resource_key Resource path.
	 * @param string $action Action path.
	 * @return RateLimits
	 */
	public function limitsFor( string $resource_key, string $action ): RateLimits {
		$key = $this->group( $resource_key, $action );
		return $this->custom[ $key ] ?? match ( $key ) {
			'orders' => new RateLimits( 12, 720 ),
			'ean' => new RateLimits( 5, 200, 5000 ),
			default => new RateLimits( 3, 180 ),
		};
	}
}
