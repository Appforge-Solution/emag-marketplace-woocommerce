<?php
/**
 * FamilyType DTO for the category reference resource.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\Dto;

/**
 * Immutable representation of a product family grouping.
 *
 * Mirrors the `family_types[]` rows returned by `category/read`; the
 * `characteristics` list carries the characteristic ids that constitute
 * the family key for variant matching.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly DTO property names are part of the public contract.
 */
final readonly class FamilyType {

	/**
	 * Construct a FamilyType DTO.
	 *
	 * @param int    $id              Family type id.
	 * @param string $name            Display name.
	 * @param array  $characteristics Characteristic ids participating in the family key.
	 * @phpstan-param list<int> $characteristics
	 */
	public function __construct(
		public int $id,
		public string $name,
		public array $characteristics,
	) {
	}

	/**
	 * Build a FamilyType from a loosely-typed API row.
	 *
	 * @param array<string, mixed> $row Row extracted from the envelope.
	 *
	 * @return self
	 */
	public static function fromApiRow( array $row ): self {
		$id_raw = $row['id'] ?? 0;
		$id     = is_scalar( $id_raw ) ? (int) $id_raw : 0;

		$name_raw = $row['name'] ?? '';
		$name     = is_scalar( $name_raw ) ? (string) $name_raw : '';

		$chars_raw = $row['characteristics'] ?? array();
		$chars     = array();
		if ( is_array( $chars_raw ) ) {
			foreach ( $chars_raw as $char ) {
				if ( is_array( $char ) ) {
					$char = $char['characteristic_id'] ?? null;
				}
				if ( is_scalar( $char ) ) {
					$chars[] = (int) $char;
				}
			}
		}

		return new self( $id, $name, $chars );
	}
}
