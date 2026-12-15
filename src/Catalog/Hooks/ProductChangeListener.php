<?php
/**
 * Hook listener that schedules publish jobs when WC products change.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Catalog\Hooks;

use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Catalog\Listing;
use AppForge\EmagWooCommerce\Catalog\ListingRepository;
use AppForge\EmagWooCommerce\Enums\SyncStatus;
use AppForge\EmagWooCommerce\Support\LoggerInterface;
use WC_Product;

/**
 * Watches `woocommerce_update_product` / `woocommerce_update_product_variation`
 * hooks and schedules a deduplicated `emag/sync/publish_listing` Action
 * Scheduler job per active account.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties.
 */
class ProductChangeListener {

	/**
	 * Action Scheduler hook that triggers publishing.
	 *
	 * @var string
	 */
	public const HOOK_PUBLISH = 'emag/sync/publish_listing';

	/**
	 * Action Scheduler group used for catalog jobs.
	 *
	 * @var string
	 */
	public const GROUP = 'emag-catalog';

	/**
	 * Transient prefix used for dedup locks.
	 *
	 * @var string
	 */
	public const LOCK_PREFIX = 'emag_publish_lock_';

	/**
	 * Dedup lock TTL in seconds.
	 *
	 * @var int
	 */
	private const LOCK_TTL = 10;

	/**
	 * Delay between product change and publish job, in seconds.
	 *
	 * @var int
	 */
	private const SCHEDULE_DELAY = 5;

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
	 * Handle a `woocommerce_update_product` event.
	 *
	 * @param int $product_id Parent product id.
	 *
	 * @return void
	 */
	public function onProductChange( int $product_id ): void {
		if ( $product_id <= 0 ) {
			return;
		}

		$product = wc_get_product( $product_id );
		if ( ! $product instanceof WC_Product ) {
			return;
		}

		// Skip variable products (parent shells) — variations come through the other hook.
		if ( 'variable' === $product->get_type() ) {
			return;
		}

		foreach ( $this->accounts->allActive() as $account ) {
			$account_id = $account->id;
			if ( null === $account_id ) {
				continue;
			}
			$listing_id = $this->findOrCreateListing( $account_id, $product_id, null );
			$this->schedule( $listing_id );
		}
	}

	/**
	 * Handle a `woocommerce_update_product_variation` event.
	 *
	 * @param int $variation_id Variation id.
	 *
	 * @return void
	 */
	public function onVariationChange( int $variation_id ): void {
		if ( $variation_id <= 0 ) {
			return;
		}

		$variation = wc_get_product( $variation_id );
		if ( ! $variation instanceof WC_Product ) {
			return;
		}
		$parent_id = $variation->get_parent_id();
		if ( $parent_id <= 0 ) {
			return;
		}

		foreach ( $this->accounts->allActive() as $account ) {
			$account_id = $account->id;
			if ( null === $account_id ) {
				continue;
			}
			$listing_id = $this->findOrCreateListing( $account_id, $parent_id, $variation_id );
			$this->schedule( $listing_id );
		}
	}

	/**
	 * Find an existing listing or create a new pending row.
	 *
	 * @param int      $account_id      Account id.
	 * @param int      $wc_product_id   WC product id.
	 * @param int|null $wc_variation_id WC variation id.
	 *
	 * @return int Listing id.
	 */
	private function findOrCreateListing( int $account_id, int $wc_product_id, ?int $wc_variation_id ): int {
		$existing = $this->listings->findByWcProduct( $account_id, $wc_product_id, $wc_variation_id );
		if ( null !== $existing && null !== $existing->id ) {
			$this->listings->update( $existing->withSyncStatus( SyncStatus::Pending ) );
			return $existing->id;
		}
		$new = new Listing(
			null,
			$account_id,
			$wc_product_id,
			$wc_variation_id,
			null,
			null,
			null,
			SyncStatus::Pending,
			null,
			null,
			null,
			null,
			null,
			null,
		);
		return $this->listings->create( $new );
	}

	/**
	 * Schedule a publish job with transient-based dedup.
	 *
	 * @param int $listing_id Listing id.
	 *
	 * @return void
	 */
	private function schedule( int $listing_id ): void {
		$lock_key = self::LOCK_PREFIX . $listing_id;
		if ( false !== get_transient( $lock_key ) ) {
			$this->logger->debug(
				'Publish job skipped (lock active)',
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
			self::HOOK_PUBLISH,
			array( $listing_id ),
			self::GROUP
		);
	}
}
