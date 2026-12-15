<?php
/**
 * Wires the Stock module into the DI container and WC hooks.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Stock;

use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClientFactory;
use AppForge\EmagWooCommerce\Api\Resource\OfferStockClient;
use AppForge\EmagWooCommerce\Catalog\ListingRepository;
use AppForge\EmagWooCommerce\Container\Container;
use AppForge\EmagWooCommerce\Db\Migrator;
use AppForge\EmagWooCommerce\Support\Clock;
use AppForge\EmagWooCommerce\Support\LoggerInterface;

/**
 * Service provider that bootstraps the stock module. `register()` binds
 * stock services; `boot()` wires the WC stock change hooks and the
 * Action Scheduler push handler. The Stock module owns no new database
 * tables — it lives on top of the Catalog/Accounts primitives.
 */
final class StockServiceProvider {

	/**
	 * Bind stock services into the container.
	 *
	 * @param Container $container DI container.
	 *
	 * @return void
	 */
	public function register( Container $container ): void {
		$container->singleton(
			OfferStockClient::class,
			static function ( Container $c ): OfferStockClient {
				/** @var EmagApiClientFactory $factory */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$factory = $c->get( EmagApiClientFactory::class );
				return new OfferStockClient( $factory );
			}
		);

		$container->singleton(
			StockSyncListener::class,
			static function ( Container $c ): StockSyncListener {
				/** @var ListingRepository $listings */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$listings = $c->get( ListingRepository::class );
				/** @var AccountRepository $accounts */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$accounts = $c->get( AccountRepository::class );
				/** @var LoggerInterface $logger */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$logger = $c->get( LoggerInterface::class );
				return new StockSyncListener( $listings, $accounts, $logger );
			}
		);

		$container->singleton(
			StockPusher::class,
			static function ( Container $c ): StockPusher {
				/** @var ListingRepository $listings */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$listings = $c->get( ListingRepository::class );
				/** @var AccountRepository $accounts */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$accounts = $c->get( AccountRepository::class );
				/** @var OfferStockClient $client */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$client = $c->get( OfferStockClient::class );
				/** @var LoggerInterface $logger */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$logger = $c->get( LoggerInterface::class );
				/** @var Clock $clock */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$clock = $c->get( Clock::class );
				return new StockPusher( $listings, $accounts, $client, $logger, $clock );
			}
		);
	}

	/**
	 * Register migrations (none) and wire WC / Action Scheduler hooks.
	 *
	 * @param Container $container DI container.
	 * @param Migrator  $migrator  Migrator (unused; Stock module has no tables).
	 *
	 * @return void
	 */
	public function boot( Container $container, Migrator $migrator ): void {
		unset( $migrator );

		$listener_cb  = static function ( int $product_id ) use ( $container ): void {
			/** @var StockSyncListener $listener */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
			$listener = $container->get( StockSyncListener::class );
			$listener->onProductStockChange( $product_id );
		};
		$variation_cb = static function ( int $variation_id ) use ( $container ): void {
			/** @var StockSyncListener $listener */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
			$listener = $container->get( StockSyncListener::class );
			$listener->onVariationStockChange( $variation_id );
		};

		add_action( 'woocommerce_product_set_stock', $listener_cb );
		add_action( 'woocommerce_variation_set_stock', $variation_cb );

		add_action(
			StockSyncListener::HOOK_PUSH,
			static function ( int $listing_id ) use ( $container ): void {
				/** @var StockPusher $pusher */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$pusher = $container->get( StockPusher::class );
				$pusher->run( $listing_id );
			}
		);
	}
}
