<?php
/**
 * Resource client for the `awb` endpoints.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\Resource;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClientFactory;
use AppForge\EmagWooCommerce\Exceptions\ApiException;

/**
 * Thin wrapper around the `awb/{action}` endpoints: save / read / PDF
 * / ZPL. Binary endpoints (PDF/ZPL) are fetched via a separate HTTP
 * pass because the response is not a JSON envelope.
 */
class AwbClient {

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
	 * Send an `awb/save` call.
	 *
	 * @param Account              $account Account whose credentials sign the call.
	 * @param array<string, mixed> $payload AWB fields (order_id, sender, receiver, packages…).
	 *
	 * @return array<string, mixed> First result row or an empty array.
	 */
	public function save( Account $account, array $payload ): array {
		$results = $this->factory->forAccount( $account )->request( 'awb', 'save', $payload + array( 'currency' => $account->platform->defaultCurrency()->value ) );
		return $results[0] ?? array();
	}

	/**
	 * Read an AWB by id.
	 *
	 * @param Account $account Account whose credentials sign the call.
	 * @param int     $awb_id  eMAG AWB id to read.
	 *
	 * @return array<string, mixed>|null Row or null if not found.
	 */
	public function read( Account $account, int $awb_id ): ?array {
		$results = $this->factory->forAccount( $account )->request( 'awb', 'read', array( 'emag_id' => $awb_id ) );
		return $results[0] ?? null;
	}

	/**
	 * Fetch the PDF for an AWB.
	 *
	 * @param Account $account Account whose credentials sign the call.
	 * @param int     $awb_id  eMAG AWB id.
	 *
	 * @return string Raw PDF bytes.
	 *
	 * @throws ApiException When the HTTP call fails or returns non-2xx.
	 */
	public function readPdf( Account $account, int $awb_id ): string {
		return $this->factory->forAccount( $account )->label( $awb_id, false );
	}

	/**
	 * Fetch the ZPL label for an AWB.
	 *
	 * @param Account $account Account whose credentials sign the call.
	 * @param int     $awb_id  eMAG AWB id.
	 *
	 * @return string Raw ZPL content.
	 *
	 * @throws ApiException When the HTTP call fails or returns non-2xx.
	 */
	public function readZpl( Account $account, int $awb_id ): string {
		return $this->factory->forAccount( $account )->label( $awb_id, true );
	}
}
