<?php
/**
 * Creates a WC refund from an eMAG RMA.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Rma;

use AppForge\EmagWooCommerce\Support\LoggerInterface;
use RuntimeException;
use WC_Order;

/**
 * Translates an eMAG RMA into a HPOS-compatible WC refund via
 * `wc_create_refund`.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties.
 */
class WcRefundLinker {

	/**
	 * Construct the linker.
	 *
	 * @param LoggerInterface $logger Logger.
	 */
	public function __construct(
		private readonly LoggerInterface $logger,
	) {
	}

	/**
	 * Build + create a WC refund for a given RMA.
	 *
	 * @param WC_Order $order    Parent WC order.
	 * @param Rma      $rma      eMAG RMA.
	 * @param array    $products Products to refund.
	 * @phpstan-param list<RmaProduct> $products
	 *
	 * @return int WC refund id.
	 *
	 * @throws RuntimeException When `wc_create_refund` is unavailable or fails.
	 */
	public function createRefund( WC_Order $order, Rma $rma, array $products ): int {
		if ( ! function_exists( 'wc_create_refund' ) ) {
			throw new RuntimeException( 'wc_create_refund() is unavailable' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Developer-facing log string.
		}

		$total = 0.0;
		foreach ( $products as $product ) {
			if ( $product->refundValue <= 0 ) {
				throw new RuntimeException( 'Missing marketplace refund amount.' );
			}
			$total += $product->refundValue;
		}
		if ( $total <= 0 || 3 !== $rma->returnType || RmaStatus::Finalised->value !== $rma->status ) {
			throw new RuntimeException( 'No finalized monetary refund to record.' );
		}
		foreach ( $order->get_refunds() as $existing ) {
			if ( (string) $rma->emagId === $existing->get_meta( '_emag_rma_id' ) ) {
				return $existing->get_id();
			}
		}

		$mapper = new RmaStatusMapper();
		$status = RmaStatus::tryFrom( $rma->status ) ?? RmaStatus::New;
		$reason = $mapper->toWcNote( $status ) . ' (eMAG RMA #' . $rma->emagId . ')';

		$args = array(
			'order_id'       => $order->get_id(),
			'amount'         => number_format( $total, 2, '.', '' ),
			'reason'         => $reason,
			'line_items'     => array(),
			'refund_payment' => false,
		);

		$this->logger->info(
			'WcRefundLinker: creating refund',
			array(
				'wc_order_id' => $order->get_id(),
				'emag_rma_id' => $rma->emagId,
				'amount'      => $total,
			)
		);

		$refund = wc_create_refund( $args );
		if ( $refund instanceof \WP_Error ) {
			$message = method_exists( $refund, 'get_error_message' ) ? (string) $refund->get_error_message() : 'error';
			throw new RuntimeException( 'wc_create_refund failed: ' . $message ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Developer-facing log string.
		}
		if ( is_object( $refund ) && method_exists( $refund, 'get_id' ) ) {
			$refund->update_meta_data( '_emag_rma_id', (string) $rma->emagId );
			$refund->save();
			return (int) $refund->get_id();
		}

		throw new RuntimeException( 'wc_create_refund returned no refund object' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Developer-facing log string.
	}
}
