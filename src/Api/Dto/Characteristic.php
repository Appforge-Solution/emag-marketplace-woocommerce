<?php
/**
 * Characteristic DTO for the category reference resource.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\Dto;

/**
 * Immutable representation of a characteristic attached to a category.
 *
 * Mirrors the `characteristics[]` rows returned by `category/read` — id,
 * name, whether the attribute is mandatory, whether the seller may send
 * new values, its type identifier (left as-is because eMAG mixes string
 * and numeric ids), and optional example `values` / `tags` lists.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly DTO property names are part of the public contract.
 */
final readonly class Characteristic {

	/**
	 * Construct a characteristic DTO.
	 *
	 * @param int         $id            Characteristic id.
	 * @param string      $name          Display name.
	 * @param bool        $isMandatory   Whether the characteristic is required.
	 * @param bool        $allowNewValue Whether the seller may submit new values.
	 * @param string|null $type          Raw type identifier (eMAG mixes formats).
	 * @param array       $values        Example characteristic values.
	 * @phpstan-param list<string> $values
	 * @param array       $tags          Free-form tags.
	 * @phpstan-param list<string> $tags
	 */
	public function __construct(
		public int $id,
		public string $name,
		public bool $isMandatory,
		public bool $allowNewValue,
		public ?string $type,
		public array $values,
		public array $tags,
	) {
	}

	/**
	 * Build a Characteristic from a loosely-typed API row.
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

		$type_raw = $row['type_id'] ?? $row['type'] ?? null;
		$type     = is_scalar( $type_raw ) ? (string) $type_raw : null;

		$values_raw = $row['values'] ?? array();
		$values     = array();
		if ( is_array( $values_raw ) ) {
			foreach ( $values_raw as $value ) {
				if ( is_scalar( $value ) ) {
					$values[] = (string) $value;
				}
			}
		}

		$tags_raw = $row['tags'] ?? array();
		$tags     = array();
		if ( is_array( $tags_raw ) ) {
			foreach ( $tags_raw as $tag ) {
				if ( is_scalar( $tag ) ) {
					$tags[] = (string) $tag;
				}
			}
		}

		return new self(
			$id,
			$name,
			! empty( $row['is_mandatory'] ),
			! empty( $row['allow_new_value'] ),
			$type,
			$values,
			$tags,
		);
	}
}
