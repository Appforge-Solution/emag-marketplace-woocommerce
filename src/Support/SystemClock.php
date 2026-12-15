<?php
/**
 * Wall-clock implementation of {@see Clock}.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Support;

use DateTimeImmutable;

/**
 * Production clock that simply returns the current UTC wall time.
 */
final class SystemClock implements Clock {

	/**
	 * Return the current wall-clock time.
	 *
	 * @return DateTimeImmutable
	 */
	public function now(): DateTimeImmutable {
		return new DateTimeImmutable( 'now' );
	}
}
