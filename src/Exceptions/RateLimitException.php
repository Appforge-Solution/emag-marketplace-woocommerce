<?php
/**
 * Exception raised when the eMAG API signals rate limiting.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Exceptions;

/**
 * Indicates an HTTP 429 response from the eMAG API.
 *
 * Exposes the retry-after window so callers can schedule a backoff.
 */
final class RateLimitException extends ApiException {

	/**
	 * Construct a rate limit exception.
	 *
	 * @param string $message              Human-readable error message.
	 * @param int    $retry_after_seconds  Seconds the caller should wait before retrying.
	 * @param string $endpoint             Endpoint path that produced the error.
	 */
	public function __construct( string $message, private readonly int $retry_after_seconds, string $endpoint = '' ) {
		parent::__construct( $message, 429, array(), $endpoint );
	}

	/**
	 * Seconds the caller should wait before retrying.
	 *
	 * @return int
	 */
	public function retryAfterSeconds(): int {
		return $this->retry_after_seconds;
	}
}
