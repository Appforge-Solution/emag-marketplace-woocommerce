<?php
/**
 * Int-backed enum for eMAG RMA statuses.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Rma;

/**
 * Marketplace request_status codes from section 7.
 */
enum RmaStatus: int {
	case Incomplete = 1;
	case New        = 2;
	case Approved   = 3;
	case Refused    = 4;
	case Cancelled  = 5;
	case Received   = 6;
	case Finalised  = 7;

	/**
	 * Marketplace status label.
	 *
	 * @return string
	 */
	public function label(): string {
		return match ( $this ) {
			self::Incomplete => 'Incomplete',
			self::New => 'New',
			self::Approved => 'Acknowledged',
			self::Refused => 'Refused',
			self::Cancelled => 'Cancelled',
			self::Received => 'Received',
			self::Finalised => 'Finalised',
		};
	}
}
