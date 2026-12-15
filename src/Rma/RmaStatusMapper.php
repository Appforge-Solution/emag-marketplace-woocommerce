<?php
/**
 * Allowed transitions, terminal flags, and WC notes for RMA statuses.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Rma;

/**
 * Pure helper that encodes the RMA state machine: which transitions
 * are allowed, which statuses are terminal (stop polling / create
 * refund), and what to write in the WC order note.
 */
final class RmaStatusMapper {

	/**
	 * Return the list of statuses a given RMA status may transition to.
	 *
	 * @param RmaStatus $status Current status.
	 *
	 * @return list<RmaStatus>
	 */
	public function allowedTransitions( RmaStatus $status ): array {
		return match ( $status ) {
			RmaStatus::New => array( RmaStatus::Approved, RmaStatus::Cancelled ),
			RmaStatus::Approved => array( RmaStatus::Received, RmaStatus::Cancelled ),
			RmaStatus::Received => array( RmaStatus::Refused, RmaStatus::Finalised ),
			default => array(),
		};
	}

	/**
	 * Check whether processing has ended.
	 *
	 * @param RmaStatus $status Current status.
	 * @return bool
	 */
	public function isTerminal( RmaStatus $status ): bool {
		return in_array( $status, array( RmaStatus::Refused, RmaStatus::Cancelled, RmaStatus::Finalised ), true );
	}

	/**
	 * Check status eligibility for recording a marketplace refund.
	 *
	 * @param RmaStatus $status Current status.
	 * @return bool
	 */
	public function shouldRefund( RmaStatus $status ): bool {
		return RmaStatus::Finalised === $status;
	}

	/**
	 * Build an order note.
	 *
	 * @param RmaStatus $status Current status.
	 * @return string
	 */
	public function toWcNote( RmaStatus $status ): string {
		return 'eMAG RMA ' . $status->label();
	}
}
