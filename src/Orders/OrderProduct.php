<?php
/**
 * Readonly value object for a product line in an eMAG order.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Orders;

/**
 * One product line from `order/read`.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly property names are part of the DTO public contract.
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
 */
final readonly class OrderProduct {

	/**
	 * Construct an OrderProduct DTO.
	 *
	 * @param int|null                    $id                 eMAG line id.
	 * @param string|null                 $productId          eMAG part_number_key.
	 * @param string|null                 $mktId              Marketplace offer id.
	 * @param string|null                 $name               Product name.
	 * @param int                         $status             Line status code.
	 * @param string|null                 $extPartNumber      External part number.
	 * @param string|null                 $partNumber         Seller part number (SKU).
	 * @param int                         $quantity           Current quantity.
	 * @param int                         $initialQty         Initial quantity.
	 * @param int                         $stornoQty          Cancelled quantity.
	 * @param int                         $reservedQty        Reserved quantity.
	 * @param float                       $salePrice          Sale price per unit.
	 * @param float|null                  $originalPrice      Original price per unit.
	 * @param float|null                  $vat                VAT ratio (0..1).
	 * @param string|null                 $currency           ISO currency code.
	 * @param string|null                 $created            Created-at timestamp.
	 * @param string|null                 $modified           Modified-at timestamp.
	 * @param array<string, mixed>|string $details            Line details.
	 * @param array<int, mixed>           $recycleWarranties  Recycle / warranty records.
	 */
	public function __construct(
		public ?int $id,
		public ?string $productId,
		public ?string $mktId,
		public ?string $name,
		public int $status,
		public ?string $extPartNumber,
		public ?string $partNumber,
		public int $quantity,
		public int $initialQty,
		public int $stornoQty,
		public int $reservedQty,
		public float $salePrice,
		public ?float $originalPrice,
		public ?float $vat,
		public ?string $currency,
		public ?string $created,
		public ?string $modified,
		public array|string $details,
		public array $recycleWarranties,
	) {
	}

	/**
	 * Hydrate from an API product row.
	 *
	 * @param array<string, mixed> $data Product line.
	 *
	 * @return self
	 */
	public static function fromApiRow( array $data ): self {
		$details            = $data['details'] ?? array();
		$recycle_warranties = $data['recycle_warranties'] ?? array();

		return new self(
			self::intOrNull( $data['id'] ?? null ),
			self::stringOrNull( $data['product_id'] ?? null ),
			self::stringOrNull( $data['mkt_id'] ?? null ),
			self::stringOrNull( $data['name'] ?? null ),
			self::scalarInt( $data['status'] ?? 0 ),
			self::stringOrNull( $data['ext_part_number'] ?? null ),
			self::stringOrNull( $data['part_number'] ?? null ),
			self::scalarInt( $data['quantity'] ?? 0 ),
			self::scalarInt( $data['initial_qty'] ?? $data['quantity'] ?? 0 ),
			self::scalarInt( $data['storno_qty'] ?? 0 ),
			self::scalarInt( $data['reserved_qty'] ?? 0 ),
			self::floatVal( $data['sale_price'] ?? 0 ),
			self::floatOrNull( $data['original_price'] ?? null ),
			self::floatOrNull( $data['vat'] ?? null ),
			self::stringOrNull( $data['currency'] ?? null ),
			self::stringOrNull( $data['created'] ?? null ),
			self::stringOrNull( $data['modified'] ?? null ),
			is_array( $details ) || is_string( $details ) ? $details : array(),
			is_array( $recycle_warranties ) ? array_values( $recycle_warranties ) : array(),
		);
	}

	/**
	 * Coerce scalar/null to int or null.
	 *
	 * @param mixed $raw Value.
	 *
	 * @return int|null
	 */
	private static function intOrNull( mixed $raw ): ?int {
		if ( null === $raw || '' === $raw ) {
			return null;
		}
		return is_scalar( $raw ) ? (int) $raw : null;
	}

	/**
	 * Coerce scalar/null to string or null.
	 *
	 * @param mixed $raw Value.
	 *
	 * @return string|null
	 */
	private static function stringOrNull( mixed $raw ): ?string {
		if ( null === $raw ) {
			return null;
		}
		$s = is_scalar( $raw ) ? (string) $raw : '';
		return '' === $s ? null : $s;
	}

	/**
	 * Coerce scalar/null to int, defaulting to 0.
	 *
	 * @param mixed $raw Value.
	 *
	 * @return int
	 */
	private static function scalarInt( mixed $raw ): int {
		return is_scalar( $raw ) ? (int) $raw : 0;
	}

	/**
	 * Coerce scalar/null to float, defaulting to 0.0.
	 *
	 * @param mixed $raw Value.
	 *
	 * @return float
	 */
	private static function floatVal( mixed $raw ): float {
		return is_scalar( $raw ) ? (float) $raw : 0.0;
	}

	/**
	 * Coerce scalar/null to float or null.
	 *
	 * @param mixed $raw Value.
	 *
	 * @return float|null
	 */
	private static function floatOrNull( mixed $raw ): ?float {
		if ( null === $raw || '' === $raw ) {
			return null;
		}
		return is_scalar( $raw ) ? (float) $raw : null;
	}
}
