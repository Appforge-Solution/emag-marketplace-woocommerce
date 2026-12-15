<?php
/**
 * Category DTO for the `category/read` reference resource.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\Dto;

/**
 * Immutable representation of an eMAG category node.
 *
 * Mirrors the rows returned by `category/read`; nested characteristic
 * and family-type rows are hydrated into typed DTOs so consumers can
 * walk the tree without re-parsing raw arrays.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly DTO property names are part of the public contract.
 */
final readonly class Category {

	/**
	 * Construct a Category DTO.
	 *
	 * @param int      $id                  Category id.
	 * @param string   $name                Display name.
	 * @param int|null $parentId            Parent category id, or null for roots.
	 * @param bool     $isEanRequired       Whether listings in this category must include an EAN.
	 * @param bool     $isWarrantyRequired  Whether a warranty is mandatory.
	 * @param array    $characteristics     Characteristic DTOs attached to the category.
	 * @phpstan-param list<Characteristic> $characteristics
	 * @param array    $familyTypes         Family-type DTOs for variant grouping.
	 * @phpstan-param list<FamilyType> $familyTypes
	 * @param bool     $isAllowed Access to this category.
	 */
	public function __construct(
		public int $id,
		public string $name,
		public ?int $parentId,
		public bool $isEanRequired,
		public bool $isWarrantyRequired,
		public array $characteristics,
		public array $familyTypes,
		public bool $isAllowed = true,
	) {
	}

	/**
	 * Build a Category from a loosely-typed API row.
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

		$parent_raw = $row['parent_id'] ?? null;
		$parent     = is_scalar( $parent_raw ) && '' !== (string) $parent_raw ? (int) $parent_raw : null;

		$chars_raw = $row['characteristics'] ?? array();
		$chars     = array();
		if ( is_array( $chars_raw ) ) {
			foreach ( $chars_raw as $char_row ) {
				if ( is_array( $char_row ) ) {
					// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline @var hint narrows row shape for PHPStan.
					/** @var array<string, mixed> $char_row */
					$chars[] = Characteristic::fromApiRow( $char_row );
				}
			}
		}

		$fams_raw = $row['family_types'] ?? array();
		$fams     = array();
		if ( is_array( $fams_raw ) ) {
			foreach ( $fams_raw as $fam_row ) {
				if ( is_array( $fam_row ) ) {
					// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline @var hint narrows row shape for PHPStan.
					/** @var array<string, mixed> $fam_row */
					$fams[] = FamilyType::fromApiRow( $fam_row );
				}
			}
		}

		return new self(
			$id,
			$name,
			$parent,
			(bool) ( $row['is_ean_mandatory'] ?? $row['is_ean_required'] ?? false ),
			(bool) ( $row['is_warranty_mandatory'] ?? $row['is_warranty_required'] ?? false ),
			$chars,
			$fams,
			(bool) ( $row['is_allowed'] ?? true ),
		);
	}
}
