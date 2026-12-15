<?php
/**
 * Readonly value object mirroring one `emag_order_map` row.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Orders;

use DateTimeImmutable;
use Exception;

/**
 * Binds an eMAG order id to a WooCommerce order id under an account,
 * along with the last-observed eMAG status and sync timestamps.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly property names are part of the DTO public contract.
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
 */
final readonly class OrderMap {

	/**
	 * Construct an OrderMap DTO.
	 *
	 * @param int|null               $id            Primary key or null for unsaved rows.
	 * @param int                    $accountId     Account id.
	 * @param int                    $emagOrderId   eMAG order id.
	 * @param int                    $wcOrderId     WC order id.
	 * @param int                    $emagStatus    Last observed `EmagOrderStatus` code.
	 * @param DateTimeImmutable|null $lastSyncedAt  Last sync timestamp.
	 * @param DateTimeImmutable|null $createdAt     Creation timestamp.
	 */
	public function __construct(
		public ?int $id,
		public int $accountId,
		public int $emagOrderId,
		public int $wcOrderId,
		public int $emagStatus,
		public ?DateTimeImmutable $lastSyncedAt,
		public ?DateTimeImmutable $createdAt,
	) {
	}

	/**
	 * Hydrate an OrderMap from a DB row.
	 *
	 * @param array<string, mixed> $row Raw wpdb row.
	 *
	 * @return self
	 */
	public static function fromRow( array $row ): self {
		return new self(
			self::intOrNull( $row['id'] ?? null ),
			self::scalarInt( $row['account_id'] ?? 0 ),
			self::scalarInt( $row['emag_order_id'] ?? 0 ),
			self::scalarInt( $row['wc_order_id'] ?? 0 ),
			self::scalarInt( $row['emag_status'] ?? 0 ),
			self::dateOrNull( $row['last_synced_at'] ?? null ),
			self::dateOrNull( $row['created_at'] ?? null ),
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
