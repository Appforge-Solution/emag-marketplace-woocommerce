<?php
/**
 * Resource client for the `rma` endpoints.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\Resource;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClientFactory;

/**
 * Thin wrapper around `rma/{action}` endpoints: read / save / count.
 */
class RmaClient {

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
	 * Read a page of RMAs.
	 *
	 * @param Account              $account  Account whose credentials sign the call.
	 * @param array<string, mixed> $filters  Additional filters.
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
		return $this->factory->forAccount( $account )->request( 'rma', 'read', $payload );
	}

	/**
	 * Save an RMA.
	 *
	 * @param Account              $account Account whose credentials sign the call.
	 * @param array<string, mixed> $payload Fields.
	 *
	 * @throws \AppForge\EmagWooCommerce\Exceptions\ApiException On invalid input.
	 * @return array<string, mixed>
	 */
	public function save( Account $account, array $payload ): array {
		if ( ! isset( $payload['emag_id'], $payload['order_id'] ) || ! in_array( $payload['type'] ?? null, array( 2, 3 ), true ) || ! in_array( $payload['request_status'] ?? null, array( 2, 3, 4, 5, 6, 7 ), true ) ) {
			throw new \AppForge\EmagWooCommerce\Exceptions\ApiException( 'Invalid return request identifiers or status.' );
		}
		$results = $this->factory->forAccount( $account )->request( 'rma', 'save', $payload + array( 'currency' => $account->platform->defaultCurrency()->value ) );
		return $results[0] ?? array();
	}

	/**
	 * Count RMAs matching the supplied filters.
	 *
	 * @param Account              $account Account whose credentials sign the call.
	 * @param array<string, mixed> $filters Filters.
	 *
	 * @return int
	 */
	public function count( Account $account, array $filters = array() ): int {
		$results = $this->factory->forAccount( $account )->request( 'rma', 'count', $filters );
		$row     = $results[0] ?? array();
		$count   = $row['noOfItems'] ?? ( $row['count'] ?? 0 );
		return is_scalar( $count ) ? (int) $count : 0;
	}
}
