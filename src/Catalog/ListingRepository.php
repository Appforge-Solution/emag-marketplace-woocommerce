<?php
/**
 * Repository for the emag_listings table.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Catalog;

use AppForge\EmagWooCommerce\Enums\SyncStatus;
use AppForge\EmagWooCommerce\Enums\ValidationStatus;
use DateTimeImmutable;
use wpdb;

/**
 * CRUD gateway for the `emag_listings` table.
 *
 * Implements the narrow set of operations used by the catalog
 * publisher: lookup by WC product/variation, lookup by eMAG product
 * id, and bulk pending-listing retrieval for the scheduled publisher.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties that are part of the Listing public contract.
 * phpcs:disable WordPress.DB.DirectDatabaseQuery -- Custom table requires direct wpdb access; no WP cache applies.
 * phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is composed from $wpdb->prefix, not user input.
 */
class ListingRepository {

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
	 * Insert a new listing row.
	 *
	 * @param Listing $listing Listing to persist.
	 *
	 * @return int Newly-assigned primary key.
	 */
	public function create( Listing $listing ): int {
		$now = $this->nowString();
		$this->wpdb->insert( $this->tableName(), $this->toRow( $listing, $now, $now ) );
		return (int) $this->wpdb->insert_id;
	}

	/**
	 * Update an existing listing row.
	 *
	 * @param Listing $listing Listing to update; must carry an id.
	 *
	 * @return void
	 */
	public function update( Listing $listing ): void {
		$id = $listing->id;
		if ( null === $id ) {
			return;
		}
		$this->wpdb->update( $this->tableName(), $this->toRow( $listing, null, $this->nowString() ), array( 'id' => $id ) );
	}

	/**
	 * Delete a listing row.
	 *
	 * @param int $id Primary key.
	 *
	 * @return void
	 */
	public function delete( int $id ): void {
		$this->wpdb->delete( $this->tableName(), array( 'id' => $id ) );
	}

	/**
	 * Load a listing by primary key.
	 *
	 * @param int $id Primary key.
	 *
	 * @return Listing|null
	 */
	public function find( int $id ): ?Listing {
		$sql = $this->wpdb->prepare( 'SELECT * FROM %i WHERE id = %d LIMIT 1', $this->tableName(), $id );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql was just produced by $wpdb->prepare().
		$row = $this->wpdb->get_row( $sql, ARRAY_A );
		return is_array( $row ) ? Listing::fromRow( $row ) : null;
	}

	/**
	 * Look up a listing by WC (product, variation) pair within an account.
	 *
	 * @param int      $account_id      Account id.
	 * @param int      $wc_product_id   WC product id.
	 * @param int|null $wc_variation_id WC variation id, or null for simple products.
	 *
	 * @return Listing|null
	 */
	public function findByWcProduct( int $account_id, int $wc_product_id, ?int $wc_variation_id ): ?Listing {
		if ( null === $wc_variation_id ) {
			$sql = $this->wpdb->prepare( 'SELECT * FROM %i WHERE account_id = %d AND wc_product_id = %d AND wc_variation_id IS NULL LIMIT 1', $this->tableName(), $account_id, $wc_product_id );
		} else {
			$sql = $this->wpdb->prepare( 'SELECT * FROM %i WHERE account_id = %d AND wc_product_id = %d AND wc_variation_id = %d LIMIT 1', $this->tableName(), $account_id, $wc_product_id, $wc_variation_id );
		}
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql was just produced by $wpdb->prepare().
		$row = $this->wpdb->get_row( $sql, ARRAY_A );
		return is_array( $row ) ? Listing::fromRow( $row ) : null;
	}

	/**
	 * Look up a listing by its eMAG product id.
	 *
	 * @param int    $account_id       Account id.
	 * @param string $emag_product_id  eMAG part_number_key.
	 *
	 * @return Listing|null
	 */
	public function findByEmagProductId( int $account_id, string $emag_product_id ): ?Listing {
		$sql = $this->wpdb->prepare( 'SELECT * FROM %i WHERE account_id = %d AND emag_product_id = %s LIMIT 1', $this->tableName(), $account_id, $emag_product_id );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql was just produced by $wpdb->prepare().
		$row = $this->wpdb->get_row( $sql, ARRAY_A );
		return is_array( $row ) ? Listing::fromRow( $row ) : null;
	}

	/**
	 * Load the oldest pending listings for an account.
	 *
	 * @param int $account_id Account id.
	 * @param int $limit      Max listings to return.
	 *
	 * @return list<Listing>
	 */
	public function pendingForAccount( int $account_id, int $limit = 50 ): array {
		$sql = $this->wpdb->prepare( 'SELECT * FROM %i WHERE account_id = %d AND sync_status = %s ORDER BY id ASC LIMIT %d', $this->tableName(), $account_id, SyncStatus::Pending->value, $limit );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql was just produced by $wpdb->prepare().
		$rows = $this->wpdb->get_results( $sql, ARRAY_A );
		return $this->hydrateAll( is_array( $rows ) ? $rows : array() );
	}

	/**
	 * Load every listing for a given account.
	 *
	 * @param int $account_id Account id.
	 *
	 * @return list<Listing>
	 */
	public function allByAccount( int $account_id ): array {
		$sql = $this->wpdb->prepare( 'SELECT * FROM %i WHERE account_id = %d ORDER BY id ASC', $this->tableName(), $account_id );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql was just produced by $wpdb->prepare().
		$rows = $this->wpdb->get_results( $sql, ARRAY_A );
		return $this->hydrateAll( is_array( $rows ) ? $rows : array() );
	}

	/**
	 * Mark a listing as successfully synced.
	 *
	 * @param int               $listing_id       Listing id.
	 * @param string            $emag_product_id  eMAG part_number_key we just bound.
	 * @param string            $payload_hash     SHA-256 of the payload just sent.
	 * @param DateTimeImmutable $now              Timestamp to use for last_synced_at.
	 *
	 * @return void
	 */
	public function markSynced( int $listing_id, string $emag_product_id, string $payload_hash, DateTimeImmutable $now ): void {
		$this->wpdb->update(
			$this->tableName(),
			array(
				'sync_status'            => SyncStatus::Synced->value,
				'emag_product_id'        => $emag_product_id,
				'last_sent_payload_hash' => $payload_hash,
				'last_synced_at'         => $now->format( 'Y-m-d H:i:s' ),
				'last_error'             => null,
				'updated_at'             => $this->nowString(),
			),
			array( 'id' => $listing_id )
		);
	}

	/**
	 * Mark a listing as failed with an error message.
	 *
	 * @param int    $listing_id Listing id.
	 * @param string $error      Error message to record.
	 *
	 * @return void
	 */
	public function markFailed( int $listing_id, string $error ): void {
		$this->wpdb->update(
			$this->tableName(),
			array(
				'sync_status' => SyncStatus::Failed->value,
				'last_error'  => $error,
				'updated_at'  => $this->nowString(),
			),
			array( 'id' => $listing_id )
		);
	}

	/**
	 * Update the validation status column.
	 *
	 * @param int              $listing_id Listing id.
	 * @param ValidationStatus $status     New validation status.
	 *
	 * @return void
	 */
	public function updateValidationStatus( int $listing_id, ValidationStatus $status ): void {
		$this->wpdb->update(
			$this->tableName(),
			array(
				'validation_status' => $status->value,
				'updated_at'        => $this->nowString(),
			),
			array( 'id' => $listing_id )
		);
	}

	/**
	 * Hydrate a list of DB rows into Listing instances.
	 *
	 * @param array<int, mixed> $rows Raw rows returned by wpdb.
	 *
	 * @return list<Listing>
	 */
	private function hydrateAll( array $rows ): array {
		$out = array();
		foreach ( $rows as $row ) {
			if ( is_array( $row ) ) {
				// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline @var narrows the row shape.
				/** @var array<string, mixed> $row */
				$out[] = Listing::fromRow( $row );
			}
		}
		return $out;
	}

	/**
	 * Convert a Listing into a wpdb-ready row array.
	 *
	 * @param Listing     $listing    Listing to serialise.
	 * @param string|null $created_at Created-at override, or null to leave it out.
	 * @param string      $updated_at Updated-at timestamp.
	 *
	 * @return array<string, mixed>
	 */
	private function toRow( Listing $listing, ?string $created_at, string $updated_at ): array {
		$row = array(
			'account_id'             => $listing->accountId,
			'wc_product_id'          => $listing->wcProductId,
			'wc_variation_id'        => $listing->wcVariationId,
			'emag_product_id'        => $listing->emagProductId,
			'emag_category_id'       => $listing->emagCategoryId,
			'ean'                    => $listing->ean,
			'sync_status'            => $listing->syncStatus->value,
			'validation_status'      => null !== $listing->validationStatus ? $listing->validationStatus->value : null,
			'last_error'             => $listing->lastError,
			'last_synced_at'         => null !== $listing->lastSyncedAt ? $listing->lastSyncedAt->format( 'Y-m-d H:i:s' ) : null,
			'last_sent_payload_hash' => $listing->lastSentPayloadHash,
			'updated_at'             => $updated_at,
		);
		if ( null !== $created_at ) {
			$row['created_at'] = $created_at;
		}
		return $row;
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
	 * Fully-qualified listings table name.
	 *
	 * @return string
	 */
	private function tableName(): string {
		return $this->wpdb->prefix . 'emag_listings';
	}
}
