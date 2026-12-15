<?php
/**
 * VatRate DTO for the `vat/read` reference resource.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\Dto;

/**
 * Immutable representation of an eMAG VAT rate.
 *
 * The `$value` field stores the VAT percent directly — e.g. `19.0` for
 * a 19% rate — matching the `vat_rate` column returned by the eMAG
 * docs. Callers divide by 100 when multiplying a price.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly DTO property names are part of the public contract.
 */
final readonly class VatRate {

	/**
	 * Construct a VatRate DTO.
	 *
	 * @param int    $id    VAT id.
	 * @param string $name  Display name.
	 * @param float  $value Percent value (e.g. 19.0 for 19%).
	 */
	public function __construct(
		public int $id,
		public string $name,
		public float $value,
	) {
	}

	/**
	 * Build a VatRate from a loosely-typed API row.
	 *
	 * @param array<string, mixed> $row Row extracted from the envelope.
	 *
	 * @return self
	 */
	public static function fromApiRow( array $row ): self {
		$id_raw = $row['vat_id'] ?? $row['id'] ?? 0;
		$id     = is_scalar( $id_raw ) ? (int) $id_raw : 0;

		$name_raw = $row['name'] ?? '';
		$name     = is_scalar( $name_raw ) ? (string) $name_raw : '';

		$value_raw = $row['vat_rate'] ?? $row['value'] ?? 0;
		$value     = is_scalar( $value_raw ) ? (float) $value_raw : 0.0;

		return new self( $id, $name, $value );
	}
}
