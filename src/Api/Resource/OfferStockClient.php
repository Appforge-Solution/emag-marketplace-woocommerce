<?php
/**
 * Resource client for the `offer_stock/{id}` endpoint.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\Resource;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClientFactory;

/**
 * Thin wrapper around the fast-path stock update endpoint.
 *
 * `PATCH /offer_stock/{emagProductId}` updates only the stock value on a
 * previously-attached offer. This endpoint embeds the resource id in
 * the URL (not the payload), so it's dispatched via
 * {@see \AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClient::request()}.
 */
class OfferStockClient {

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
	 * Push a new stock value for a given offer.
	 *
	 * @param Account $account           Account whose credentials sign the call.
	 * @param int     $emag_product_id   eMAG product / offer id the stock applies to.
	 * @param int     $stock             New stock level.
	 * @param int     $warehouse_id      Warehouse id (defaults to 1, the primary warehouse).
	 *
	 * @throws \AppForge\EmagWooCommerce\Exceptions\ApiException On invalid stock.
	 * @return void
	 */
	public function save( Account $account, int $emag_product_id, int $stock, int $warehouse_id = 1 ): void {
		if ( $emag_product_id < 1 || $emag_product_id > 16777215 || $stock < 0 || $stock > 65535 || $warehouse_id < 1 ) {
			throw new \AppForge\EmagWooCommerce\Exceptions\ApiException( 'Invalid stock update.' );
		}
		$payload = array(
			'stock' => array(
				array(
					'warehouse_id' => $warehouse_id,
					'value'        => $stock,
				),
			),
		);
		$this->factory->forAccount( $account )->request( 'offer_stock', (string) $emag_product_id, $payload );
	}
}
