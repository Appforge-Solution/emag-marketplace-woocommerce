<?php
/**
 * Readonly DTO representing an eMAG RMA.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Rma;

/**
 * Represents a single RMA request from the eMAG API.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly DTO property names are part of the public contract.
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
 */
final readonly class Rma {

	/**
	 * Construct the DTO.
	 *
	 * @param int               $emagId   eMAG RMA id.
	 * @param int               $orderId  eMAG order id this RMA is against.
	 * @param int               $status   Status code.
	 * @param string            $reason   Customer-provided reason.
	 * @param array<RmaProduct> $products Products included in the return.
	 * @param int|null          $returnType Requested remedy.
	 */
	public function __construct(
		public int $emagId,
		public int $orderId,
		public int $status,
		public string $reason,
		public array $products,
		public ?int $returnType = null,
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
		$products = array();
		if ( isset( $row['products'] ) && is_array( $row['products'] ) ) {
			foreach ( $row['products'] as $p ) {
				if ( is_array( $p ) ) {
					$products[] = RmaProduct::fromApiRow( $p );
				}
			}
		}
		return new self(
			isset( $row['emag_id'] ) && is_scalar( $row['emag_id'] ) ? (int) $row['emag_id'] : 0,
			isset( $row['order_id'] ) && is_scalar( $row['order_id'] ) ? (int) $row['order_id'] : 0,
			isset( $row['request_status'] ) && is_scalar( $row['request_status'] ) ? (int) $row['request_status'] : 1,
			isset( $row['return_reason'] ) && is_scalar( $row['return_reason'] ) ? (string) $row['return_reason'] : '',
			$products,
			is_numeric( $row['return_type'] ?? null ) ? (int) $row['return_type'] : null,
		);
	}
}
