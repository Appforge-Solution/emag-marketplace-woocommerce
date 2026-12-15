<?php
/**
 * Readonly value object for the customer section of an eMAG order.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Orders;

/**
 * Customer billing + shipping block as returned by `order/read`.
 *
 * Mirrors the spec field list; every value is normalised to `?string`
 * so downstream consumers can map straight onto the WC billing /
 * shipping setters without additional type coercion.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly property names are part of the DTO public contract.
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
 */
final readonly class Customer {

	/**
	 * Construct a Customer DTO.
	 *
	 * @param int|null    $id             eMAG customer id when provided.
	 * @param string|null $name           Customer display name.
	 * @param string|null $email          Customer email.
	 * @param string|null $phone1         Primary phone.
	 * @param string|null $phone2         Secondary phone.
	 * @param string|null $company        Company name (B2B).
	 * @param string|null $legalEntity    Legal entity flag ("0"/"1").
	 * @param string|null $code           Fiscal code / CNP.
	 * @param string|null $regCom         Trade register number.
	 * @param string|null $bank           Bank name.
	 * @param string|null $iban           IBAN.
	 * @param string|null $billingName    Billing contact name.
	 * @param string|null $billingPhone   Billing phone.
	 * @param string|null $billingCountry Billing country name/code.
	 * @param string|null $billingCity    Billing city.
	 * @param string|null $billingStreet  Billing street.
	 * @param string|null $billingPostalCode Billing postal code.
	 * @param string|null $billingSuburb  Billing suburb / sector.
	 * @param string|null $shippingContact  Shipping contact name.
	 * @param string|null $shippingPhone    Shipping phone.
	 * @param string|null $shippingCountry  Shipping country.
	 * @param string|null $shippingCity     Shipping city.
	 * @param string|null $shippingStreet   Shipping street.
	 * @param string|null $shippingPostalCode Shipping postal code.
	 * @param string|null $shippingSuburb   Shipping suburb / sector.
	 */
	public function __construct(
		public ?int $id,
		public ?string $name,
		public ?string $email,
		public ?string $phone1,
		public ?string $phone2,
		public ?string $company,
		public ?string $legalEntity,
		public ?string $code,
		public ?string $regCom,
		public ?string $bank,
		public ?string $iban,
		public ?string $billingName,
		public ?string $billingPhone,
		public ?string $billingCountry,
		public ?string $billingCity,
		public ?string $billingStreet,
		public ?string $billingPostalCode,
		public ?string $billingSuburb,
		public ?string $shippingContact,
		public ?string $shippingPhone,
		public ?string $shippingCountry,
		public ?string $shippingCity,
		public ?string $shippingStreet,
		public ?string $shippingPostalCode,
		public ?string $shippingSuburb,
	) {
	}

	/**
	 * Hydrate a Customer from the `customer` block of an order row.
	 *
	 * @param array<string, mixed> $data Customer block.
	 *
	 * @return self
	 */
	public static function fromApiRow( array $data ): self {
		return new self(
			self::intOrNull( $data['id'] ?? null ),
			self::stringOrNull( $data['name'] ?? null ),
			self::stringOrNull( $data['email'] ?? null ),
			self::stringOrNull( $data['phone_1'] ?? $data['phone1'] ?? null ),
			self::stringOrNull( $data['phone_2'] ?? $data['phone2'] ?? null ),
			self::stringOrNull( $data['company'] ?? null ),
			self::stringOrNull( $data['legal_entity'] ?? null ),
			self::stringOrNull( $data['code'] ?? null ),
			self::stringOrNull( $data['registration_number'] ?? $data['reg_com'] ?? null ),
			self::stringOrNull( $data['bank'] ?? null ),
			self::stringOrNull( $data['iban'] ?? null ),
			self::stringOrNull( $data['billing_name'] ?? null ),
			self::stringOrNull( $data['billing_phone'] ?? null ),
			self::stringOrNull( $data['billing_country'] ?? null ),
			self::stringOrNull( $data['billing_locality'] ?? $data['billing_city'] ?? null ),
			self::stringOrNull( $data['billing_street'] ?? null ),
			self::stringOrNull( $data['billing_postal_code'] ?? null ),
			self::stringOrNull( $data['billing_suburb'] ?? null ),
			self::stringOrNull( $data['shipping_contact'] ?? null ),
			self::stringOrNull( $data['shipping_phone'] ?? null ),
			self::stringOrNull( $data['shipping_country'] ?? null ),
			self::stringOrNull( $data['shipping_locality'] ?? $data['shipping_city'] ?? null ),
			self::stringOrNull( $data['shipping_street'] ?? null ),
			self::stringOrNull( $data['shipping_postal_code'] ?? null ),
			self::stringOrNull( $data['shipping_suburb'] ?? null ),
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
}
