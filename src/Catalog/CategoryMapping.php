<?php
/**
 * Readonly value object representing a WC term → eMAG category mapping.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Catalog;

use DateTimeImmutable;
use Exception;

/**
 * Stores, per account, the eMAG category id linked to a WC product
 * category term and the per-characteristic rules used by the resolver.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly property names are part of the DTO public contract.
 */
final readonly class CategoryMapping {

	/**
	 * Construct a CategoryMapping DTO.
	 *
	 * @param int|null               $id                          Primary key, or null for unsaved rows.
	 * @param int                    $accountId                   Foreign key into `emag_accounts`.
	 * @param int                    $wcTermId                    WC `product_cat` term id.
	 * @param int                    $emagCategoryId              eMAG category id.
	 * @param array<string, mixed>   $characteristicMappingJson   Per-characteristic rules.
	 * @param int|null               $familyTypeId                Optional family type id.
	 * @param DateTimeImmutable|null $createdAt                   Creation timestamp.
	 * @param DateTimeImmutable|null $updatedAt                   Last-modified timestamp.
	 */
	public function __construct(
		public ?int $id,
		public int $accountId,
		public int $wcTermId,
		public int $emagCategoryId,
		public array $characteristicMappingJson,
		public ?int $familyTypeId,
		public ?DateTimeImmutable $createdAt,
		public ?DateTimeImmutable $updatedAt,
	) {
	}

	/**
	 * Hydrate a DB row into a CategoryMapping.
	 *
	 * @param array<string, mixed> $row Row from the `emag_category_map` table.
	 *
	 * @return self
	 */
	public static function fromRow( array $row ): self {
		$raw_json = $row['characteristic_mapping_json'] ?? '';
		$decoded  = array();
		if ( is_string( $raw_json ) && '' !== $raw_json ) {
			$parsed = json_decode( $raw_json, true );
			if ( is_array( $parsed ) ) {
				// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline @var narrows the array shape.
				/** @var array<string, mixed> $parsed */
				$decoded = $parsed;
			}
		} elseif ( is_array( $raw_json ) ) {
			// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline @var narrows the array shape.
			/** @var array<string, mixed> $raw_json */
			$decoded = $raw_json;
		}

		return new self(
			self::intOrNull( $row['id'] ?? null ),
			self::scalarInt( $row['account_id'] ?? null ),
			self::scalarInt( $row['wc_term_id'] ?? null ),
			self::scalarInt( $row['emag_category_id'] ?? null ),
			$decoded,
			self::intOrNull( $row['family_type_id'] ?? null ),
			self::dateOrNull( $row['created_at'] ?? null ),
			self::dateOrNull( $row['updated_at'] ?? null ),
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
	 * Coerce scalar/null to int, defaulting to 0.
	 *
	 * @param mixed $raw Value.
	 *
	 * @return int
	 */
	private static function scalarInt( mixed $raw ): int {
		return is_scalar( $raw ) ? (int) $raw : 0;
	}

	/**
	 * Coerce a MySQL DATETIME string into a DateTimeImmutable.
	 *
	 * @param mixed $raw Value.
	 *
	 * @return DateTimeImmutable|null
	 */
	private static function dateOrNull( mixed $raw ): ?DateTimeImmutable {
		if ( ! is_string( $raw ) || '' === $raw ) {
			return null;
		}
		try {
			return new DateTimeImmutable( $raw );
		} catch ( Exception $e ) {
			unset( $e );
			return null;
		}
	}
}
