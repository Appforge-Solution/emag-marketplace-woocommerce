<?php
/**
 * Periodic RMA importer: pulls rma/read, upserts the map, creates
 * WC refunds on terminal status transitions.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Rma;

use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Api\Resource\RmaClient;
use AppForge\EmagWooCommerce\Exceptions\ApiException;
use AppForge\EmagWooCommerce\Orders\OrderMapRepository;
use AppForge\EmagWooCommerce\Support\Clock;
use AppForge\EmagWooCommerce\Support\LoggerInterface;
use WC_Order;

/**
 * Orchestrates the eMAG RMA pull + sync pipeline.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties.
 */
class RmaImporter {

	/**
	 * Construct the importer.
	 *
	 * @param RmaClient          $client        RMA API client.
	 * @param RmaMapRepository   $maps          RMA map repository.
	 * @param OrderMapRepository $orders        Order map repository.
	 * @param WcRefundLinker     $refund_linker Refund linker.
	 * @param AccountRepository  $accounts      Account repository.
	 * @param LoggerInterface    $logger        Logger.
	 * @param Clock              $clock         Clock.
	 */
	public function __construct(
		private readonly RmaClient $client,
		private readonly RmaMapRepository $maps,
		private readonly OrderMapRepository $orders,
		private readonly WcRefundLinker $refund_linker,
		private readonly AccountRepository $accounts,
		private readonly LoggerInterface $logger,
		private readonly Clock $clock,
	) {
	}

	/**
	 * Run the importer for one account.
	 *
	 * @param int $account_id Account id.
	 *
	 * @return int Number of RMAs processed.
	 */
	public function run( int $account_id ): int {

		$account = $this->accounts->find( $account_id );
		if ( null === $account ) {
			$this->logger->warning( 'RmaImporter: account not found', array( 'account_id' => $account_id ) );
			return 0;
		}

		$mapper    = new RmaStatusMapper();
		$processed = 0;
		for ( $page = 1; $page <= 20; $page++ ) {
			try {
				$rows = $this->client->read( $account, array(), $page, 100 );
			} catch ( ApiException $e ) {
				$this->logger->error(
					'RmaImporter: read failed',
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
				$rma = Rma::fromApiRow( $row );
				if ( 0 === $rma->emagId ) {
					continue;
				}

				$now    = $this->clock->now();
				$status = RmaStatus::tryFrom( $rma->status ) ?? RmaStatus::New;
				$map    = $this->maps->findByEmagRmaId( $account_id, $rma->emagId );

				if ( null === $map ) {
					$order_map   = $this->orders->findByEmagOrderId( $account_id, $rma->orderId );
					$wc_order_id = null !== $order_map ? $order_map->wcOrderId : 0;
					$map_id      = $this->maps->create(
						new RmaMap( null, $account_id, $rma->emagId, $wc_order_id, null, $rma->status, $now, $now )
					);
					$map         = new RmaMap( $map_id, $account_id, $rma->emagId, $wc_order_id, null, $rma->status, $now, $now );
				} elseif ( null !== $map->id ) {
					$this->maps->updateStatus( $map->id, $rma->status, $now );
				}

				if ( 3 === $rma->returnType && $mapper->shouldRefund( $status ) && null !== $map->id && null === $map->wcRefundId && $map->wcOrderId > 0 ) {
					$order = function_exists( 'wc_get_order' ) ? wc_get_order( $map->wcOrderId ) : null;
					if ( $order instanceof WC_Order ) {
						try {
							$refund_id = $this->refund_linker->createRefund( $order, $rma, $rma->products );
							$this->maps->linkRefund( $map->id, $refund_id );
						} catch ( \Throwable $e ) {
							$this->logger->error(
								'RmaImporter: refund creation failed',
								array(
									'emag_rma_id' => $rma->emagId,
									'error'       => $e->getMessage(),
								)
							);
						}
					}
				}

				++$processed;
			}

			if ( count( $rows ) < 100 ) {
				break;
			}
		}

		$this->logger->info(
			'RmaImporter run completed',
			array(
				'account_id' => $account_id,
				'processed'  => $processed,
			)
		);

		return $processed;
	}
}
