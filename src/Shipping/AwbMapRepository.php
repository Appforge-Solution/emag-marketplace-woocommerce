<?php
/**
 * Repository for the emag_awb_map table.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Shipping;

use DateTimeImmutable;
use wpdb;

/**
 * CRUD gateway for the `emag_awb_map` table.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties.
 * phpcs:disable WordPress.DB.DirectDatabaseQuery -- Custom table requires direct wpdb access; no WP cache applies.
 * phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is composed from $wpdb->prefix, not user input.
 */
class AwbMapRepository {

	/**
	 * Construct the repository.
	 *
	 * @param wpdb $wpdb Database handle.
	 */
	public function __construct(
		private readonly wpdb $wpdb,
	) {
	}

	/**
	 * Insert a new AWB mapping row.
	 *
	 * @param AwbMap $map Map to persist.
	 *
	 * @return int Newly-assigned primary key.
	 */
	public function create( AwbMap $map ): int {
		$now = gmdate( 'Y-m-d H:i:s' );
		$this->wpdb->insert(
			$this->tableName(),
			array(
				'account_id'         => $map->accountId,
				'emag_awb_id'        => $map->emagAwbId,
				'wc_order_id'        => $map->wcOrderId,
				'courier_account_id' => $map->courierAccountId,
				'status'             => $map->status,
				'tracking_url'       => $map->trackingUrl,
				'pdf_cached_at'      => null !== $map->pdfCachedAt ? $map->pdfCachedAt->format( 'Y-m-d H:i:s' ) : null,
				'created_at'         => $now,
				'updated_at'         => $now,
			)
		);
		return (int) $this->wpdb->insert_id;
	}

	/**
	 * Find a map row by its eMAG AWB id within an account.
	 *
	 * @param int $account_id  Account id.
	 * @param int $emag_awb_id eMAG AWB id.
	 *
	 * @return AwbMap|null
	 */
	public function findByEmagAwbId( int $account_id, int $emag_awb_id ): ?AwbMap {
		$sql = $this->wpdb->prepare( 'SELECT * FROM %i WHERE account_id = %d AND emag_awb_id = %d LIMIT 1', $this->tableName(), $account_id, $emag_awb_id );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql was just produced by $wpdb->prepare().
		$row = $this->wpdb->get_row( $sql, ARRAY_A );
		return is_array( $row ) ? AwbMap::fromRow( $row ) : null;
	}

	/**
	 * Find every AWB map row for a WC order id.
	 *
	 * @param int $wc_order_id WC order id.
	 *
	 * @return list<AwbMap>
	 */
	public function findByWcOrderId( int $wc_order_id ): array {
		$sql = $this->wpdb->prepare( 'SELECT * FROM %i WHERE wc_order_id = %d ORDER BY id DESC', $this->tableName(), $wc_order_id );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql was just produced by $wpdb->prepare().
		$rows = $this->wpdb->get_results( $sql, ARRAY_A );
		$out  = array();
		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				if ( is_array( $row ) ) {
					// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline @var narrows the row shape.
					/** @var array<string, mixed> $row */
					$out[] = AwbMap::fromRow( $row );
				}
			}
		}
		return $out;
	}

	/**
	 * Update the status of an existing AWB map.
	 *
	 * @param int    $id     Primary key.
	 * @param string $status New status label.
	 *
	 * @return void
	 */
	public function updateStatus( int $id, string $status ): void {
		$this->wpdb->update(
			$this->tableName(),
			array(
				'status'     => $status,
				'updated_at' => gmdate( 'Y-m-d H:i:s' ),
			),
			array( 'id' => $id )
		);
	}

	/**
	 * Mark the PDF for a given map row as cached at the given timestamp.
	 *
	 * @param int               $map_id Map row id.
	 * @param DateTimeImmutable $at     Timestamp to record.
	 *
	 * @return void
	 */
	public function markPdfCached( int $map_id, DateTimeImmutable $at ): void {
		$this->wpdb->update(
			$this->tableName(),
			array(
				'pdf_cached_at' => $at->format( 'Y-m-d H:i:s' ),
				'updated_at'    => gmdate( 'Y-m-d H:i:s' ),
			),
			array( 'id' => $map_id )
		);
	}

	/**
	 * Fully-qualified table name.
	 *
	 * @return string
	 */
	private function tableName(): string {
		return $this->wpdb->prefix . 'emag_awb_map';
	}
}
