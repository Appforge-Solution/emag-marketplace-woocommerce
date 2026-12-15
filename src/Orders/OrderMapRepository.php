<?php
/**
 * Repository for the emag_order_map table.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Orders;

use DateTimeImmutable;
use wpdb;

/**
 * CRUD gateway for the `emag_order_map` table.
 *
 * Tracks one row per (account, eMAG order) tuple and its bound WC
 * order id plus last-observed eMAG status.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties.
 * phpcs:disable WordPress.DB.DirectDatabaseQuery -- Custom table; no WP cache applies.
 * phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is composed from $wpdb->prefix, not user input.
 */
class OrderMapRepository {

	/**
	 * Database handle.
	 *
	 * @var wpdb
	 */
	private wpdb $wpdb;

	/**
	 * Construct the repository.
	 *
	 * @param wpdb $wpdb Database handle.
	 */
	public function __construct( wpdb $wpdb ) {
		$this->wpdb = $wpdb;
	}

	/**
	 * Look up a map row by (account, eMAG order id).
	 *
	 * @param int $account_id     Account id.
	 * @param int $emag_order_id  eMAG order id.
	 *
	 * @return OrderMap|null
	 */
	public function findByEmagOrderId( int $account_id, int $emag_order_id ): ?OrderMap {
		$sql = $this->wpdb->prepare( 'SELECT * FROM %i WHERE account_id = %d AND emag_order_id = %d LIMIT 1', $this->tableName(), $account_id, $emag_order_id );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql was just produced by $wpdb->prepare().
		$row = $this->wpdb->get_row( $sql, ARRAY_A );
		return is_array( $row ) ? OrderMap::fromRow( $row ) : null;
	}

	/**
	 * Look up a map row by WC order id.
	 *
	 * @param int $wc_order_id WC order id.
	 *
	 * @return OrderMap|null
	 */
	public function findByWcOrderId( int $wc_order_id ): ?OrderMap {
		$sql = $this->wpdb->prepare( 'SELECT * FROM %i WHERE wc_order_id = %d LIMIT 1', $this->tableName(), $wc_order_id );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql was just produced by $wpdb->prepare().
		$row = $this->wpdb->get_row( $sql, ARRAY_A );
		return is_array( $row ) ? OrderMap::fromRow( $row ) : null;
	}

	/**
	 * Create a new map row and return its id.
	 *
	 * @param OrderMap $map Map DTO (id may be null).
	 *
	 * @return int Newly-assigned primary key.
	 */
	public function create( OrderMap $map ): int {
		$now = $this->nowString();

		$created = null !== $map->createdAt ? $map->createdAt->format( 'Y-m-d H:i:s' ) : $now;
		$synced  = null !== $map->lastSyncedAt ? $map->lastSyncedAt->format( 'Y-m-d H:i:s' ) : $now;

		$inserted = $this->wpdb->insert(
			$this->tableName(),
			array(
				'account_id'     => $map->accountId,
				'emag_order_id'  => $map->emagOrderId,
				'wc_order_id'    => $map->wcOrderId,
				'emag_status'    => $map->emagStatus,
				'last_synced_at' => $synced,
				'created_at'     => $created,
			)
		);
		return false === $inserted ? 0 : (int) $this->wpdb->insert_id;
	}

	/**
	 * Update status + last_synced_at for an existing row.
	 *
	 * @param int               $map_id       Map primary key.
	 * @param int               $emag_status  New status code.
	 * @param DateTimeImmutable $now          Timestamp to use for last_synced_at.
	 *
	 * @return void
	 */
	public function updateStatus( int $map_id, int $emag_status, DateTimeImmutable $now ): void {
		$this->wpdb->update(
			$this->tableName(),
			array(
				'emag_status'    => $emag_status,
				'last_synced_at' => $now->format( 'Y-m-d H:i:s' ),
			),
			array( 'id' => $map_id )
		);
	}

	/**
	 * Current UTC timestamp formatted for MySQL DATETIME.
	 *
	 * @return string
	 */
	private function nowString(): string {
		return gmdate( 'Y-m-d H:i:s' );
	}

	/**
	 * Fully-qualified table name.
	 *
	 * @return string
	 */
	private function tableName(): string {
		return $this->wpdb->prefix . 'emag_order_map';
	}
}
