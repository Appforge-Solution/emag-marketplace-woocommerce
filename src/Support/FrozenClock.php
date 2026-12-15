<?php
/**
 * Test-only clock that returns a fixed time until advanced.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Support;

use DateTimeImmutable;

/**
 * Deterministic {@see Clock} used in unit tests.
 *
 * Holds a single {@see DateTimeImmutable} instance and exposes helpers
 * for the two time mutations tests need: jumping to an absolute point
 * ({@see self::set()}) and moving forward by a relative offset in
 * seconds ({@see self::advance()}).
 */
final class FrozenClock implements Clock {

	/**
	 * Currently-held time.
	 *
	 * @var DateTimeImmutable
	 */
	private DateTimeImmutable $now;

	/**
	 * Seed the clock with an initial time.
	 *
	 * @param DateTimeImmutable $now Initial fixed time.
	 */
	public function __construct( DateTimeImmutable $now ) {
		$this->now = $now;
	}

	/**
	 * Replace the currently-held time with an absolute instant.
	 *
	 * @param DateTimeImmutable $now New fixed time.
	 *
	 * @return void
	 */
	public function set( DateTimeImmutable $now ): void {
		$this->now = $now;
	}

	/**
	 * Move the currently-held time forward by a whole number of seconds.
	 *
	 * @param int $seconds Number of seconds to advance; may be negative.
	 *
	 * @return void
	 */
	public function advance( int $seconds ): void {
		$sign      = $seconds < 0 ? '-' : '+';
		$amount    = (string) abs( $seconds );
		$moved     = $this->now->modify( $sign . $amount . ' seconds' );
		$this->now = false === $moved ? $this->now : $moved;
	}

	/**
	 * Return the currently-held time.
	 *
	 * @return DateTimeImmutable
	 */
	public function now(): DateTimeImmutable {
		return $this->now;
	}
}
