<?php
/**
 * Thin wrapper around the `order/acknowledge` endpoint.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Orders;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\Resource\OrderClient;
use AppForge\EmagWooCommerce\Exceptions\ApiException;
use AppForge\EmagWooCommerce\Support\LoggerInterface;

/**
 * Dispatches an acknowledgment for one eMAG order.
 *
 * Errors are swallowed and surfaced via a warning log; the importer
 * treats acknowledgement as best-effort so one bad response doesn't
 * block the rest of the page.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties.
 */
class OrderAcknowledger {

	/**
	 * Construct the acknowledger.
	 *
	 * @param OrderClient     $client OrderClient used to dispatch the call.
	 * @param LoggerInterface $logger Logger.
	 */
	public function __construct(
		private readonly OrderClient $client,
		private readonly LoggerInterface $logger,
	) {
	}

	/**
	 * Acknowledge an eMAG order; log and swallow ApiException failures.
	 *
	 * @param Account $account       Account whose credentials sign the call.
	 * @param int     $emag_order_id eMAG order id.
	 *
	 * @return void
	 */
	public function acknowledge( Account $account, int $emag_order_id ): void {
		try {
			$this->client->acknowledge( $account, $emag_order_id );
			if ( function_exists( 'as_enqueue_async_action' ) && null !== $account->id ) {
				as_enqueue_async_action( Jobs\OrderSyncJob::HOOK, array( $account->id, $emag_order_id ), Jobs\OrderSyncJob::GROUP, true );
			}
		} catch ( ApiException $e ) {
			$this->logger->warning(
				'eMAG order acknowledge failed',
				array(
					'account_id'    => $account->id,
					'emag_order_id' => $emag_order_id,
					'error'         => $e->getMessage(),
				)
			);
		}
	}
}
