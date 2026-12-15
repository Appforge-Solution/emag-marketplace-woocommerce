<?php
/**
 * Currency enum supported by eMAG marketplaces.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Enums;

/**
 * ISO 4217 currency codes used across supported eMAG platforms.
 */
enum Currency: string {

	case RON = 'RON';
	case HUF = 'HUF';
	case BGN = 'BGN';
	case EUR = 'EUR';
}
