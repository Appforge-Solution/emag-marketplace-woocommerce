<?php
/**
 * Hook listener that schedules stock-push jobs when WC stock changes.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Stock;

use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Catalog\ListingRepository;
use AppForge\EmagWooCommerce\Support\LoggerInterface;

/**
 * Watches `woocommerce_product_set_stock` /
 * `woocommerce_variation_set_stock` hooks and schedules an
 * `emag/push/stock` Action Scheduler single-run action per affected
 * listing, with a short delay and a transient-based dedup lock.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties.
 */
class StockSyncListener {

	/**
	 * Action Scheduler hook that triggers a single stock push.
	 *
	 * @var string
	 */
	public const HOOK_PUSH = 'emag/push/stock';

	/**
	 * Action Scheduler group used for stock jobs.
	 *
	 * @var string
	 */
	public const GROUP = 'emag-stock';

	/**
	 * Transient prefix used for the dedup lock.
	 *
	 * @var string
	 */
	public const LOCK_PREFIX = 'emag_stock_lock_';

	/**
	 * Dedup lock TTL in seconds.
	 */
	private const LOCK_TTL = 5;

	/**
	 * Delay between the stock change and the scheduled push, in seconds.
	 */
	private const SCHEDULE_DELAY = 2;

	/**
	 * Construct the listener.
	 *
	 * @param ListingRepository $listings Listings repository.
	 * @param AccountRepository $accounts Accounts repository.
	 * @param LoggerInterface   $logger   Logger.
	 */
	public function __construct(
		private readonly ListingRepository $listings,
		private readonly AccountRepository $accounts,
		private readonly LoggerInterface $logger,
	) {
	}

	/**
	 * Handle a `woocommerce_product_set_stock` event.
	 *
	 * @param int $product_id Product id whose stock just changed.
	 *
	 * @return void
	 */
	public function onProductStockChange( int $product_id ): void {
		if ( $product_id <= 0 ) {
			return;
		}
		$this->scheduleForWcProduct( $product_id, null );
	}

	/**
	 * Handle a `woocommerce_variation_set_stock` event.
	 *
	 * @param int $variation_id Variation id whose stock just changed.
	 *
	 * @return void
	 */
	public function onVariationStockChange( int $variation_id ): void {
		if ( $variation_id <= 0 ) {
			return;
		}

		$parent_id = 0;
		if ( function_exists( 'wc_get_product' ) ) {
			$product = wc_get_product( $variation_id );
			if ( is_object( $product ) && method_exists( $product, 'get_parent_id' ) ) {
				$parent_id = (int) $product->get_parent_id();
			}
		}
		if ( $parent_id <= 0 ) {
			return;
		}

		$this->scheduleForWcProduct( $parent_id, $variation_id );
	}

	/**
	 * Look up the listing for each active account and schedule a push.
	 *
	 * @param int      $wc_product_id   WC product id.
	 * @param int|null $wc_variation_id WC variation id, or null.
	 *
	 * @return void
	 */
	private function scheduleForWcProduct( int $wc_product_id, ?int $wc_variation_id ): void {
		foreach ( $this->accounts->allActive() as $account ) {
			$account_id = $account->id;
			if ( null === $account_id ) {
				continue;
			}
			$listing = $this->listings->findByWcProduct( $account_id, $wc_product_id, $wc_variation_id );
			if ( null === $listing || null === $listing->id ) {
				continue;
			}
			$this->schedule( $listing->id );
		}
	}

	/**
	 * Schedule a single push with transient-based dedup.
	 *
	 * @param int $listing_id Listing id.
	 *
	 * @return void
	 */
	private function schedule( int $listing_id ): void {
		$lock_key = self::LOCK_PREFIX . $listing_id;
		if ( false !== get_transient( $lock_key ) ) {
			$this->logger->debug(
				'Stock push skipped (lock active)',
				array( 'listing_id' => $listing_id )
			);
			return;
		}
		set_transient( $lock_key, 1, self::LOCK_TTL );

		if ( ! function_exists( 'as_schedule_single_action' ) ) {
			return;
		}
		as_schedule_single_action(
			time() + self::SCHEDULE_DELAY,
			self::HOOK_PUSH,
			array( $listing_id ),
			self::GROUP
		);
	}
}
