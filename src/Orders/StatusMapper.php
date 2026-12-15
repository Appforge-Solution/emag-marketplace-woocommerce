<?php
/**
 * Maps an eMAG order status onto a WooCommerce order status slug.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Orders;

use AppForge\EmagWooCommerce\Enums\EmagOrderStatus;

/**
 * Pure mapping layer between {@see EmagOrderStatus} and the WC
 * order status slug (without the `wc-` prefix — WC's
 * {@see \WC_Order::set_status()} prepends `wc-` automatically).
 */
final class StatusMapper {

	/**
	 * Translate an eMAG status to a WC status slug (no `wc-` prefix).
	 *
	 * @param EmagOrderStatus $status eMAG status code.
	 *
	 * @return string
	 */
	public function emagToWc( EmagOrderStatus $status ): string {
		return match ( $status ) {
			EmagOrderStatus::Canceled   => 'cancelled',
			EmagOrderStatus::New        => StatusRegistrar::STATUS_NEW,
			EmagOrderStatus::InProgress => 'processing',
			EmagOrderStatus::Prepared   => StatusRegistrar::STATUS_PREPARED,
			EmagOrderStatus::Finalized  => 'completed',
			EmagOrderStatus::Returned   => StatusRegistrar::STATUS_RETURNED,
		};
	}
}
