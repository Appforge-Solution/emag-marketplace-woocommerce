<?php
/**
 * Action Scheduler callback that refreshes validation statuses for an account.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Catalog\Jobs;

use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Catalog\ValidationStatusReader;
use AppForge\EmagWooCommerce\Support\LoggerInterface;
use Throwable;

/**
 * Loops over pages of `product_offer/read` for an account until no
 * more rows are returned, delegating to {@see ValidationStatusReader}.
 */
class ReadValidationJob {

	/**
	 * Hard cap on pages processed per invocation to avoid runaway loops.
	 *
	 * @var int
	 */
	private const MAX_PAGES = 50;

	/**
	 * Default page size.
	 *
	 * @var int
	 */
	private const PER_PAGE = 100;

	/**
	 * Construct the job.
	 *
	 * @param ValidationStatusReader $reader   Validation reader.
	 * @param AccountRepository      $accounts Accounts repository.
	 * @param LoggerInterface        $logger   Logger.
	 */
	public function __construct(
		private readonly ValidationStatusReader $reader,
		private readonly AccountRepository $accounts,
		private readonly LoggerInterface $logger,
	) {
	}

	/**
	 * Action Scheduler entry point.
	 *
	 * @param int $account_id Account id.
	 *
	 * @return void
	 */
	public function run( int $account_id ): void {
		$account = $this->accounts->find( $account_id );
		if ( null === $account ) {
			$this->logger->warning(
				'Validation refresh skipped; account not found',
				array( 'account_id' => $account_id )
			);
			return;
		}

		try {
			for ( $page = 1; $page <= self::MAX_PAGES; $page++ ) {
				$processed = $this->reader->refresh( $account, $page, self::PER_PAGE );
				if ( $processed < 1 ) {
					return;
				}
			}
		} catch ( Throwable $e ) {
			$this->logger->error(
				'Unexpected error during validation refresh',
				array(
					'account_id' => $account_id,
					'error'      => $e->getMessage(),
				)
			);
		}
	}
}
