<?php
/**
 * Readonly DTO representing a shipping package for an AWB.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Shipping;

/**
 * Captures the physical characteristics of a single parcel /
 * envelope to be shipped under an AWB.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly property names are part of the DTO public contract.
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
 */
final readonly class Package {

	public const TYPE_PARCEL   = 'parcel';
	public const TYPE_ENVELOPE = 'envelope';

	/**
	 * Construct the DTO.
	 *
	 * @param int|null $id       eMAG package id, once persisted.
	 * @param string   $type     Package type (parcel|envelope).
	 * @param float    $weight   Weight in kg.
	 * @param float    $length   Length in cm.
	 * @param float    $width    Width in cm.
	 * @param float    $height   Height in cm.
	 * @param string   $contents Short human description of contents.
	 */
	public function __construct(
		public ?int $id,
		public string $type,
		public float $weight,
		public float $length,
		public float $width,
		public float $height,
		public string $contents,
	) {
	}

	/**
	 * Hydrate from an eMAG API row.
	 *
	 * @param array<string, mixed> $row Raw API row.
	 *
	 * @return self
	 */
	public static function fromApiRow( array $row ): self {
		$id_raw = $row['id'] ?? null;
		return new self(
			null === $id_raw || ! is_scalar( $id_raw ) ? null : (int) $id_raw,
			is_scalar( $row['type'] ?? null ) ? (string) $row['type'] : self::TYPE_PARCEL,
			is_scalar( $row['weight'] ?? null ) ? (float) $row['weight'] : 0.0,
			is_scalar( $row['length'] ?? null ) ? (float) $row['length'] : 0.0,
			is_scalar( $row['width'] ?? null ) ? (float) $row['width'] : 0.0,
			is_scalar( $row['height'] ?? null ) ? (float) $row['height'] : 0.0,
			is_scalar( $row['contents'] ?? null ) ? (string) $row['contents'] : '',
		);
	}

	/**
	 * Convert to an eMAG API-ready row.
	 *
	 * @return array<string, mixed>
	 */
	public function toApiRow(): array {
		return array(
			'weight' => $this->weight,
			'length' => $this->length,
			'width'  => $this->width,
			'height' => $this->height,
		);
	}
}
