<?php
/**
 * Readonly DTO representing an eMAG invoice.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Invoicing;

use DateTimeImmutable;
use Exception;

/**
 * Represents a single invoice record from the eMAG API.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly DTO property names are part of the public contract.
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
 */
final readonly class Invoice {

	/**
	 * Construct the DTO.
	 *
	 * @param int                    $orderId   eMAG order id.
	 * @param string                 $category    Invoice series code.
	 * @param string                 $number    Invoice number.
	 * @param DateTimeImmutable|null $emittedAt Emission timestamp.
	 * @param float                  $total     Total amount.
	 * @param string                 $currency  Currency code.
	 */
	public function __construct(
		public int $orderId,
		public string $category,
		public string $number,
		public ?DateTimeImmutable $emittedAt,
		public float $total,
		public string $currency,
	) {
	}

	/**
	 * Hydrate from a raw eMAG API row.
	 *
	 * @param array<string, mixed> $row Raw API row.
	 *
	 * @return self
	 *
	 * @throws Exception When emitted_at is malformed.
	 */
	public static function fromApiRow( array $row ): self {
		$emitted = null;
		if ( isset( $row['date'] ) && is_string( $row['date'] ) && '' !== $row['date'] ) {
			$emitted = new DateTimeImmutable( $row['date'] );
		}
		return new self(
			isset( $row['order_id'] ) && is_scalar( $row['order_id'] ) ? (int) $row['order_id'] : 0,
			isset( $row['category'] ) && is_scalar( $row['category'] ) ? (string) $row['category'] : '',
			isset( $row['number'] ) && is_scalar( $row['number'] ) ? (string) $row['number'] : '',
			$emitted,
			isset( $row['total_with_vat'] ) && is_scalar( $row['total_with_vat'] ) ? (float) $row['total_with_vat'] : 0.0,
			isset( $row['currency'] ) && is_scalar( $row['currency'] ) ? (string) $row['currency'] : 'RON',
		);
	}
}
