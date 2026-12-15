<?php
/**
 * Resource client for the `measurements/save` endpoint.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\Resource;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClientFactory;

/**
 * Wrapper around `measurements/save`.
 *
 * Measurements describe physical volume (length, width, height, weight)
 * for a given eMAG product id. They are updated infrequently and are
 * not cached client-side.
 */
class MeasurementsClient {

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
	 * Send a `measurements/save` call.
	 *
	 * Expected payload keys per eMAG docs: id, length, width, height, weight.
	 *
	 * @param Account              $account Account whose credentials sign the call.
	 * @param array<string, mixed> $payload Measurements payload.
	 *
	 * @throws \AppForge\EmagWooCommerce\Exceptions\ApiException On invalid input.
	 * @return array<string, mixed> First result row or an empty array.
	 */
	public function save( Account $account, array $payload ): array {
		if ( ! is_int( $payload['id'] ?? null ) || $payload['id'] < 1 || $payload['id'] > 16777215 ) {
			throw new \AppForge\EmagWooCommerce\Exceptions\ApiException( 'Invalid measurement product id.' );
		}
		foreach ( array( 'length', 'width', 'height', 'weight' ) as $key ) {
			if ( ! is_numeric( $payload[ $key ] ?? null ) || $payload[ $key ] < 0 || $payload[ $key ] > 999999 || round( (float) $payload[ $key ], 2 ) !== (float) $payload[ $key ] ) {
				throw new \AppForge\EmagWooCommerce\Exceptions\ApiException( 'Invalid measurement. Use millimeters and grams with up to two decimals.' );
			}
		}
		$results = $this->factory->forAccount( $account )->request( 'measurements', 'save', $payload );
		return $results[0] ?? array();
	}
}
