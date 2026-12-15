<?php
/**
 * EMag Marketplace API client (per-account).
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\ApiClient;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\Dto\ApiEnvelope;
use AppForge\EmagWooCommerce\Api\RateLimiter\RateLimiter;
use AppForge\EmagWooCommerce\Exceptions\ApiException;
use AppForge\EmagWooCommerce\Http\HttpClient;
use AppForge\EmagWooCommerce\Exceptions\RateLimitException;
use AppForge\EmagWooCommerce\Http\HttpException;
use AppForge\EmagWooCommerce\Http\HttpRequest;
use AppForge\EmagWooCommerce\Support\LoggerInterface;
use JsonSerializable;
use LogicException;

/**
 * Typed client around the eMAG Marketplace REST API.
 *
 * The rate limiter runs before the HTTP request. Business errors returned in the eMAG
 * envelope are surfaced as {@see ApiException}.
 *
 * Instances are per-account and short-lived — `EmagApiClientFactory`
 * builds them on demand so the plaintext password never outlives a
 * single request.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly Account DTO properties that are part of the Account public contract.
 */
final class EmagApiClient implements JsonSerializable {

	/**
	 * Construct the client.
	 *
	 * @param HttpClient      $http            Transport used to send API requests.
	 * @param LoggerInterface $logger          Logger for request/error diagnostics.
	 * @param RateLimiter     $rate_limiter    Rate limiter consulted before each call.
	 * @param Account         $account         Account whose credentials sign each call.
	 * @param string          $plugin_version  Plugin version string embedded in User-Agent.
	 */
	public function __construct(
		private readonly HttpClient $http,
		private readonly LoggerInterface $logger,
		private readonly RateLimiter $rate_limiter,
		private readonly Account $account,
		private readonly string $plugin_version,
	) {
	}

	/**
	 * Dump-safe representation: the account shows its password redacted
	 * and the Authorization header is never kept on the client.
	 *
	 * @return array<string, mixed>
	 */
	public function __debugInfo(): array {
		return array(
			'account'        => $this->account->__debugInfo(),
			'plugin_version' => $this->plugin_version,
		);
	}

	/**
	 * JSON representation with credentials redacted.
	 *
	 * @return array<string, mixed>
	 */
	public function jsonSerialize(): array {
		return $this->__debugInfo();
	}

	/**
	 * Clients hold an account with credentials and must never be serialized.
	 *
	 * @return never
	 *
	 * @throws LogicException Always.
	 */
	public function __serialize(): array {
		throw new LogicException( 'eMAG API clients hold credentials and cannot be serialized.' );
	}

	/**
	 * Clients cannot be restored from serialized data.
	 *
	 * @param array<string, mixed> $data Ignored data.
	 * @return void
	 *
	 * @throws LogicException Always.
	 */
	public function __unserialize( array $data ): void {
		throw new LogicException( 'eMAG API clients cannot be unserialized.' );
	}

	/**
	 * Dispatch a request against `{platform}/{resource}/{action}`.
	 *
	 * Throws {@see ApiException} (or its {@see \AppForge\EmagWooCommerce\Exceptions\RateLimitException}
	 * subclass raised by {@see RateLimiter::acquire()}) on any failure path.
	 *
	 * @param string                  $resource_key Resource identifier (e.g. `category`).
	 * @param string                  $action       Action identifier (e.g. `read`).
	 * @param array<array-key, mixed> $payload      Payload serialised as the `data` form field.
	 *
	 * @return list<array<string, mixed>> Envelope `results` array.
	 *
	 * @throws ApiException When the API reports a business error or non-2xx status.
	 */
	public function request( string $resource_key, string $action, array $payload = array() ): array {

		$headers = $this->buildHeaders();
		$url     = $this->account->platform->apiUrl() . '/' . $resource_key;
		$method  = 'POST';
		$body    = '';

		if ( isset( $payload['currentPage'] ) ) {
			$payload['currentPage'] = min( 65535, max( 1, (int) filter_var( $payload['currentPage'], FILTER_VALIDATE_INT ) ) );
		}
		if ( isset( $payload['itemsPerPage'] ) ) {
			$limit                   = in_array( $resource_key, array( 'invoice', 'customer-invoice' ), true ) ? 1000 : 100;
			$payload['itemsPerPage'] = min( $limit, max( 1, (int) filter_var( $payload['itemsPerPage'], FILTER_VALIDATE_INT ) ) );
		}
		if ( count( $payload, COUNT_RECURSIVE ) > 4000 || ( 'save' === $action && array_is_list( $payload ) && count( $payload ) > 50 ) ) {
			throw new ApiException( 'Marketplace request exceeds the batch limit.' );
		}
		if ( in_array( $resource_key, array( 'smart-deals-price-check', 'documentation/find_by_eans' ), true ) ) {
			$method = 'GET';
			$query  = http_build_query( $payload, '', '&', PHP_QUERY_RFC3986 );
			$url   .= '?' . preg_replace( '/%5B\d+%5D=/', '%5B%5D=', $query );
			unset( $headers['Content-Type'] );
		} else {
			if ( '' !== $action ) {
				$url .= '/' . $action;
			}
			if ( 'category' === $resource_key && is_string( $payload['language'] ?? null ) ) {
				$url .= '?language=' . rawurlencode( strtolower( $payload['language'] ) );
				unset( $payload['language'] );
			}
			$json = wp_json_encode( array() === $payload ? new \stdClass() : $payload );
			if ( false === $json ) {
				throw new ApiException( 'Cannot encode marketplace request.' );
			}
			if ( 'offer_stock' === $resource_key ) {
				$method                  = 'PATCH';
				$headers['Content-Type'] = 'application/json';
				$body                    = $json;
			} else {
				$body = http_build_query( array( 'data' => $json ) );
			}
		}

		$response = $this->send( $resource_key, $action, new HttpRequest( $method, $url, $headers, $body ) );
		$decoded  = json_decode( $response->body, true );
		if ( ! is_array( $decoded ) ) {
			$message = sprintf( 'Malformed JSON envelope from eMAG %s/%s', $resource_key, $action );
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Developer-facing log string, not HTML output.
			throw new ApiException( $message, $response->status, array(), $resource_key . '/' . $action );
		}

		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline @var hint narrowing the decoded envelope for PHPStan.
		/** @var array<string, mixed> $decoded */
		$envelope = ApiEnvelope::fromArray( $decoded );
		if ( $envelope->isError ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Readonly property name is part of the ApiEnvelope public contract.
			$error_message = $envelope->messages[0] ?? 'eMAG API returned an error envelope';
			$this->logger->error(
				'eMAG API error envelope',
				array(
					'resource'      => $resource_key,
					'action'        => $action,
					'message_count' => count( $envelope->messages ),
				)
			);
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Developer-facing log string, not HTML output.
			throw new ApiException( $error_message, $response->status, $decoded, $resource_key . '/' . $action );
		}

		return $envelope->results;
	}

	/**
	 * Download a label using the unversioned URLs in sections 6.3 and 6.4.
	 *
	 * @param int  $id  Barcode id.
	 * @param bool $zpl Request printer commands instead of PDF.
	 * @return string
	 * @throws ApiException For invalid labels.
	 */
	public function label( int $id, bool $zpl ): string {
		$action  = $zpl ? 'read_zpl' : 'read_pdf';
		$url     = preg_replace( '~/api-3$~', '', $this->account->platform->apiUrl() ) . '/awb/' . $action . '?emag_id=' . $id;
		$headers = $this->buildHeaders();
		unset( $headers['Content-Type'] );
		$headers['Accept'] = '*/*';
		$body              = $this->send( 'awb', $action, new HttpRequest( 'GET', $url, $headers, '' ) )->body;
		if ( $zpl ) {
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Documented ZPL wire encoding.
			$body = base64_decode( trim( $body ), true );
		}
		if ( ! is_string( $body ) || ! str_starts_with( $body, $zpl ? '^XA' : '%PDF-' ) ) {
			throw new ApiException( 'Invalid marketplace label response.' );
		}
		return $body;
	}

	/**
	 * Apply shared throttling and transport error handling to every route.
	 *
	 * @param string      $resource_key API resource.
	 * @param string      $action       Route action.
	 * @param HttpRequest $request      Prepared request.
	 * @return \AppForge\EmagWooCommerce\Http\HttpResponse
	 * @throws ApiException On transport failure.
	 * @throws RateLimitException On throttling.
	 */
	private function send( string $resource_key, string $action, HttpRequest $request ): \AppForge\EmagWooCommerce\Http\HttpResponse {
		if ( ! $this->account->isActive ) {
			throw new ApiException( 'Marketplace account disabled.' );
		}
		$this->rate_limiter->acquire( $this->account->id ?? 0, $resource_key, $action );
		$this->logger->debug(
			'eMAG API request',
			array(
				'resource' => $resource_key,
				'action'   => $action,
			)
		);

		try {
			$response = $this->http->send( $request );
		} catch ( HttpException $e ) {
			$this->logger->error(
				'eMAG API transport failure',
				array(
					'resource' => $resource_key,
					'action'   => $action,
					'error'    => $e->getMessage(),
				)
			);
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Message forwards a transport error to a developer-facing log; not rendered as HTML.
			throw new ApiException( $e->getMessage(), 0, array(), $resource_key . '/' . $action, $e );
		}

		if ( 429 === $response->status ) {
			$retry   = array_change_key_case( $response->headers )['retry-after'] ?? '1';
			$seconds = ctype_digit( $retry ) ? (int) $retry : (int) strtotime( $retry ) - time();
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Numeric delay and internal route values, never rendered.
			throw new RateLimitException( 'Marketplace request throttled.', max( 1, $seconds ), $resource_key . '/' . $action );
		}
		if ( $response->status < 200 || $response->status >= 300 ) {
			$message = sprintf( 'HTTP %d from eMAG %s/%s', $response->status, $resource_key, $action );
			$this->logger->error(
				$message,
				array(
					'resource' => $resource_key,
					'action'   => $action,
					'status'   => $response->status,
				)
			);
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Developer-facing log string, not HTML output.
			throw new ApiException( $message, $response->status, array(), $resource_key . '/' . $action );
		}

		return $response;
	}

	/**
	 * Build the header map for each outbound request.
	 *
	 * @return array<string, string>
	 */
	private function buildHeaders(): array {
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Basic Auth requires a literal base64 of the credentials per the HTTP spec.
		$credentials = base64_encode( $this->account->username . ':' . $this->account->password );
		return array(
			'Authorization' => 'Basic ' . $credentials,
			'Accept'        => 'application/json',
			'Content-Type'  => 'application/x-www-form-urlencoded',
			'User-Agent'    => 'emag-marketplace-woocommerce/' . $this->plugin_version,
		);
	}
}
