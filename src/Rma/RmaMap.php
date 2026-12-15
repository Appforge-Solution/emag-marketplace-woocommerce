<?php
/**
 * Readonly DTO mirroring a row in the emag_rma_map table.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Rma;

use DateTimeImmutable;
use Exception;

/**
 * Binds an eMAG RMA id to a WooCommerce order (and optional WC refund)
 * within an account.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly DTO property names are part of the public contract.
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
 */
final readonly class RmaMap {

	/**
	 * Construct the DTO.
	 *
	 * @param int|null               $id           Primary key.
	 * @param int                    $accountId    Account id.
	 * @param int                    $emagRmaId    eMAG RMA id.
	 * @param int                    $wcOrderId    WC order id.
	 * @param int|null               $wcRefundId   WC refund id once linked.
	 * @param int                    $status       Status code (maps to RmaStatus).
	 * @param DateTimeImmutable      $lastSyncedAt Timestamp of last sync.
	 * @param DateTimeImmutable|null $createdAt    Creation timestamp.
	 */
	public function __construct(
		public ?int $id,
		public int $accountId,
		public int $emagRmaId,
		public int $wcOrderId,
		public ?int $wcRefundId,
		public int $status,
		public DateTimeImmutable $lastSyncedAt,
		public ?DateTimeImmutable $createdAt,
	) {
	}

	/**
	 * Hydrate from a raw DB row.
	 *
	 * @param array<string, mixed> $row Row array from wpdb.
	 *
	 * @return self
	 *
	 * @throws Exception When a DATETIME column is malformed.
	 */
	public static function fromRow( array $row ): self {
		$last    = isset( $row['last_synced_at'] ) && is_string( $row['last_synced_at'] )
			? new DateTimeImmutable( $row['last_synced_at'] )
			: new DateTimeImmutable( 'now' );
		$created = isset( $row['created_at'] ) && is_string( $row['created_at'] ) && '' !== $row['created_at']
			? new DateTimeImmutable( $row['created_at'] )
			: null;

		return new self(
			isset( $row['id'] ) && is_scalar( $row['id'] ) ? (int) $row['id'] : null,
			isset( $row['account_id'] ) && is_scalar( $row['account_id'] ) ? (int) $row['account_id'] : 0,
			isset( $row['emag_rma_id'] ) && is_scalar( $row['emag_rma_id'] ) ? (int) $row['emag_rma_id'] : 0,
			isset( $row['wc_order_id'] ) && is_scalar( $row['wc_order_id'] ) ? (int) $row['wc_order_id'] : 0,
			isset( $row['wc_refund_id'] ) && is_scalar( $row['wc_refund_id'] ) ? (int) $row['wc_refund_id'] : null,
			isset( $row['status'] ) && is_scalar( $row['status'] ) ? (int) $row['status'] : 1,
			$last,
			$created,
		);
	}
}
