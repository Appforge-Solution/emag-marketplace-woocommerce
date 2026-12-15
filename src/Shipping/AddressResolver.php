<?php
/**
 * Resolves eMAG pickup / return address ids per account.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Shipping;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\Resource\AddressesClient;

/**
 * Wraps the cached {@see AddressesClient} to produce the pickup and
 * return address ids an AWB needs.
 *
 * Picks the first address with `type = 'pickup'` for pickup and the
 * first with `type = 'return'` for return.
 */
class AddressResolver {

	/**
	 * Construct the resolver.
	 *
	 * @param AddressesClient $addresses Addresses client (reference-cached).
	 */
	public function __construct(
		private readonly AddressesClient $addresses,
	) {
	}

	/**
	 * Resolve the pickup address id for an account.
	 *
	 * @param Account $account Account.
	 *
	 * @return int|string|null
	 */
	public function pickupAddressId( Account $account ): int|string|null {
		return $this->findByType( $account, array( 'pickup', 'warehouse' ) );
	}

	/**
	 * Resolve the return address id for an account.
	 *
	 * @param Account $account Account.
	 *
	 * @return int|string|null
	 */
	public function returnAddressId( Account $account ): int|string|null {
		return $this->findByType( $account, array( 'return' ) );
	}

	/**
	 * Locate the first address matching any of the supplied types.
	 *
	 * @param Account       $account Account.
	 * @param array<string> $types   Acceptable `type` values.
	 *
	 * @return int|string|null
	 */
	private function findByType( Account $account, array $types ): int|string|null {
		$fallback = null;
		foreach ( $this->addresses->read( $account ) as $address ) {
			// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Readonly property name is part of the Address DTO public contract.
			if ( in_array( $address->addressType, $types, true ) ) {
				if ( $address->is_default ) {
					return $address->id;
				}
				$fallback ??= $address->id;
			}
		}
		return $fallback;
	}
}
