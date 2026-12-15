<?php
/**
 * Plain-PHP cURL HTTP client for non-WordPress environments.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Http;

/**
 * HttpClient implementation that uses the cURL extension directly.
 *
 * Intended for scripts that run outside a WordPress context (e.g. the
 * sandbox smoke script in bin/). WordPress-hosted execution should
 * continue to use {@see WpHttpClient}.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly HttpRequest properties.
 * phpcs:disable WordPress.WP.AlternativeFunctions.curl_curl_init,WordPress.WP.AlternativeFunctions.curl_curl_setopt,WordPress.WP.AlternativeFunctions.curl_curl_exec,WordPress.WP.AlternativeFunctions.curl_curl_getinfo,WordPress.WP.AlternativeFunctions.curl_curl_close,WordPress.WP.AlternativeFunctions.curl_curl_error -- This class intentionally uses cURL so it can run outside a WordPress environment (see bin/emag-sandbox-smoke.php).
 */
final class CurlHttpClient implements HttpClient {

	/**
	 * Dispatch the request through cURL and normalise the response.
	 *
	 * @param HttpRequest $request Request to send.
	 *
	 * @return HttpResponse
	 *
	 * @throws HttpException On cURL transport failure.
	 */
	public function send( HttpRequest $request ): HttpResponse {
		if ( ! function_exists( 'curl_init' ) ) {
			throw new HttpException( 'CurlHttpClient requires the cURL PHP extension.' );
		}

		$handle = curl_init();
		if ( false === $handle ) {
			throw new HttpException( 'Unable to initialise cURL handle.' );
		}

		$header_lines = array();
		foreach ( $request->headers as $name => $value ) {
			$header_lines[] = sprintf( '%s: %s', $name, $value );
		}

		$response_headers = array();

		curl_setopt( $handle, CURLOPT_URL, $request->url );
		curl_setopt( $handle, CURLOPT_CUSTOMREQUEST, $request->method );
		curl_setopt( $handle, CURLOPT_RETURNTRANSFER, true );
		curl_setopt( $handle, CURLOPT_FOLLOWLOCATION, false );
		curl_setopt( $handle, CURLOPT_TIMEOUT, $request->timeoutSeconds );
		curl_setopt( $handle, CURLOPT_CONNECTTIMEOUT, $request->timeoutSeconds );
		curl_setopt( $handle, CURLOPT_HTTPHEADER, $header_lines );
		if ( '' !== $request->body && 'GET' !== strtoupper( $request->method ) ) {
			curl_setopt( $handle, CURLOPT_POSTFIELDS, $request->body );
		}
		curl_setopt(
			$handle,
			CURLOPT_HEADERFUNCTION,
			static function ( $ch, string $header ) use ( &$response_headers ): int {
				unset( $ch );
				$trimmed = trim( $header );
				if ( '' === $trimmed || str_starts_with( $trimmed, 'HTTP/' ) ) {
					return strlen( $header );
				}
				$colon = strpos( $trimmed, ':' );
				if ( false === $colon ) {
					return strlen( $header );
				}
				$name                      = strtolower( trim( substr( $trimmed, 0, $colon ) ) );
				$value                     = trim( substr( $trimmed, $colon + 1 ) );
				$response_headers[ $name ] = $value;
				return strlen( $header );
			}
		);

		$body = curl_exec( $handle );
		if ( false === $body ) {
			$error = curl_error( $handle );
			curl_close( $handle );
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception message is developer-facing diagnostics, never rendered as HTML.
			throw new HttpException( 'HTTP transport error: ' . $error );
		}

		$status = (int) curl_getinfo( $handle, CURLINFO_RESPONSE_CODE );
		curl_close( $handle );

		return new HttpResponse( $status, $response_headers, (string) $body );
	}
}
