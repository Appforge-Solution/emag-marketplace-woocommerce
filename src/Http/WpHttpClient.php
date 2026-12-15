<?php
/**
 * Production HTTP client backed by WordPress's wp_remote_request().
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Http;

use WP_Error;

/**
 * Adapter that dispatches HttpRequest objects via the WP HTTP API.
 */
final class WpHttpClient implements HttpClient {

	/**
	 * Send the request through wp_remote_request() and normalize the result.
	 *
	 * @param HttpRequest $request Request to send.
	 *
	 * @return HttpResponse
	 *
	 * @throws HttpException On WP_Error transport failures.
	 */
	public function send( HttpRequest $request ): HttpResponse {
		$args = array(
			'method'      => $request->method,
			'headers'     => $request->headers,
			'body'        => $request->body,
			// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Property name is part of the HttpRequest public API contract.
			'timeout'     => $request->timeoutSeconds,
			'redirection' => 0,
			'httpversion' => '1.1',
		);

		$response = wp_remote_request( $request->url, $args );

		if ( $response instanceof WP_Error ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Message is not rendered as HTML; WP_Error messages are developer-facing diagnostics.
			throw new HttpException( 'HTTP transport error: ' . $response->get_error_message() );
		}

		$status = (int) ( $response['response']['code'] ?? 0 );
		$body   = (string) ( $response['body'] ?? '' );

		$raw_headers = $response['headers'] ?? array();
		$headers     = array();

		if ( is_object( $raw_headers ) && method_exists( $raw_headers, 'getAll' ) ) {
			// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline @var narrowing the CaseInsensitiveDictionary::getAll() return type.
			/** @var array<string, string|array<int, string>> $raw_headers */
			$raw_headers = $raw_headers->getAll();
		}

		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline @var asserting the iterable header shape for both array and dictionary sources.
		/** @var iterable<string, string|array<int, string>> $raw_headers */
		foreach ( $raw_headers as $name => $value ) {
			$headers[ (string) $name ] = is_array( $value ) ? implode( ', ', $value ) : (string) $value;
		}

		return new HttpResponse( $status, $headers, $body );
	}
}
