<?php
/**
 * Readonly DTO mirroring a row in the emag_invoice_map table.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Invoicing;

use DateTimeImmutable;
use Exception;

/**
 * Binds an eMAG invoice id to a WC order; carries the invoice type
 * (invoice|customer_invoice|storno), emission timestamp, and PDF
 * cache timestamp.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly DTO property names are part of the public contract.
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
 */
final readonly class InvoiceMap {

	public const TYPE_INVOICE          = 'invoice';
	public const TYPE_CUSTOMER_INVOICE = 'customer_invoice';
	public const TYPE_STORNO           = 'storno';

	/**
	 * Construct the DTO.
	 *
	 * @param int|null               $id            Primary key.
	 * @param int                    $accountId     Account id.
	 * @param string                 $emagInvoiceId eMAG invoice id.
	 * @param int                    $wcOrderId     WC order id.
	 * @param string                 $type          Invoice type.
	 * @param DateTimeImmutable|null $emittedAt     Emission timestamp.
	 * @param DateTimeImmutable|null $pdfCachedAt   PDF cache timestamp.
	 * @param DateTimeImmutable|null $createdAt     Creation timestamp.
	 */
	public function __construct(
		public ?int $id,
		public int $accountId,
		public string $emagInvoiceId,
		public int $wcOrderId,
		public string $type,
		public ?DateTimeImmutable $emittedAt,
		public ?DateTimeImmutable $pdfCachedAt,
		public ?DateTimeImmutable $createdAt,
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
			isset( $row['id'] ) && is_scalar( $row['id'] ) ? (int) $row['id'] : null,
			isset( $row['account_id'] ) && is_scalar( $row['account_id'] ) ? (int) $row['account_id'] : 0,
			isset( $row['emag_invoice_id'] ) && is_scalar( $row['emag_invoice_id'] ) ? (string) $row['emag_invoice_id'] : '',
			isset( $row['wc_order_id'] ) && is_scalar( $row['wc_order_id'] ) ? (int) $row['wc_order_id'] : 0,
			isset( $row['type'] ) && is_scalar( $row['type'] ) ? (string) $row['type'] : self::TYPE_INVOICE,
			isset( $row['emitted_at'] ) && is_string( $row['emitted_at'] ) && '' !== $row['emitted_at'] ? new DateTimeImmutable( $row['emitted_at'] ) : null,
			isset( $row['pdf_cached_at'] ) && is_string( $row['pdf_cached_at'] ) && '' !== $row['pdf_cached_at'] ? new DateTimeImmutable( $row['pdf_cached_at'] ) : null,
			isset( $row['created_at'] ) && is_string( $row['created_at'] ) && '' !== $row['created_at'] ? new DateTimeImmutable( $row['created_at'] ) : null,
		);
	}
}
