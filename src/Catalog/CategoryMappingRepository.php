<?php
/**
 * Repository for the emag_category_map table.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Catalog;

use wpdb;

/**
 * CRUD gateway for the `emag_category_map` table.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties that are part of the CategoryMapping public contract.
 * phpcs:disable WordPress.DB.DirectDatabaseQuery -- Custom table requires direct wpdb access; no WP cache applies.
 * phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is composed from $wpdb->prefix, not user input.
 */
class CategoryMappingRepository {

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
	 * Upsert a category mapping row.
	 *
	 * Inserts when `id` is null, otherwise updates in place.
	 *
	 * @param CategoryMapping $mapping Mapping to persist.
	 *
	 * @return int Primary key of the persisted row.
	 */
	public function save( CategoryMapping $mapping ): int {
		$now  = $this->nowString();
		$json = wp_json_encode( $mapping->characteristicMappingJson );
		$json = is_string( $json ) ? $json : '{}';
		$row  = array(
			'account_id'                  => $mapping->accountId,
			'wc_term_id'                  => $mapping->wcTermId,
			'emag_category_id'            => $mapping->emagCategoryId,
			'characteristic_mapping_json' => $json,
			'family_type_id'              => $mapping->familyTypeId,
			'updated_at'                  => $now,
		);

		if ( null === $mapping->id ) {
			$row['created_at'] = $now;
			$this->wpdb->insert( $this->tableName(), $row );
			return (int) $this->wpdb->insert_id;
		}

		$this->wpdb->update( $this->tableName(), $row, array( 'id' => $mapping->id ) );
		return $mapping->id;
	}

	/**
	 * Look up a mapping for a WC term under an account.
	 *
	 * @param int $account_id Account id.
	 * @param int $wc_term_id WC `product_cat` term id.
	 *
	 * @return CategoryMapping|null
	 */
	public function findForTerm( int $account_id, int $wc_term_id ): ?CategoryMapping {
		$sql = $this->wpdb->prepare( 'SELECT * FROM %i WHERE account_id = %d AND wc_term_id = %d LIMIT 1', $this->tableName(), $account_id, $wc_term_id );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql was just produced by $wpdb->prepare().
		$row = $this->wpdb->get_row( $sql, ARRAY_A );
		return is_array( $row ) ? CategoryMapping::fromRow( $row ) : null;
	}

	/**
	 * Load every mapping for an account.
	 *
	 * @param int $account_id Account id.
	 *
	 * @return list<CategoryMapping>
	 */
	public function allByAccount( int $account_id ): array {
		$sql = $this->wpdb->prepare( 'SELECT * FROM %i WHERE account_id = %d ORDER BY id ASC', $this->tableName(), $account_id );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql was just produced by $wpdb->prepare().
		$rows = $this->wpdb->get_results( $sql, ARRAY_A );
		$out  = array();
		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				if ( is_array( $row ) ) {
					// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline @var narrows the row shape.
					/** @var array<string, mixed> $row */
					$out[] = CategoryMapping::fromRow( $row );
				}
			}
		}
		return $out;
	}

	/**
	 * Delete a mapping row.
	 *
	 * @param int $id Primary key.
	 *
	 * @return void
	 */
	public function delete( int $id ): void {
		$this->wpdb->delete( $this->tableName(), array( 'id' => $id ) );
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
	 * Fully-qualified category map table name.
	 *
	 * @return string
	 */
	private function tableName(): string {
		return $this->wpdb->prefix . 'emag_category_map';
	}
}
