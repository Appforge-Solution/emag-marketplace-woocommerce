<?php
/**
 * Repository for the emag_rma_map table.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Rma;

use DateTimeImmutable;
use wpdb;

/**
 * CRUD gateway for the `emag_rma_map` table.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties.
 * phpcs:disable WordPress.DB.DirectDatabaseQuery -- Custom table requires direct wpdb access.
 * phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is composed from $wpdb->prefix.
 */
class RmaMapRepository {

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
	 * Insert a new RMA mapping row.
	 *
	 * @param RmaMap $map Map.
	 *
	 * @return int
	 */
	public function create( RmaMap $map ): int {
		$this->wpdb->insert(
			$this->tableName(),
			array(
				'account_id'     => $map->accountId,
				'emag_rma_id'    => $map->emagRmaId,
				'wc_order_id'    => $map->wcOrderId,
				'wc_refund_id'   => $map->wcRefundId,
				'status'         => $map->status,
				'last_synced_at' => $map->lastSyncedAt->format( 'Y-m-d H:i:s' ),
				'created_at'     => gmdate( 'Y-m-d H:i:s' ),
			)
		);
		return (int) $this->wpdb->insert_id;
	}

	/**
	 * Find a map by eMAG RMA id.
	 *
	 * @param int $account_id  Account id.
	 * @param int $emag_rma_id eMAG RMA id.
	 *
	 * @return RmaMap|null
	 */
	public function findByEmagRmaId( int $account_id, int $emag_rma_id ): ?RmaMap {
		$sql = $this->wpdb->prepare( 'SELECT * FROM %i WHERE account_id = %d AND emag_rma_id = %d LIMIT 1', $this->tableName(), $account_id, $emag_rma_id );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql was just produced by $wpdb->prepare().
		$row = $this->wpdb->get_row( $sql, ARRAY_A );
		return is_array( $row ) ? RmaMap::fromRow( $row ) : null;
	}

	/**
	 * Find a map by WC order id.
	 *
	 * @param int $wc_order_id WC order id.
	 *
	 * @return list<RmaMap>
	 */
	public function findByWcOrderId( int $wc_order_id ): array {
		$sql = $this->wpdb->prepare( 'SELECT * FROM %i WHERE wc_order_id = %d ORDER BY id DESC', $this->tableName(), $wc_order_id );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql just produced by $wpdb->prepare().
		$rows = $this->wpdb->get_results( $sql, ARRAY_A );
		$out  = array();
		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				if ( is_array( $row ) ) {
					// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline @var narrows the row shape.
					/** @var array<string, mixed> $row */
					$out[] = RmaMap::fromRow( $row );
				}
			}
		}
		return $out;
	}

	/**
	 * List RMA maps for an account ordered by last_synced_at desc.
	 *
	 * @param int $account_id Account id.
	 *
	 * @return list<RmaMap>
	 */
	public function listByAccount( int $account_id ): array {
		$sql = $this->wpdb->prepare( 'SELECT * FROM %i WHERE account_id = %d ORDER BY last_synced_at DESC', $this->tableName(), $account_id );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql just produced by $wpdb->prepare().
		$rows = $this->wpdb->get_results( $sql, ARRAY_A );
		$out  = array();
		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				if ( is_array( $row ) ) {
					// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline @var narrows the row shape.
					/** @var array<string, mixed> $row */
					$out[] = RmaMap::fromRow( $row );
				}
			}
		}
		return $out;
	}

	/**
	 * Update the status and last_synced_at of an RMA map row.
	 *
	 * @param int               $map_id Primary key.
	 * @param int               $status New status code.
	 * @param DateTimeImmutable $at     Sync timestamp.
	 *
	 * @return void
	 */
	public function updateStatus( int $map_id, int $status, DateTimeImmutable $at ): void {
		$this->wpdb->update(
			$this->tableName(),
			array(
				'status'         => $status,
				'last_synced_at' => $at->format( 'Y-m-d H:i:s' ),
			),
			array( 'id' => $map_id )
		);
	}

	/**
	 * Link a WC refund id to an RMA map.
	 *
	 * @param int $map_id       Primary key.
	 * @param int $wc_refund_id WC refund id to store.
	 *
	 * @return void
	 */
	public function linkRefund( int $map_id, int $wc_refund_id ): void {
		$this->wpdb->update(
			$this->tableName(),
			array( 'wc_refund_id' => $wc_refund_id ),
			array( 'id' => $map_id )
		);
	}

	/**
	 * Fully-qualified table name.
	 *
	 * @return string
	 */
	private function tableName(): string {
		return $this->wpdb->prefix . 'emag_rma_map';
	}
}
