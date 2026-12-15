<?php
/**
 * Readonly DTO mirroring a row in the emag_awb_map table.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Shipping;

use DateTimeImmutable;
use Exception;

/**
 * Binds an eMAG AWB to a WooCommerce order, remembering the courier
 * account, last known status, and PDF cache timestamp.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly property names are part of the DTO public contract.
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
 */
final readonly class AwbMap {

	/**
	 * Construct the DTO.
	 *
	 * @param int|null               $id                Primary key.
	 * @param int                    $accountId         Account id.
	 * @param int                    $emagAwbId         eMAG AWB id.
	 * @param int                    $wcOrderId         WooCommerce order id.
	 * @param int                    $courierAccountId  Courier account id.
	 * @param string                 $status            Status label from eMAG.
	 * @param string|null            $trackingUrl       Public tracking URL.
	 * @param DateTimeImmutable|null $pdfCachedAt       Timestamp when the PDF was last cached.
	 * @param DateTimeImmutable|null $createdAt         Creation timestamp.
	 * @param DateTimeImmutable|null $updatedAt         Last-modified timestamp.
	 */
	public function __construct(
		public ?int $id,
		public int $accountId,
		public int $emagAwbId,
		public int $wcOrderId,
		public int $courierAccountId,
		public string $status,
		public ?string $trackingUrl,
		public ?DateTimeImmutable $pdfCachedAt,
		public ?DateTimeImmutable $createdAt,
		public ?DateTimeImmutable $updatedAt,
	) {
	}

	/**
	 * Hydrate from a raw DB row.
	 *
	 * @param array<string, mixed> $row Row array from wpdb.
	 *
	 * @return self
	 *
	 * @throws Exception When a DATETIME column is malformed.
	 */
	public static function fromRow( array $row ): self {
		return new self(
			self::intOrNull( $row['id'] ?? null ),
			self::scalarInt( $row['account_id'] ?? 0 ),
			self::scalarInt( $row['emag_awb_id'] ?? 0 ),
			self::scalarInt( $row['wc_order_id'] ?? 0 ),
			self::scalarInt( $row['courier_account_id'] ?? 0 ),
			self::scalarString( $row['status'] ?? '' ),
			self::stringOrNull( $row['tracking_url'] ?? null ),
			self::dateOrNull( $row['pdf_cached_at'] ?? null ),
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
	 * Coerce scalar/null to string, defaulting to the empty string.
	 *
	 * @param mixed $raw Value.
	 *
	 * @return string
	 */
	private static function scalarString( mixed $raw ): string {
		return is_scalar( $raw ) ? (string) $raw : '';
	}

	/**
	 * Coerce scalar/null to string or null.
	 *
	 * @param mixed $raw Value.
	 *
	 * @return string|null
	 */
	private static function stringOrNull( mixed $raw ): ?string {
		if ( null === $raw || '' === $raw ) {
			return null;
		}
		return is_scalar( $raw ) ? (string) $raw : null;
	}

	/**
	 * Coerce a MySQL DATETIME string to DateTimeImmutable.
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
