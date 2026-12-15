<?php
/**
 * Resource client for the lightweight `offer/save` endpoint.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\Resource;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClientFactory;

/**
 * Lightweight offer update helper.
 *
 * `offer/save` only touches price/stock/handling-time/status-style
 * fields on an existing attached offer; product-level fields go
 * through {@see ProductOfferClient::save()} instead.
 */
class OfferClient {

	/**
	 * Construct the client.
	 *
	 * @param EmagApiClientFactory $factory Factory producing per-account API clients.
	 */
	public function __construct(
		private readonly EmagApiClientFactory $factory,
	) {
	}

	/**
	 * Send an `offer/save` call.
	 *
	 * Supported payload fields: id, sale_price, stock[], handling_time[],
	 * status, vat_id, currency_type, recommended_price,
	 * min_sale_price, max_sale_price.
	 *
	 * @param Account              $account Account whose credentials sign the call.
	 * @param array<string, mixed> $payload Offer fields.
	 *
	 * @throws \AppForge\EmagWooCommerce\Exceptions\ApiException On invalid input.
	 * @return array<string, mixed> First result row or an empty array.
	 */
	public function save( Account $account, array $payload ): array {
		$allowed = array( 'id', 'sale_price', 'recommended_price', 'min_sale_price', 'max_sale_price', 'currency_type', 'stock', 'handling_time', 'vat_id', 'status' );
		if ( array_diff( array_keys( $payload ), $allowed ) || ! is_int( $payload['id'] ?? null ) || $payload['id'] < 1 || $payload['id'] > 16777215
			|| ( isset( $payload['status'] ) && ! in_array( $payload['status'], array( 0, 1, 2 ), true ) )
			|| ( isset( $payload['sale_price'] ) && ( ! is_numeric( $payload['sale_price'] ) || $payload['sale_price'] <= 0 ) ) ) {
			throw new \AppForge\EmagWooCommerce\Exceptions\ApiException( 'Invalid lightweight offer update.' );
		}
		$results = $this->factory->forAccount( $account )->request( 'offer', 'save', $payload );
		return $results[0] ?? array();
	}
}
