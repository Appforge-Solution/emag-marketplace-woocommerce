<?php
/**
 * Clock abstraction for time-dependent services.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Support;

use DateTimeImmutable;

/**
 * Time source indirection so services can be exercised under a
 * deterministic clock in tests.
 *
 * Production code binds {@see SystemClock}; tests bind
 * {@see FrozenClock} to freeze or advance time around assertions.
 */
interface Clock {

	/**
	 * Current wall-clock time as an immutable date-time.
	 *
	 * @return DateTimeImmutable
	 */
	public function now(): DateTimeImmutable;
}
