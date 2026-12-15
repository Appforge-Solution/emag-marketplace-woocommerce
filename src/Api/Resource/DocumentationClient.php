<?php
/**
 * Resource client for the `documentation` endpoints.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\Resource;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClientFactory;

/**
 * Thin wrapper around `documentation/find_by_eans`.
 *
 * Used by the EAN matcher to discover eMAG product ids (and
 * associated category / brand metadata) for a batch of barcodes
 * before publishing an offer.
 */
class DocumentationClient {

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
	 * Look up existing eMAG product docs for a batch of EANs.
	 *
	 * @param Account $account Account whose credentials sign the call.
	 * @param array   $eans    EAN codes to search.
	 * @phpstan-param list<string> $eans
	 *
	 * @return list<array<string, mixed>>
	 */
	public function findByEans( Account $account, array $eans ): array {
		$rows = array();
		foreach ( array_chunk( $eans, 100 ) as $codes ) {
			$batch = $this->factory->forAccount( $account )->request( 'documentation/find_by_eans', 'read', array( 'eans' => $codes ) );
			$rows  = array_merge( $rows, $batch );
		}
		return $rows;
	}
}
