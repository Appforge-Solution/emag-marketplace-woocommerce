<?php
/**
 * Readonly DTO representing a product within an RMA.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Rma;

/**
 * Captures the return-relevant fields for a single product inside an RMA.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly DTO property names are part of the public contract.
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
 */
final readonly class RmaProduct {

	/**
	 * Construct the DTO.
	 *
	 * @param int    $productId     eMAG product id.
	 * @param string $partNumberKey eMAG part_number_key.
	 * @param int    $quantity      Quantity.
	 * @param float  $refundValue     Unit price at sale.
	 * @param string $reason        Per-product reason.
	 */
	public function __construct(
		public int $productId,
		public string $partNumberKey,
		public int $quantity,
		public float $refundValue,
		public string $reason,
	) {
	}

	/**
	 * Hydrate from a raw eMAG API row.
	 *
	 * @param array<string, mixed> $row Raw API row.
	 *
	 * @return self
	 */
	public static function fromApiRow( array $row ): self {
		return new self(
			isset( $row['product_id'] ) && is_scalar( $row['product_id'] ) ? (int) $row['product_id'] : 0,
			isset( $row['part_number_key'] ) && is_scalar( $row['part_number_key'] ) ? (string) $row['part_number_key'] : '',
			isset( $row['quantity'] ) && is_scalar( $row['quantity'] ) ? (int) $row['quantity'] : 1,
			isset( $row['refund_value'] ) && is_scalar( $row['refund_value'] ) ? (float) $row['refund_value'] : 0.0,
			isset( $row['return_reason'] ) && is_scalar( $row['return_reason'] ) ? (string) $row['return_reason'] : '',
		);
	}
}
