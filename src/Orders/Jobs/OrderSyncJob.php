<?php
/**
 * Action Scheduler callback that pulls eMAG orders for a single account.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Orders\Jobs;

use AppForge\EmagWooCommerce\Orders\OrderImporter;
use AppForge\EmagWooCommerce\Support\LoggerInterface;

/**
 * Periodic order sync job — invokes {@see OrderImporter::run()} for a
 * specific account. Registered with Action Scheduler in
 * {@see \AppForge\EmagWooCommerce\Orders\OrdersServiceProvider::boot()}.
 */
final class OrderSyncJob {

	/**
	 * Action Scheduler hook this job is registered under.
	 */
	public const HOOK = 'emag/sync/orders';

	/**
	 * Action Scheduler group for per-account recurring sync jobs.
	 */
	public const GROUP = 'emag-orders';

	/**
	 * Construct the job.
	 *
	 * @param OrderImporter   $importer Importer invoked per run.
	 * @param LoggerInterface $logger   Logger.
	 */
	public function __construct(
		private readonly OrderImporter $importer,
		private readonly LoggerInterface $logger,
	) {
	}

	/**
	 * Execute one sync pass for a given account.
	 *
	 * @param int $account_id Account id.
	 * @param int $order_id Optional order to refresh.
	 *
	 * @return void
	 */
	public function run( int $account_id, int $order_id = 0 ): void {
		try {
			$this->importer->run( $account_id, $order_id > 0 ? array( 'id' => $order_id ) : array() );
		} catch ( \Throwable $e ) {
			$this->logger->error(
				'OrderSyncJob failed',
				array(
					'account_id' => $account_id,
					'error'      => $e->getMessage(),
				)
			);
		}
	}
}
