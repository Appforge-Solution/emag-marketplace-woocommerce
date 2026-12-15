<?php
/**
 * Resource client for the `customer-invoice` endpoint.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\Resource;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClientFactory;

/**
 * Thin wrapper around `customer-invoice/read`.
 */
class CustomerInvoiceClient {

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
	 * Read customer-invoice rows.
	 *
	 * @param Account              $account Account.
	 * @param array<string, mixed> $filters Filters.
	 *
	 * @return list<array<string, mixed>>
	 */
	public function read( Account $account, array $filters = array() ): array {
		return $this->factory->forAccount( $account )->request( 'customer-invoice', 'read', $filters );
	}
}
