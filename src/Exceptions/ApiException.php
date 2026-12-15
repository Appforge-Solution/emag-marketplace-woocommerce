<?php
/**
 * Exception raised for eMAG API failures.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Exceptions;

use Throwable;

/**
 * Represents a failed call to the eMAG Marketplace API.
 *
 * Carries HTTP status, raw decoded payload, and the endpoint that was hit
 * so error reporting and retry logic can make informed decisions.
 */
class ApiException extends EmagException {

	/**
	 * Construct an API exception.
	 *
	 * @param string               $message      Human-readable error message.
	 * @param int                  $http_status  HTTP status code returned by the API.
	 * @param array<string, mixed> $payload      Decoded response payload, if any.
	 * @param string               $endpoint     Endpoint path that produced the error.
	 * @param Throwable|null       $previous     Previous throwable used for exception chaining.
	 */
	public function __construct(
		string $message,
		private readonly int $http_status = 0,
		private readonly array $payload = array(),
		private readonly string $endpoint = '',
		?Throwable $previous = null
	) {
		parent::__construct( $message, $http_status, $previous );
	}

	/**
	 * HTTP status code returned by the API.
	 *
	 * @return int
	 */
	public function httpStatus(): int {
		return $this->http_status;
	}

	/**
	 * Decoded response payload from the API.
	 *
	 * @return array<string, mixed>
	 */
	public function payload(): array {
		return $this->payload;
	}

	/**
	 * Endpoint path that produced the error.
	 *
	 * @return string
	 */
	public function endpoint(): string {
		return $this->endpoint;
	}
}
