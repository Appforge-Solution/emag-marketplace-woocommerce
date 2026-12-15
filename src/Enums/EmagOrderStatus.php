<?php
/**
 * Order status enum mirroring eMAG API codes.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Enums;

/**
 * Order status codes as defined by the eMAG marketplace API.
 */
enum EmagOrderStatus: int {

	case Canceled   = 0;
	case New        = 1;
	case InProgress = 2;
	case Prepared   = 3;
	case Finalized  = 4;
	case Returned   = 5;

	/**
	 * Whether the status represents a terminal state (no further transitions).
	 *
	 * @return bool
	 */
	public function isTerminal(): bool {
		return match ( $this ) {
			self::Returned => true,
			default => false,
		};
	}

	/**
	 * Human-readable label for display in the admin UI.
	 *
	 * @return string
	 */
	public function label(): string {
		return match ( $this ) {
			self::Canceled   => 'Canceled',
			self::New        => 'New',
			self::InProgress => 'In progress',
			self::Prepared   => 'Prepared',
			self::Finalized  => 'Finalized',
			self::Returned   => 'Returned',
		};
	}
}
