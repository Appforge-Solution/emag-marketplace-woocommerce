<?php
/**
 * Readonly value object representing an eMAG listing row.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Catalog;

use AppForge\EmagWooCommerce\Enums\SyncStatus;
use AppForge\EmagWooCommerce\Enums\ValidationStatus;
use DateTimeImmutable;
use Exception;

/**
 * Binds a WooCommerce (product × variation) pair to an eMAG offer
 * under a given account, capturing its sync state and the hash of the
 * last successfully sent payload for deduplication.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly property names are part of the DTO public contract.
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
 */
final readonly class Listing {

	/**
	 * Construct a Listing DTO.
	 *
	 * @param int|null               $id                  Primary key, or null for unsaved rows.
	 * @param int                    $accountId           Foreign key into `emag_accounts`.
	 * @param int                    $wcProductId         WooCommerce product id (parent for variations).
	 * @param int|null               $wcVariationId       WooCommerce variation id, null for simple products.
	 * @param string|null            $emagProductId       eMAG `part_number_key` once known.
	 * @param int|null               $emagCategoryId      eMAG category id resolved via the mapping.
	 * @param string|null            $ean                 EAN/barcode if present.
	 * @param SyncStatus             $syncStatus          Current sync pipeline state.
	 * @param ValidationStatus|null  $validationStatus    eMAG validation status once known.
	 * @param string|null            $lastError           Last error message surfaced to the UI.
	 * @param DateTimeImmutable|null $lastSyncedAt        Timestamp of the last successful sync.
	 * @param string|null            $lastSentPayloadHash SHA-256 of the last payload we successfully sent.
	 * @param DateTimeImmutable|null $createdAt           Creation timestamp.
	 * @param DateTimeImmutable|null $updatedAt           Last-modified timestamp.
	 */
	public function __construct(
		public ?int $id,
		public int $accountId,
		public int $wcProductId,
		public ?int $wcVariationId,
		public ?string $emagProductId,
		public ?int $emagCategoryId,
		public ?string $ean,
		public SyncStatus $syncStatus,
		public ?ValidationStatus $validationStatus,
		public ?string $lastError,
		public ?DateTimeImmutable $lastSyncedAt,
		public ?string $lastSentPayloadHash,
		public ?DateTimeImmutable $createdAt,
		public ?DateTimeImmutable $updatedAt,
	) {
	}

	/**
	 * Hydrate a DB row into a Listing.
	 *
	 * @param array<string, mixed> $row Row from the `emag_listings` table.
	 *
	 * @return self
	 */
	public static function fromRow( array $row ): self {
		$sync_raw       = $row['sync_status'] ?? 'pending';
		$sync_status    = SyncStatus::tryFrom( is_scalar( $sync_raw ) ? (string) $sync_raw : 'pending' ) ?? SyncStatus::Pending;
		$validation_raw = $row['validation_status'] ?? null;
		$validation     = null;
		if ( is_scalar( $validation_raw ) && '' !== (string) $validation_raw ) {
			$validation = ValidationStatus::tryFrom( (int) $validation_raw );
		}

		return new self(
			self::intOrNull( $row['id'] ?? null ),
			self::scalarInt( $row['account_id'] ?? null ),
			self::scalarInt( $row['wc_product_id'] ?? null ),
			self::intOrNull( $row['wc_variation_id'] ?? null ),
			self::stringOrNull( $row['emag_product_id'] ?? null ),
			self::intOrNull( $row['emag_category_id'] ?? null ),
			self::stringOrNull( $row['ean'] ?? null ),
			$sync_status,
			$validation,
			self::stringOrNull( $row['last_error'] ?? null ),
			self::dateOrNull( $row['last_synced_at'] ?? null ),
			self::stringOrNull( $row['last_sent_payload_hash'] ?? null ),
			self::dateOrNull( $row['created_at'] ?? null ),
			self::dateOrNull( $row['updated_at'] ?? null ),
		);
	}

	/**
	 * Return a copy with a new sync status.
	 *
	 * @param SyncStatus $status New status value.
	 *
	 * @return self
	 */
	public function withSyncStatus( SyncStatus $status ): self {
		return new self(
			$this->id,
			$this->accountId,
			$this->wcProductId,
			$this->wcVariationId,
			$this->emagProductId,
			$this->emagCategoryId,
			$this->ean,
			$status,
			$this->validationStatus,
			$this->lastError,
			$this->lastSyncedAt,
			$this->lastSentPayloadHash,
			$this->createdAt,
			$this->updatedAt,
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
