<?php
/**
 * Locality DTO for the `locality/read` reference resource.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\Dto;

/**
 * Immutable representation of an eMAG locality (city/region).
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly DTO property names are part of the public contract.
 */
final readonly class Locality {

	/**
	 * Construct a Locality DTO.
	 *
	 * @param int         $id          Locality id.
	 * @param string      $name        Display name.
	 * @param string      $countryCode ISO 3166-1 alpha-2 country code.
	 * @param string|null $region      Optional administrative region.
	 * @param string|null $zipcode     Optional zip/postal code.
	 */
	public function __construct(
		public int $id,
		public string $name,
		public string $countryCode,
		public ?string $region,
		public ?string $zipcode,
	) {
	}

	/**
	 * Build a Locality from a loosely-typed API row.
	 *
	 * @param array<string, mixed> $row Row extracted from the envelope.
	 *
	 * @return self
	 */
	public static function fromApiRow( array $row ): self {
		$id_raw = $row['emag_id'] ?? $row['id'] ?? 0;
		$id     = is_scalar( $id_raw ) ? (int) $id_raw : 0;

		$name_raw = $row['name'] ?? '';
		$name     = is_scalar( $name_raw ) ? (string) $name_raw : '';

		$country_raw = $row['country_code'] ?? '';
		$country     = is_scalar( $country_raw ) ? (string) $country_raw : '';

		$region_raw = $row['region2'] ?? $row['region'] ?? null;
		$region     = is_string( $region_raw ) && '' !== $region_raw ? $region_raw : null;

		$zip_raw = $row['zipcode'] ?? null;
		$zip     = is_scalar( $zip_raw ) && '' !== (string) $zip_raw ? (string) $zip_raw : null;

		return new self( $id, $name, $country, $region, $zip );
	}
}
