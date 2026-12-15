<?php
/**
 * Resource client for the `invoice` endpoints.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\Resource;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClientFactory;

/**
 * Thin wrapper around `invoice/read`.
 */
class InvoiceClient {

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
	 * Read a page of invoices.
	 *
	 * @param Account              $account  Account.
	 * @param array<string, mixed> $filters  Filters.
	 * @param int                  $page     1-based page.
	 * @param int                  $per_page Page size.
	 *
	 * @return list<array<string, mixed>>
	 */
	public function read( Account $account, array $filters = array(), int $page = 1, int $per_page = 100 ): array {
		$payload = array_merge(
			$filters,
			array(
				'currentPage'  => $page,
				'itemsPerPage' => $per_page,
			)
		);
		return $this->factory->forAccount( $account )->request( 'invoice', 'read', $payload );
	}
}
