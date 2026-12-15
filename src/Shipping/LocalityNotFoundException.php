<?php
/**
 * Raised when a WC shipping address cannot be mapped to an eMAG locality.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Shipping;

use AppForge\EmagWooCommerce\Exceptions\EmagException;

/**
 * Thrown by {@see LocalityResolver::resolve()} when neither the
 * shipping city nor zipcode matches any entry in the account's
 * platform locality list.
 *
 * Callers (currently {@see AwbService}) translate this into a
 * user-readable {@see \AppForge\EmagWooCommerce\Exceptions\ApiException}
 * so the admin UI can surface a friendly notice instead of a 500.
 */
class LocalityNotFoundException extends EmagException {

	/**
	 * Construct the exception.
	 *
	 * @param string $city    Shipping city from the WC order.
	 * @param string $zipcode Shipping zipcode from the WC order.
	 */
	public function __construct( private readonly string $city, private readonly string $zipcode ) {
		parent::__construct(
			sprintf( 'No eMAG locality matched shipping address (city="%s", zipcode="%s").', $city, $zipcode )
		);
	}

	/**
	 * Shipping city that failed to match.
	 *
	 * @return string
	 */
	public function city(): string {
		return $this->city;
	}

	/**
	 * Shipping zipcode that failed to match.
	 *
	 * @return string
	 */
	public function zipcode(): string {
		return $this->zipcode;
	}
}
