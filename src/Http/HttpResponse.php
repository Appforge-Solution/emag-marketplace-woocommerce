<?php
/**
 * HTTP response value object returned by the plugin's HTTP client.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Http;

/**
 * Immutable response descriptor returned from HttpClient::send().
 */
final readonly class HttpResponse {

	/**
	 * Construct a new immutable response descriptor.
	 *
	 * @param int                   $status  HTTP status code.
	 * @param array<string, string> $headers Response headers (name => value).
	 * @param string                $body    Raw response body.
	 */
	public function __construct(
		public int $status,
		public array $headers,
		public string $body
	) {
	}

	/**
	 * Decode the body as JSON into an associative array.
	 *
	 * Invalid or non-object payloads yield an empty array so callers can
	 * safely destructure without additional null checks.
	 *
	 * @return array<string, mixed>
	 */
	public function json(): array {
		$decoded = json_decode( $this->body, true );

		if ( ! is_array( $decoded ) ) {
			return array();
		}

		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline @var hint narrowing the json_decode() return type for PHPStan.
		/** @var array<string, mixed> $decoded */
		return $decoded;
	}

	/**
	 * Whether the response status falls in the 2xx success range.
	 *
	 * @return bool
	 */
	public function isSuccessful(): bool {
		return $this->status >= 200 && $this->status < 300;
	}
}
