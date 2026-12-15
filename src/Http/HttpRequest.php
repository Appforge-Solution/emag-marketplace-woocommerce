<?php
/**
 * HTTP request value object used by the plugin's HTTP client.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Http;

/**
 * Immutable request descriptor passed to HttpClient::send().
 */
final readonly class HttpRequest {

	/**
	 * Construct a new immutable request descriptor.
	 *
	 * @param string                $method         HTTP verb (GET, POST, ...).
	 * @param string                $url            Fully-qualified target URL.
	 * @param array<string, string> $headers        Request headers (name => value).
	 * @param string                $body           Raw request body.
	 * @param int                   $timeoutSeconds Transport timeout in seconds.
	 */
	public function __construct(
		public string $method,
		public string $url,
		public array $headers,
		public string $body,
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Public readonly property name is part of the HTTP client public API contract.
		public int $timeoutSeconds = 30
	) {
	}
}
