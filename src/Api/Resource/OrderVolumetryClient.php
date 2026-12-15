<?php
/**
 * Resource client for the `order/volumetry` endpoint.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\Resource;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClientFactory;

/**
 * Thin wrapper around `order/volumetry/read`, used by the Shipping
 * module to obtain package dimension / weight suggestions per order.
 */
class OrderVolumetryClient {

	/**
	 * Construct the client.
	 *
	 * @param EmagApiClientFactory $factory API client factory.
	 */
	public function __construct(
		private readonly EmagApiClientFactory $factory,
	) {
	}

	/**
	 * Read volumetry rows.
	 *
	 * @param Account              $account Account whose credentials sign the call.
	 * @param array<string, mixed> $filters Filters (e.g. `order_id`).
	 *
	 * @throws \AppForge\EmagWooCommerce\Exceptions\ApiException On invalid input.
	 * @return list<array<string, mixed>>
	 */
	public function read( Account $account, array $filters = array() ): array {
		if ( ! is_numeric( $filters['order_id'] ?? null ) || $filters['order_id'] < 1 || $filters['order_id'] > 4294967295 || ! in_array( $filters['type'] ?? 3, array( 2, 3 ), true ) ) {
			throw new \AppForge\EmagWooCommerce\Exceptions\ApiException( 'Invalid order volumetry filter.' );
		}
		return $this->factory->forAccount( $account )->request( 'order/volumetry', 'read', $filters );
	}
}
