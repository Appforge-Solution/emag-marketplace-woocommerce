<?php
/**
 * Resource client for the `invoice_categories` endpoint.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\Resource;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClientFactory;

/**
 * Thin wrapper around `invoice/categories`.
 */
class InvoiceCategoriesClient {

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
	 * Read all invoice categories.
	 *
	 * @param Account $account Account.
	 *
	 * @return list<array<string, mixed>>
	 */
	public function read( Account $account ): array {
		return $this->factory->forAccount( $account )->request( 'invoice', 'categories' );
	}
}
