<?php
/**
 * Periodic invoice importer: pulls invoice/read, upserts the map.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Invoicing;

use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Api\Resource\InvoiceClient;
use AppForge\EmagWooCommerce\Exceptions\ApiException;
use AppForge\EmagWooCommerce\Orders\OrderMapRepository;
use AppForge\EmagWooCommerce\Support\Clock;
use AppForge\EmagWooCommerce\Support\LoggerInterface;
use DateTimeImmutable;
use Exception;

/**
 * Orchestrates the `invoice/read` pull pipeline.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties.
 */
class InvoiceImporter {

	/**
	 * Construct the importer.
	 *
	 * @param InvoiceClient        $client    Invoice client.
	 * @param InvoiceMapRepository $maps     Map repository.
	 * @param OrderMapRepository   $orders    Order map repository.
	 * @param AccountRepository    $accounts  Account repository.
	 * @param LoggerInterface      $logger    Logger.
	 * @param Clock                $clock     Clock.
	 */
	public function __construct(
		private readonly InvoiceClient $client,
		private readonly InvoiceMapRepository $maps,
		private readonly OrderMapRepository $orders,
		private readonly AccountRepository $accounts,
		private readonly LoggerInterface $logger,
		private readonly Clock $clock,
	) {
	}

	/**
	 * Run the importer for a given account.
	 *
	 * @param int $account_id Account id.
	 *
	 * @return int Invoices processed.
	 */
	public function run( int $account_id ): int {

		$account = $this->accounts->find( $account_id );
		if ( null === $account ) {
			$this->logger->warning( 'InvoiceImporter: account not found', array( 'account_id' => $account_id ) );
			return 0;
		}

		$processed = 0;
		for ( $page = 1; $page <= 20; $page++ ) {
			try {
				$rows = $this->client->read( $account, array(), $page, 100 );
			} catch ( ApiException $e ) {
				$this->logger->error(
					'InvoiceImporter: read failed',
					array(
						'account_id' => $account_id,
						'page'       => $page,
						'error'      => $e->getMessage(),
					)
				);
				break;
			}

			if ( array() === $rows ) {
				break;
			}

			foreach ( $rows as $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}
				// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint.
				/** @var array<string, mixed> $row */
				$emag_invoice_id = is_scalar( $row['number'] ?? null ) ? (string) $row['number'] : '';
				if ( '' === $emag_invoice_id ) {
					continue;
				}
				$emag_order_id = isset( $row['order_id'] ) && is_scalar( $row['order_id'] ) ? (int) $row['order_id'] : 0;

				$wc_order_id = 0;
				if ( $emag_order_id > 0 ) {
					$order_map = $this->orders->findByEmagOrderId( $account_id, $emag_order_id );
					if ( null !== $order_map ) {
						$wc_order_id = $order_map->wcOrderId;
					}
				}

				$existing = $this->maps->findOne( $account_id, $emag_invoice_id, InvoiceMap::TYPE_INVOICE );
				if ( null === $existing ) {
					$emitted_at = $this->parseEmittedAt( $row );
					$this->maps->create(
						new InvoiceMap(
							null,
							$account_id,
							$emag_invoice_id,
							$wc_order_id,
							InvoiceMap::TYPE_INVOICE,
							$emitted_at,
							null,
							$this->clock->now()
						)
					);
				}
				++$processed;
			}

			if ( count( $rows ) < 100 ) {
				break;
			}
		}

		$this->logger->info(
			'InvoiceImporter run completed',
			array(
				'account_id' => $account_id,
				'processed'  => $processed,
			)
		);

		return $processed;
	}

	/**
	 * Parse an emitted_at timestamp from an API row.
	 *
	 * @param array<string, mixed> $row Row.
	 *
	 * @return DateTimeImmutable|null
	 */
	private function parseEmittedAt( array $row ): ?DateTimeImmutable {
		$raw = $row['date'] ?? null;
		if ( ! is_string( $raw ) || '' === $raw ) {
			return null;
		}
		try {
			return new DateTimeImmutable( $raw );
		} catch ( Exception ) {
			return null;
		}
	}
}
