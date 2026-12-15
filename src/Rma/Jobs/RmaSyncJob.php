<?php
/**
 * Action Scheduler callback that pulls eMAG RMAs for a single account.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Rma\Jobs;

use AppForge\EmagWooCommerce\Rma\RmaImporter;
use AppForge\EmagWooCommerce\Support\LoggerInterface;

/**
 * Periodic RMA sync job — invokes {@see RmaImporter::run()} for a
 * specific account.
 */
final class RmaSyncJob {

	public const HOOK  = 'emag/sync/rma';
	public const GROUP = 'emag-rma';

	/**
	 * Construct the job.
	 *
	 * @param RmaImporter     $importer Importer invoked per run.
	 * @param LoggerInterface $logger   Logger.
	 */
	public function __construct(
		private readonly RmaImporter $importer,
		private readonly LoggerInterface $logger,
	) {
	}

	/**
	 * Execute one sync pass for a given account.
	 *
	 * @param int $account_id Account id.
	 *
	 * @return void
	 */
	public function run( int $account_id ): void {
		try {
			$this->importer->run( $account_id );
		} catch ( \Throwable $e ) {
			$this->logger->error(
				'RmaSyncJob failed',
				array(
					'account_id' => $account_id,
					'error'      => $e->getMessage(),
				)
			);
		}
	}
}
