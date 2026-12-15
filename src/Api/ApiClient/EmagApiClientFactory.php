<?php
/**
 * Factory that builds per-account EmagApiClient instances.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\ApiClient;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\RateLimiter\RateLimiter;
use AppForge\EmagWooCommerce\Http\HttpClient;
use AppForge\EmagWooCommerce\Support\LoggerInterface;

/**
 * Builds a fresh {@see EmagApiClient} for a given {@see Account}.
 *
 * `EmagApiClient` carries the plaintext API password in memory while
 * it lives, so callers are expected to hold the instance for only as
 * long as needed for one logical unit of work (a single admin request
 * handler or a scheduled job run). This factory keeps that contract
 * by always returning a new instance from {@see self::forAccount()}.
 */
final class EmagApiClientFactory {

	/**
	 * Construct the factory with shared dependencies.
	 *
	 * @param HttpClient      $http           Transport shared across clients.
	 * @param LoggerInterface $logger         Logger shared across clients.
	 * @param RateLimiter     $rate_limiter   Rate limiter shared across clients.
	 * @param string          $plugin_version Plugin version embedded in User-Agent.
	 */
	public function __construct(
		private readonly HttpClient $http,
		private readonly LoggerInterface $logger,
		private readonly RateLimiter $rate_limiter,
		private readonly string $plugin_version,
	) {
	}

	/**
	 * Build a new {@see EmagApiClient} bound to the given account.
	 *
	 * @param Account $account Account whose credentials sign outbound requests.
	 *
	 * @return EmagApiClient
	 */
	public function forAccount( Account $account ): EmagApiClient {
		return new EmagApiClient(
			$this->http,
			$this->logger,
			$this->rate_limiter,
			$account,
			$this->plugin_version,
		);
	}
}
