<?php
/**
 * Paginated order pull from eMAG into WooCommerce.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Orders;

use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Api\Resource\OrderClient;
use AppForge\EmagWooCommerce\Exceptions\ApiException;
use AppForge\EmagWooCommerce\Support\Clock;
use AppForge\EmagWooCommerce\Support\LoggerInterface;

/**
 * Orchestrates the `order/read` pull pipeline.
 *
 * For every page pulled from eMAG, it upserts into the
 * {@see OrderMapRepository} and materialises the WC order via
 * {@see OrderFactory::createOrUpdateWcOrder()}. Newly-seen orders
 * are acknowledged back via {@see OrderAcknowledger}.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties.
 */
class OrderImporter {

	/**
	 * Construct the importer.
	 *
	 * @param OrderClient        $client        Order resource client.
	 * @param OrderFactory       $factory       Factory building WC orders.
	 * @param OrderMapRepository $repository    Map repository.
	 * @param OrderAcknowledger  $acknowledger  Acknowledger.
	 * @param AccountRepository  $accounts      Account repository.
	 * @param LoggerInterface    $logger        Logger.
	 * @param Clock              $clock         Clock used for timestamps.
	 */
	public function __construct(
		private readonly OrderClient $client,
		private readonly OrderFactory $factory,
		private readonly OrderMapRepository $repository,
		private readonly OrderAcknowledger $acknowledger,
		private readonly AccountRepository $accounts,
		private readonly LoggerInterface $logger,
		private readonly Clock $clock,
	) {
	}

	/**
	 * Run the importer for a given account.
	 *
	 * @param int                  $account_id Account id.
	 * @param array<string, mixed> $filters    Optional `order/read` filters.
	 * @param int                  $max_pages  Maximum pages to pull.
	 *
	 * @return int Number of orders processed.
	 */
	public function run( int $account_id, array $filters = array(), int $max_pages = 10 ): int {

		$account = $this->accounts->find( $account_id );
		if ( null === $account || ! $account->isActive ) {
			$this->logger->warning( 'OrderImporter: account not found', array( 'account_id' => $account_id ) );
			return 0;
		}

		$processed = 0;
		for ( $page = 1; $page <= $max_pages; $page++ ) {
			try {
				$rows = $this->client->read( $account, $filters, $page, 100 );
			} catch ( ApiException $e ) {
				$this->logger->error(
					'OrderImporter: read failed',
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
				$emag_order = EmagOrder::fromApiRow( $row );
				if ( $emag_order->id < 1 || ! is_numeric( $row['status'] ?? null ) || ! in_array( (string) $row['status'], array( '0', '1', '2', '3', '4', '5' ), true ) || ! in_array( $emag_order->type, array( 2, 3 ), true ) || 0 === $emag_order->isComplete ) {
					continue;
				}

				$existing = $this->repository->findByEmagOrderId( $account_id, $emag_order->id );
				try {
					$wc_order = $this->factory->createOrUpdateWcOrder( $account, $emag_order, $existing );
				} catch ( \Throwable $e ) {
					$this->logger->error(
						'OrderImporter: factory failure',
						array(
							'account_id'    => $account_id,
							'emag_order_id' => $emag_order->id,
							'error'         => $e->getMessage(),
						)
					);
					continue;
				}

				$now = $this->clock->now();
				if ( null === $existing ) {
					$map = new OrderMap(
						null,
						$account_id,
						$emag_order->id,
						$wc_order->get_id(),
						$emag_order->status->value,
						$now,
						$now,
					);
					if ( $this->repository->create( $map ) < 1 ) {
						$this->logger->error( 'Order mapping could not be saved.', array( 'wc_order_id' => $wc_order->get_id() ) );
						continue;
					}
				} elseif ( null !== $existing->id ) {
					$this->repository->updateStatus( $existing->id, $emag_order->status->value, $now );
				}

				if ( 3 === $emag_order->type && 1 === $emag_order->status->value ) {
					$this->acknowledger->acknowledge( $account, $emag_order->id );
				}
				++$processed;
			}

			if ( count( $rows ) < 100 ) {
				break;
			}
		}

		$this->logger->info(
			'OrderImporter run completed',
			array(
				'account_id' => $account_id,
				'processed'  => $processed,
			)
		);

		return $processed;
	}
}
