<?php
/**
 * Action Scheduler callback pulling invoices + customer-invoices.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Invoicing\Jobs;

use AppForge\EmagWooCommerce\Invoicing\CustomerInvoiceImporter;
use AppForge\EmagWooCommerce\Invoicing\InvoiceImporter;
use AppForge\EmagWooCommerce\Support\LoggerInterface;

/**
 * Hourly sync job that runs both invoice importers for a single
 * account.
 */
final class InvoiceSyncJob {

	public const HOOK  = 'emag/sync/invoices';
	public const GROUP = 'emag-invoices';

	/**
	 * Construct the job.
	 *
	 * @param InvoiceImporter         $invoices          Invoice importer.
	 * @param CustomerInvoiceImporter $customer_invoices Customer-invoice importer.
	 * @param LoggerInterface         $logger            Logger.
	 */
	public function __construct(
		private readonly InvoiceImporter $invoices,
		private readonly CustomerInvoiceImporter $customer_invoices,
		private readonly LoggerInterface $logger,
	) {
	}

	/**
	 * Execute one sync pass.
	 *
	 * @param int $account_id Account id.
	 *
	 * @return void
	 */
	public function run( int $account_id ): void {
		try {
			$this->invoices->run( $account_id );
		} catch ( \Throwable $e ) {
			$this->logger->error(
				'InvoiceSyncJob: invoices failed',
				array(
					'account_id' => $account_id,
					'error'      => $e->getMessage(),
				)
			);
		}
		try {
			$this->customer_invoices->run( $account_id );
		} catch ( \Throwable $e ) {
			$this->logger->error(
				'InvoiceSyncJob: customer invoices failed',
				array(
					'account_id' => $account_id,
					'error'      => $e->getMessage(),
				)
			);
		}
	}
}
