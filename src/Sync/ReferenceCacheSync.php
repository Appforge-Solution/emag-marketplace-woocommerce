<?php
/**
 * Scheduled refresh for all reference caches of a single account.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Sync;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Api\Resource\AddressesClient;
use AppForge\EmagWooCommerce\Api\Resource\CategoryClient;
use AppForge\EmagWooCommerce\Api\Resource\CourierAccountsClient;
use AppForge\EmagWooCommerce\Api\Resource\HandlingTimeClient;
use AppForge\EmagWooCommerce\Api\Resource\LocalityClient;
use AppForge\EmagWooCommerce\Api\Resource\VatClient;
use AppForge\EmagWooCommerce\Support\LoggerInterface;
use Throwable;

/**
 * Orchestrates the 24h refresh of every cached reference resource.
 *
 * Triggered by an Action Scheduler hook registered in the plugin
 * bootstrap; iterates each resource client and logs (but swallows)
 * per-client failures so one flaky endpoint cannot block the others.
 */
final class ReferenceCacheSync {

	/**
	 * Construct the sync orchestrator.
	 *
	 * @param CategoryClient        $categories       Category resource client.
	 * @param VatClient             $vat              VAT resource client.
	 * @param HandlingTimeClient    $handling_time    Handling-time resource client.
	 * @param LocalityClient        $locality         Locality resource client.
	 * @param CourierAccountsClient $courier_accounts Courier accounts resource client.
	 * @param AddressesClient       $addresses        Seller addresses resource client.
	 * @param AccountRepository     $accounts         Account repository.
	 * @param LoggerInterface       $logger           Logger for per-client failures.
	 */
	public function __construct(
		private readonly CategoryClient $categories,
		private readonly VatClient $vat,
		private readonly HandlingTimeClient $handling_time,
		private readonly LocalityClient $locality,
		private readonly CourierAccountsClient $courier_accounts,
		private readonly AddressesClient $addresses,
		private readonly AccountRepository $accounts,
		private readonly LoggerInterface $logger,
	) {
	}

	/**
	 * Refresh every reference cache for the account identified by `$account_id`.
	 *
	 * @param int $account_id Primary key of the account to refresh.
	 *
	 * @return void
	 */
	public function run( int $account_id ): void {
		$account = $this->accounts->find( $account_id );
		if ( ! $account instanceof Account ) {
			$this->logger->warning(
				'ReferenceCacheSync: account not found',
				array( 'account_id' => $account_id )
			);
			return;
		}

		$jobs = array(
			'categories'       => $this->categories,
			'vat'              => $this->vat,
			'handling_time'    => $this->handling_time,
			'locality'         => $this->locality,
			'courier_accounts' => $this->courier_accounts,
			'addresses'        => $this->addresses,
		);

		foreach ( $jobs as $label => $client ) {
			try {
				$client->refresh( $account );
			} catch ( Throwable $e ) {
				$this->logger->warning(
					'ReferenceCacheSync: client failed',
					array(
						'resource'   => $label,
						'account_id' => $account_id,
						'error'      => $e->getMessage(),
					)
				);
			}
		}
	}
}
