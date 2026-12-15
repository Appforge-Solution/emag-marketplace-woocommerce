<?php
/**
 * Action Scheduler callback handler for eMAG push notifications.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Orders\Callback;

use AppForge\EmagWooCommerce\Support\LoggerInterface;

/**
 * Dispatches a previously-enqueued async callback to the relevant
 * downstream hook. For order events we schedule an order sync for
 * the account named in the payload.
 */
final class CallbackHandler {

	/**
	 * Construct the handler.
	 *
	 * @param LoggerInterface $logger       Logger.
	 */
	public function __construct(
		private readonly LoggerInterface $logger,
	) {
	}

	/**
	 * Handle a single enqueued callback.
	 *
	 * @param string               $event   Event name from the URL.
	 * @param array<string, mixed> $payload Decoded JSON body.
	 *
	 * @return void
	 */
	public function handle( string $event, array $payload ): void {

		$account_id_raw = $payload['account_id'] ?? null;
		$account_id     = is_scalar( $account_id_raw ) ? (int) $account_id_raw : 0;

		$this->logger->info(
			'eMAG callback received',
			array(
				'event'      => $event,
				'account_id' => $account_id,
			)
		);

		if ( 0 === $account_id ) {
			return;
		}

		switch ( $event ) {
			case 'order.new':
			case 'order.updated':
			case 'order.canceled':
			case 'order.cancelled':
				if ( function_exists( 'as_enqueue_async_action' ) ) {
					$args = array( $account_id );
					if ( is_numeric( $payload['order_id'] ?? null ) ) {
						$args[] = (int) $payload['order_id'];
					}
					as_enqueue_async_action( 'emag/sync/orders', $args, 'emag-orders', true );
				}
				return;

			default:
				$this->logger->warning( 'Unhandled eMAG callback event', array( 'event' => $event ) );
		}
	}
}
