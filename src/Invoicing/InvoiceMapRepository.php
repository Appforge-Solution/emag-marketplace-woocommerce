<?php
/**
 * Repository for the emag_invoice_map table.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Invoicing;

use DateTimeImmutable;
use wpdb;

/**
 * CRUD gateway for the `emag_invoice_map` table.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties.
 * phpcs:disable WordPress.DB.DirectDatabaseQuery -- Custom table requires direct wpdb access.
 * phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is composed from $wpdb->prefix.
 */
class InvoiceMapRepository {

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
	 * Insert a new invoice map row.
	 *
	 * @param InvoiceMap $map Map.
	 *
	 * @return int
	 */
	public function create( InvoiceMap $map ): int {
		$this->wpdb->insert(
			$this->tableName(),
			array(
				'account_id'      => $map->accountId,
				'emag_invoice_id' => $map->emagInvoiceId,
				'wc_order_id'     => $map->wcOrderId,
				'type'            => $map->type,
				'emitted_at'      => null !== $map->emittedAt ? $map->emittedAt->format( 'Y-m-d H:i:s' ) : null,
				'pdf_cached_at'   => null !== $map->pdfCachedAt ? $map->pdfCachedAt->format( 'Y-m-d H:i:s' ) : null,
				'created_at'      => gmdate( 'Y-m-d H:i:s' ),
			)
		);
		return (int) $this->wpdb->insert_id;
	}

	/**
	 * Find a map by (account, emag invoice id, type).
	 *
	 * @param int    $account_id        Account id.
	 * @param string $emag_invoice_id   eMAG invoice id.
	 * @param string $type              Type (invoice|customer_invoice|storno).
	 *
	 * @return InvoiceMap|null
	 */
	public function findOne( int $account_id, string $emag_invoice_id, string $type ): ?InvoiceMap {
		$sql = $this->wpdb->prepare( 'SELECT * FROM %i WHERE account_id = %d AND emag_invoice_id = %s AND type = %s LIMIT 1', $this->tableName(), $account_id, $emag_invoice_id, $type );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql was just produced by $wpdb->prepare().
		$row = $this->wpdb->get_row( $sql, ARRAY_A );
		return is_array( $row ) ? InvoiceMap::fromRow( $row ) : null;
	}

	/**
	 * Find every invoice map for a WC order id.
	 *
	 * @param int $wc_order_id WC order id.
	 *
	 * @return list<InvoiceMap>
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
					$out[] = InvoiceMap::fromRow( $row );
				}
			}
		}
		return $out;
	}

	/**
	 * Record that the PDF for a given invoice map was just cached.
	 *
	 * @param int               $map_id Map id.
	 * @param DateTimeImmutable $at     Timestamp.
	 *
	 * @return void
	 */
	public function markPdfCached( int $map_id, DateTimeImmutable $at ): void {
		$this->wpdb->update(
			$this->tableName(),
			array( 'pdf_cached_at' => $at->format( 'Y-m-d H:i:s' ) ),
			array( 'id' => $map_id )
		);
	}

	/**
	 * Fully-qualified table name.
	 *
	 * @return string
	 */
	private function tableName(): string {
		return $this->wpdb->prefix . 'emag_invoice_map';
	}
}
