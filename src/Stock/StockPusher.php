<?php
/**
 * Pushes a single WC stock change to eMAG via `offer_stock/{id}`.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Stock;

use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Api\Resource\OfferStockClient;
use AppForge\EmagWooCommerce\Catalog\ListingRepository;
use AppForge\EmagWooCommerce\Exceptions\ApiException;
use AppForge\EmagWooCommerce\Exceptions\RateLimitException;
use AppForge\EmagWooCommerce\Support\Clock;
use AppForge\EmagWooCommerce\Support\LoggerInterface;

/**
 * Action Scheduler callback that pushes a single listing's stock to
 * eMAG. Looks up the WC stock for the product
 * (or its variation), calls the lightweight `offer_stock/{id}`
 * endpoint, and reschedules itself on rate-limit responses.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties.
 */
class StockPusher {

	/**
	 * Rescheduling delay after a rate-limit response.
	 */
	private const RATE_LIMIT_RESCHEDULE = 30;

	/**
	 * Construct the pusher.
	 *
	 * @param ListingRepository $listings Listings repository.
	 * @param AccountRepository $accounts Accounts repository.
	 * @param OfferStockClient  $client   Offer-stock API client.
	 * @param LoggerInterface   $logger   Logger.
	 * @param Clock             $clock    Clock.
	 */
	public function __construct(
		private readonly ListingRepository $listings,
		private readonly AccountRepository $accounts,
		private readonly OfferStockClient $client,
		private readonly LoggerInterface $logger,
		private readonly Clock $clock,
	) {
	}

	/**
	 * Push the stock for a single listing.
	 *
	 * @param int $listing_id Listing id.
	 *
	 * @return void
	 */
	public function run( int $listing_id ): void {

		$listing = $this->listings->find( $listing_id );
		if ( null === $listing ) {
			$this->logger->warning(
				'StockPusher: listing not found',
				array( 'listing_id' => $listing_id )
			);
			return;
		}
		if ( null === $listing->emagProductId ) {
			$this->logger->debug(
				'StockPusher: listing has no eMAG product id yet; skipping push',
				array( 'listing_id' => $listing_id )
			);
			return;
		}

		$account = $this->accounts->find( $listing->accountId );
		if ( null === $account ) {
			$this->logger->warning(
				'StockPusher: account not found',
				array(
					'listing_id' => $listing_id,
					'account_id' => $listing->accountId,
				)
			);
			return;
		}

		$stock = $this->resolveWcStock( $listing->wcProductId, $listing->wcVariationId );

		try {
			$this->client->save( $account, (int) $listing->emagProductId, $stock );
			$this->listings->markSynced(
				$listing_id,
				$listing->emagProductId,
				$listing->lastSentPayloadHash ?? '',
				$this->clock->now()
			);
		} catch ( RateLimitException $e ) {
			$this->logger->warning(
				'StockPusher: rate limited; rescheduling',
				array(
					'listing_id' => $listing_id,
					'delay'      => max( self::RATE_LIMIT_RESCHEDULE, $e->retryAfterSeconds() ),
				)
			);
			if ( function_exists( 'as_schedule_single_action' ) ) {
				as_schedule_single_action(
					time() + max( self::RATE_LIMIT_RESCHEDULE, $e->retryAfterSeconds() ),
					StockSyncListener::HOOK_PUSH,
					array( $listing_id ),
					StockSyncListener::GROUP
				);
			}
		} catch ( ApiException $e ) {
			$this->logger->error(
				'StockPusher: eMAG API error',
				array(
					'listing_id' => $listing_id,
					'error'      => $e->getMessage(),
				)
			);
			$this->listings->markFailed( $listing_id, $e->getMessage() );
		}
	}

	/**
	 * Resolve the WC stock for either a product or a specific variation.
	 *
	 * @param int      $wc_product_id   WC product id.
	 * @param int|null $wc_variation_id WC variation id, or null for simple products.
	 *
	 * @return int
	 */
	private function resolveWcStock( int $wc_product_id, ?int $wc_variation_id ): int {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return 0;
		}
		$target_id = $wc_variation_id ?? $wc_product_id;
		$product   = wc_get_product( $target_id );
		if ( ! is_object( $product ) ) {
			return 0;
		}
		if ( ! method_exists( $product, 'get_stock_quantity' ) ) {
			return 0;
		}
		$qty = $product->get_stock_quantity();
		if ( ! is_numeric( $qty ) ) {
			return 0;
		}
		return max( 0, min( 65535, (int) $qty ) );
	}
}
