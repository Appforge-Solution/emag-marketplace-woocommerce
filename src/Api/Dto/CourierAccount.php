<?php
/**
 * CourierAccount DTO for the `courier_accounts/read` reference resource.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\Dto;

/**
 * Immutable representation of a courier account linked to a marketplace.
 *
 * The `$properties` bag mirrors the loose key/value map eMAG returns
 * alongside each courier account; the fields vary by carrier and are
 * surfaced unchanged so downstream code can pick what it needs.
 */
final readonly class CourierAccount {

	/**
	 * Construct a CourierAccount DTO.
	 *
	 * @param int         $id         Courier account id.
	 * @param string      $name       Display name.
	 * @param string|null $type       Optional courier type/category.
	 * @param array       $properties Carrier-specific properties bag.
	 * @phpstan-param array<array-key, mixed> $properties
	 * @param bool        $active Active account.
	 * @param string      $pickup_country_code Origin country.
	 */
	public function __construct(
		public int $id,
		public string $name,
		public ?string $type,
		public array $properties,
		public bool $active = true,
		public string $pickup_country_code = '',
	) {
	}

	/**
	 * Build a CourierAccount from a loosely-typed API row.
	 *
	 * @param array<array-key, mixed> $row Row extracted from the envelope.
	 *
	 * @return self
	 */
	public static function fromApiRow( array $row ): self {
		$id_raw = $row['account_id'] ?? $row['id'] ?? 0;
		$id     = is_scalar( $id_raw ) ? (int) $id_raw : 0;

		$name_raw = $row['account_display_name'] ?? $row['courier_name'] ?? $row['name'] ?? '';
		$name     = is_scalar( $name_raw ) ? (string) $name_raw : '';

		$type_raw = $row['courier_account_type'] ?? $row['type'] ?? null;
		$type     = is_scalar( $type_raw ) && '' !== $type_raw ? (string) $type_raw : null;

		$props_raw = $row['courier_account_properties'] ?? $row['properties'] ?? array();
		$props     = array();
		if ( is_array( $props_raw ) ) {
			foreach ( $props_raw as $key => $value ) {
				if ( is_string( $key ) || is_int( $key ) ) {
					$props[ $key ] = $value;
				}
			}
		}

		return new self( $id, $name, $type, $props, (bool) ( $row['status'] ?? true ), is_string( $row['pickup_country_code'] ?? null ) ? $row['pickup_country_code'] : '' );
	}
}
