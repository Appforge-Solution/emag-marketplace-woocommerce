<?php
/**
 * Resource client for `smart-deals-price-check`.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\Resource;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClientFactory;

/**
 * Thin wrapper around the Smart Deals price-check endpoint.
 *
 * EMag uses a hyphenated resource key here; the endpoint returns the
 * badge eligibility and target price for a given product id.
 */
class SmartDealsClient {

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
	 * Look up Smart Deals badge eligibility + target price for a product.
	 *
	 * @param Account $account    Account.
	 * @param int     $product_id eMAG product id.
	 *
	 * @return array<string, mixed>|null
	 */
	public function priceCheck( Account $account, int $product_id ): ?array {
		$results = $this->factory->forAccount( $account )->request( 'smart-deals-price-check', 'read', array( 'productId' => $product_id ) );
		return $results[0] ?? null;
	}
}
