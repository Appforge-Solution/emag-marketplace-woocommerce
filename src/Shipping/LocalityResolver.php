<?php
/**
 * Resolves eMAG locality_id for a WC order's shipping city / zipcode.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Shipping;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\Resource\LocalityClient;

/**
 * Maps a (city, zipcode) pair to an eMAG `locality_id` by matching
 * against the cached locality list for the account's platform.
 */
class LocalityResolver {

	/**
	 * Construct the resolver.
	 *
	 * @param LocalityClient $localities Locality client (reference-cached).
	 */
	public function __construct(
		private readonly LocalityClient $localities,
	) {
	}

	/**
	 * Resolve a locality id for a WC shipping (city, zipcode) pair.
	 *
	 * Throws {@see LocalityNotFoundException} when neither the city nor
	 * the zipcode matches any entry in the cached locality list. Callers
	 * that want to tolerate missing addresses should catch explicitly.
	 *
	 * @param Account $account Account (drives platform / country).
	 * @param string  $city    Shipping city from the order.
	 * @param string  $zipcode Shipping zipcode from the order.
	 *
	 * @return int
	 *
	 * @throws LocalityNotFoundException When no locality matches.
	 */
	public function resolve( Account $account, string $city, string $zipcode ): int {
		$city    = trim( $city );
		$zipcode = trim( $zipcode );
		if ( '' === $city && '' === $zipcode ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Developer-facing diagnostic; final user-visible rendering escapes via esc_html.
			throw new LocalityNotFoundException( $city, $zipcode );
		}

		$name    = '' === $city ? null : $city;
		$rows    = $this->localities->read( $account, null, 1, 100, $name );
		$matches = array();
		foreach ( $rows as $locality ) {
			if ( '' !== $zipcode && null !== $locality->zipcode && $locality->zipcode === $zipcode ) {
				return $locality->id;
			}
			if ( '' !== $city && 0 === strcasecmp( $locality->name, $city ) ) {
				$matches[] = $locality->id;
			}
		}
		if ( 1 !== count( $matches ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Developer-facing diagnostic; final user-visible rendering escapes via esc_html.
			throw new LocalityNotFoundException( $city, $zipcode );
		}
		return $matches[0];
	}
}
