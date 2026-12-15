<?php
/**
 * Readonly value object for an eMAG voucher applied to an order.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Orders;

/**
 * Voucher entry as returned inside an `order/read` envelope.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly property names are part of the DTO public contract.
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
 */
final readonly class Voucher {

	/**
	 * Construct a Voucher DTO.
	 *
	 * @param int|null    $id           Voucher id.
	 * @param int         $status       Status code.
	 * @param float       $salePrice    Discounted amount (net).
	 * @param float       $salePriceVat Discounted amount (VAT).
	 * @param string|null $voucherName  Voucher label.
	 * @param string|null $created      Created-at timestamp.
	 * @param string|null $modified     Modified-at timestamp.
	 * @param string|null $offeredBy    Who offered the voucher (seller/marketplace).
	 * @param float|null  $vat          VAT ratio.
	 */
	public function __construct(
		public ?int $id,
		public int $status,
		public float $salePrice,
		public float $salePriceVat,
		public ?string $voucherName,
		public ?string $created,
		public ?string $modified,
		public ?string $offeredBy,
		public ?float $vat,
	) {
	}

	/**
	 * Hydrate a Voucher from an API row.
	 *
	 * @param array<string, mixed> $data Voucher row.
	 *
	 * @return self
	 */
	public static function fromApiRow( array $data ): self {
		return new self(
			self::intOrNull( $data['id'] ?? $data['voucher_id'] ?? null ),
			self::scalarInt( $data['status'] ?? 0 ),
			self::floatVal( $data['sale_price'] ?? 0 ),
			self::floatVal( $data['sale_price_vat'] ?? 0 ),
			self::stringOrNull( $data['voucher_name'] ?? null ),
			self::stringOrNull( $data['created'] ?? null ),
			self::stringOrNull( $data['modified'] ?? null ),
			self::stringOrNull( $data['offered_by'] ?? null ),
			self::floatOrNull( $data['vat'] ?? null ),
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
}
