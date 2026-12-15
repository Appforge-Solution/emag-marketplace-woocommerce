<?php
/**
 * Per-resource rate limit budgets (seconds/minute/day).
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\RateLimiter;

/**
 * Immutable triple describing the three-window budget applied to a
 * `(resource, action)` combination.
 */
final readonly class RateLimits {

	/**
	 * Construct a rate limits triple.
	 *
	 * @param int $perSecond Maximum requests allowed per rolling second.
	 * @param int $perMinute Maximum requests allowed per rolling minute.
	 * @param int $perDay   Maximum requests allowed per rolling day.
	 */
	public function __construct(
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly DTO property name is part of the public contract.
		public int $perSecond,
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly DTO property name is part of the public contract.
		public int $perMinute,
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly DTO property name is part of the public contract.
		public int $perDay = 0,
	) {
	}
}
