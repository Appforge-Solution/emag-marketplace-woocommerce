<?php
/**
 * Resource client for the `product_offer` endpoints.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\Resource;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClientFactory;

/**
 * Thin wrapper around `product_offer/save`, `product_offer/read`,
 * `product_offer/count`.
 *
 * Unlike the reference clients, product offers are not cached — every
 * call dispatches through the per-account {@see \AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClient}.
 */
class ProductOfferClient {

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
	 * Send a full `product_offer/save` call.
	 *
	 * @param Account              $account Account whose credentials sign the call.
	 * @param array<string, mixed> $payload Normalised product offer payload.
	 *
	 * @throws \AppForge\EmagWooCommerce\Exceptions\ApiException On invalid input.
	 * @return array<string, mixed> First result row, or an empty array when the
	 *                              envelope had no body (eMAG sometimes returns
	 *                              an empty `results` list on success).
	 */
	public function save( Account $account, array $payload ): array {
		if ( ! is_int( $payload['id'] ?? null ) || $payload['id'] < 1 || $payload['id'] > 16777215 ) {
			throw new \AppForge\EmagWooCommerce\Exceptions\ApiException( 'Invalid seller product id.' );
		}
		if ( isset( $payload['part_number_key'], $payload['ean'] ) || isset( $payload['weight'] ) || isset( $payload['currency'] ) ) {
			throw new \AppForge\EmagWooCommerce\Exceptions\ApiException( 'Invalid product fields or conflicting EAN and part number key.' );
		}
		if ( isset( $payload['green_tax'] ) && \AppForge\EmagWooCommerce\Enums\Platform::RO !== $account->platform ) {
			throw new \AppForge\EmagWooCommerce\Exceptions\ApiException( 'Green tax is only available on eMAG Romania.' );
		}
		$results = $this->factory->forAccount( $account )->request( 'product_offer', 'save', $payload );
		return $results[0] ?? array();
	}

	/**
	 * Read a page of `product_offer/read` rows.
	 *
	 * @param Account              $account  Account whose credentials sign the call.
	 * @param int                  $page     1-based pagination page.
	 * @param int                  $per_page Page size (eMAG caps at 100).
	 * @param array<string, mixed> $filters  Extra filters merged into the payload.
	 *
	 * @return list<array<string, mixed>>
	 */
	public function read( Account $account, int $page = 1, int $per_page = 100, array $filters = array() ): array {
		$payload = array_merge(
			$filters,
			array(
				'currentPage'  => $page,
				'itemsPerPage' => $per_page,
			)
		);
		return $this->factory->forAccount( $account )->request( 'product_offer', 'read', $payload );
	}

	/**
	 * Fetch `product_offer/count` total.
	 *
	 * @param Account              $account Account whose credentials sign the call.
	 * @param array<string, mixed> $filters Extra filters merged into the payload.
	 *
	 * @return int
	 */
	public function count( Account $account, array $filters = array() ): int {
		$results = $this->factory->forAccount( $account )->request( 'product_offer', 'count', $filters );
		$row     = $results[0] ?? array();
		$count   = $row['noOfItems'] ?? ( $row['count'] ?? 0 );
		return is_scalar( $count ) ? (int) $count : 0;
	}
}
