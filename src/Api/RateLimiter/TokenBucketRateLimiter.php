<?php
/**
 * Token-bucket RateLimiter backed by a TransientStore.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\RateLimiter;

use AppForge\EmagWooCommerce\Exceptions\RateLimitException;
use AppForge\EmagWooCommerce\Support\Clock;

/**
 * Three-window token-bucket RateLimiter.
 *
 * For each shared account budget the limiter tracks three
 * independent buckets — per-second, per-minute and per-day. Each
 * bucket is stored as `[tokens_remaining, window_start_epoch]` in the
 * injected {@see TransientStore}. When any window is exhausted,
 * {@see self::acquire()} throws a {@see RateLimitException} whose
 * `retryAfterSeconds()` reports seconds-until-reset for the most
 * restrictive window.
 *
 * The limiter is cooperative, not adversarial: WordPress transients
 * offer no CAS primitive, so under extreme concurrent contention a
 * very small number of requests may slip through. eMAG's server-side
 * limiter is the final authority.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly RateLimits properties that mirror the eMAG docs terminology.
 */
final class TokenBucketRateLimiter implements RateLimiter {

	private const WINDOW_SECOND = 'sec';
	private const WINDOW_MINUTE = 'min';
	private const WINDOW_DAY    = 'day';

	/**
	 * Construct the limiter.
	 *
	 * @param TransientStore  $store  Storage backend for bucket state.
	 * @param RateLimitConfig $config Rate limit lookup table.
	 * @param Clock           $clock  Clock used to stamp window boundaries.
	 */
	public function __construct(
		private readonly TransientStore $store,
		private readonly RateLimitConfig $config,
		private readonly Clock $clock,
	) {
	}

	/**
	 * Decrement one token from each window; throw when any runs dry.
	 *
	 * @param int    $account_id   Account primary key.
	 * @param string $resource_key API resource identifier.
	 * @param string $action       API action identifier.
	 *
	 * @return void
	 *
	 * @throws RateLimitException When any window is exhausted.
	 */
	public function acquire( int $account_id, string $resource_key, string $action ): void {
		try {
			$this->consume( $account_id, $resource_key, $action );
		} catch ( RateLimitException $exception ) {
			// A short local wait lets paged jobs continue without replaying HTTP writes.
			if ( ! $this->store instanceof WpTransientStore || $exception->retryAfterSeconds() > 1 ) {
				throw $exception;
			}
			sleep( 1 );
			$this->consume( $account_id, $resource_key, $action );
		}
	}

	/**
	 * Debit a shared quota after checking all windows.
	 *
	 * @param int    $account_id Account id.
	 * @param string $resource_key Resource path.
	 * @param string $action Action path.
	 * @throws RateLimitException When throttled.
	 * @return void
	 */
	private function consume( int $account_id, string $resource_key, string $action ): void {
		$limits = $this->config->limitsFor( $resource_key, $action );
		$now    = $this->clock->now()->getTimestamp();

		$windows = array(
			self::WINDOW_SECOND => array( $limits->perSecond, 1 ),
			self::WINDOW_MINUTE => array( $limits->perMinute, 60 ),
			self::WINDOW_DAY    => array( $limits->perDay, 86400 ),
		);

		// First pass: check all windows for exhaustion so we don't partially decrement.
		$states = array();
		foreach ( $windows as $name => $config ) {
			list( $capacity, $duration ) = $config;
			if ( 0 === $capacity ) {
				continue;
			}
			$state = $this->loadBucket( $account_id, $resource_key, $action, $name, $now, $capacity, $duration );
			if ( $state['tokens'] <= 0 ) {
				$retry_after = max( 1, ( $state['window_start'] + $duration ) - $now );
				// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Developer-facing log string, not HTML output.
				throw new RateLimitException(
					sprintf( 'Rate limit exhausted for %s/%s (window=%s)', $resource_key, $action, $name ),
					$retry_after,
					$resource_key . '/' . $action
				);
				// phpcs:enable WordPress.Security.EscapeOutput.ExceptionNotEscaped
			}
			$states[ $name ] = array( $state, $duration );
		}

		// Second pass: decrement each window.
		foreach ( $states as $name => $tuple ) {
			list( $state, $duration ) = $tuple;
			$state['tokens']          = $state['tokens'] - 1;
			$ttl                      = max( 1, ( $state['window_start'] + $duration ) - $now );
			$this->store->set(
				$this->bucketKey( $account_id, $resource_key, $action, $name ),
				$state,
				$ttl
			);
		}
	}

	/**
	 * Load (or lazily initialise) a bucket for a window.
	 *
	 * @param int    $account_id   Account primary key.
	 * @param string $resource_key API resource identifier.
	 * @param string $action       API action identifier.
	 * @param string $window       Window label (sec|min|day).
	 * @param int    $now          Current wall-clock epoch.
	 * @param int    $capacity     Bucket capacity for the window.
	 * @param int    $duration     Window duration in seconds.
	 *
	 * @return array{tokens:int, window_start:int}
	 */
	private function loadBucket( int $account_id, string $resource_key, string $action, string $window, int $now, int $capacity, int $duration ): array {
		$key   = $this->bucketKey( $account_id, $resource_key, $action, $window );
		$state = $this->store->get( $key );

		$expired = ! is_array( $state )
			|| ! isset( $state['tokens'], $state['window_start'] )
			|| ! is_int( $state['tokens'] )
			|| ! is_int( $state['window_start'] )
			|| ( $now - $state['window_start'] ) >= $duration;

		if ( $expired ) {
			return array(
				'tokens'       => $capacity,
				'window_start' => $now,
			);
		}

		return array(
			'tokens'       => (int) $state['tokens'],
			'window_start' => (int) $state['window_start'],
		);
	}

	/**
	 * Build the transient key for a bucket.
	 *
	 * @param int    $account_id   Account primary key.
	 * @param string $resource_key API resource identifier.
	 * @param string $action       API action identifier.
	 * @param string $window       Window label.
	 *
	 * @return string
	 */
	private function bucketKey( int $account_id, string $resource_key, string $action, string $window ): string {
		return sprintf(
			'emag_rl_%d_%s_%s',
			$account_id,
			$this->config->group( $resource_key, $action ),
			$window
		);
	}
}
