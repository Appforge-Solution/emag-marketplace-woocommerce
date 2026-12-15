<?php
/**
 * Prevents WC from decrementing stock a second time for eMAG orders.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Orders;

use WC_Order;

/**
 * Filter callback for `woocommerce_can_reduce_order_stock`.
 *
 * The eMAG marketplace already reserves / removes stock on its side;
 * WC shouldn't subtract the quantity a second time when the matching
 * order lands locally.
 */
final class StockGuard {

	/**
	 * Return false when the order carries an `_emag_account_id` meta.
	 *
	 * @param bool     $reduce Current filter value (WC default).
	 * @param WC_Order $order  Order being evaluated.
	 *
	 * @return bool
	 */
	public function shouldReduceStock( bool $reduce, WC_Order $order ): bool {
		$account_id = $order->get_meta( '_emag_account_id' );
		if ( '' !== (string) ( is_scalar( $account_id ) ? $account_id : '' ) ) {
			return false;
		}
		return $reduce;
	}
}
