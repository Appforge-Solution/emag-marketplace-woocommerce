<?php
/**
 * Resource client for the `awb/package` endpoints.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\Resource;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClientFactory;

/**
 * Thin wrapper around the `awb/package` endpoints.
 *
 * Packages are referenced by AWBs; this client exposes the two actions
 * the Shipping module needs: save and read.
 */
class AwbPackageClient {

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
	 * Send an `awb/package/save` call.
	 *
	 * @param Account                   $account Account whose credentials sign the call.
	 * @param list<array<string,mixed>> $payload Complete package list.
	 * @return list<array<string,mixed>>
	 * @throws \InvalidArgumentException For an incomplete package.
	 */
	public function save( Account $account, array $payload ): array {
		if ( empty( $payload ) || ! array_is_list( $payload ) ) {
			throw new \InvalidArgumentException( 'Supply the full package list.' );
		}
		foreach ( $payload as $package ) {
			if ( ! is_string( $package['label'] ?? null ) || strlen( $package['label'] ) > 5 || ! is_bool( $package['is_default'] ?? null ) ) {
				throw new \InvalidArgumentException( 'Invalid package settings.' );
			}
			foreach ( array( 'width', 'length', 'height', 'weight' ) as $field ) {
				if ( ! is_numeric( $package[ $field ] ?? null ) || $package[ $field ] < 0 || $package[ $field ] > 99999 ) {
					throw new \InvalidArgumentException( 'Invalid package dimension.' );
				}
			}
		}
		return $this->factory->forAccount( $account )->request( 'awb/package', 'save', $payload );
	}

	/**
	 * Read all package presets.
	 *
	 * @param Account $account Marketplace account.
	 * @return list<array<string,mixed>>
	 */
	public function read( Account $account ): array {
		return $this->factory->forAccount( $account )->request( 'awb/package', 'read' );
	}
}
