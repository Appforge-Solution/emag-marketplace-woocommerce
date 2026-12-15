<?php
/**
 * Address DTO for the `addresses/read` reference resource.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\Dto;

/**
 * Immutable representation of a seller address (pickup/return/invoice/…).
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly DTO property names are part of the public contract.
 */
final readonly class Address {

	/**
	 * Construct an Address DTO.
	 *
	 * @param int|string  $id           Address id.
	 * @param string      $addressType  Address type label (e.g. pickup|return|invoice).
	 * @param string      $street       Street line.
	 * @param string      $city         City name.
	 * @param string      $zipcode      Postal code.
	 * @param string      $countryCode  ISO 3166-1 alpha-2 country code.
	 * @param string|null $contactName  Optional contact person name.
	 * @param string|null $contactPhone Optional contact phone number.
	 * @param bool        $is_default Default for this type.
	 */
	public function __construct(
		public int|string $id,
		public string $addressType,
		public string $street,
		public string $city,
		public string $zipcode,
		public string $countryCode,
		public ?string $contactName,
		public ?string $contactPhone,
		public bool $is_default = false,
	) {
	}

	/**
	 * Build an Address from a loosely-typed API row.
	 *
	 * @param array<string, mixed> $row Row extracted from the envelope.
	 *
	 * @return self
	 */
	public static function fromApiRow( array $row ): self {
		$id_raw = $row['address_id'] ?? $row['id'] ?? 0;
		$id     = is_scalar( $id_raw ) ? ( is_int( $id_raw ) ? $id_raw : (string) $id_raw ) : 0;

		$types    = array(
			1 => 'return',
			2 => 'pickup',
			3 => 'invoice',
			4 => 'delivery',
		);
		$type_raw = $types[ (int) filter_var( $row['address_type_id'] ?? 0, FILTER_VALIDATE_INT ) ] ?? $row['address_type'] ?? '';
		$type     = is_scalar( $type_raw ) ? (string) $type_raw : '';

		$street_raw = $row['address'] ?? $row['street'] ?? '';
		$street     = is_scalar( $street_raw ) ? (string) $street_raw : '';

		$city_raw = $row['city'] ?? '';
		$city     = is_scalar( $city_raw ) ? (string) $city_raw : '';

		$zip_raw = $row['zipcode'] ?? '';
		$zip     = is_scalar( $zip_raw ) ? (string) $zip_raw : '';

		$country_raw = $row['country_code'] ?? '';
		$country     = is_scalar( $country_raw ) ? (string) $country_raw : '';

		$contact_raw = $row['contact_name'] ?? null;
		$contact     = is_string( $contact_raw ) && '' !== $contact_raw ? $contact_raw : null;

		$phone_raw = $row['contact_phone'] ?? null;
		$phone     = is_string( $phone_raw ) && '' !== $phone_raw ? $phone_raw : null;

		return new self( $id, $type, $street, $city, $zip, $country, $contact, $phone, ! empty( $row['is_default'] ) );
	}
}
