<?php
/**
 * Main plugin class.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce;

use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Accounts\Admin\AccountsPage;
use AppForge\EmagWooCommerce\Accounts\KeyProvider;
use AppForge\EmagWooCommerce\Accounts\Migrations\CreateAccountsTable;
use AppForge\EmagWooCommerce\Admin\AssetRegistrar;
use AppForge\EmagWooCommerce\Admin\Menu;
use AppForge\EmagWooCommerce\Admin\ReferenceCachePage;
use AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClientFactory;
use AppForge\EmagWooCommerce\Api\RateLimiter\RateLimitConfig;
use AppForge\EmagWooCommerce\Api\RateLimiter\RateLimiter;
use AppForge\EmagWooCommerce\Api\RateLimiter\TokenBucketRateLimiter;
use AppForge\EmagWooCommerce\Api\RateLimiter\TransientStore;
use AppForge\EmagWooCommerce\Api\RateLimiter\WpTransientStore;
use AppForge\EmagWooCommerce\Api\Resource\AddressesClient;
use AppForge\EmagWooCommerce\Api\Resource\CategoryClient;
use AppForge\EmagWooCommerce\Api\Resource\CourierAccountsClient;
use AppForge\EmagWooCommerce\Api\Resource\HandlingTimeClient;
use AppForge\EmagWooCommerce\Api\Resource\LocalityClient;
use AppForge\EmagWooCommerce\Api\Resource\VatClient;
use AppForge\EmagWooCommerce\Cache\Migrations\CreateReferenceCacheTable;
use AppForge\EmagWooCommerce\Cache\ReferenceCache;
use AppForge\EmagWooCommerce\Campaigns\CampaignsServiceProvider;
use AppForge\EmagWooCommerce\Catalog\CatalogServiceProvider;
use AppForge\EmagWooCommerce\Invoicing\InvoicingServiceProvider;
use AppForge\EmagWooCommerce\Orders\OrdersServiceProvider;
use AppForge\EmagWooCommerce\Rma\RmaServiceProvider;
use AppForge\EmagWooCommerce\Shipping\ShippingServiceProvider;
use AppForge\EmagWooCommerce\Stock\StockServiceProvider;
use AppForge\EmagWooCommerce\Container\Container;
use AppForge\EmagWooCommerce\Db\Migrator;
use AppForge\EmagWooCommerce\Http\HttpClient;
use AppForge\EmagWooCommerce\Http\WpHttpClient;
use AppForge\EmagWooCommerce\Support\Clock;
use AppForge\EmagWooCommerce\Support\Encryption;
use AppForge\EmagWooCommerce\Support\LoggerInterface;
use AppForge\EmagWooCommerce\Support\NullLogger;
use AppForge\EmagWooCommerce\Support\SystemClock;
use AppForge\EmagWooCommerce\Support\WcLogger;
use AppForge\EmagWooCommerce\Sync\ReferenceCacheSync;
use Automattic\WooCommerce\Utilities\FeaturesUtil;

/**
 * Central singleton entry point for the plugin.
 *
 * Holds the DI container and orchestrates boot-time wiring.
 */
final class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Dependency injection container.
	 *
	 * @var Container
	 */
	private Container $container;

	/**
	 * Whether the plugin has been booted.
	 *
	 * @var bool
	 */
	private bool $booted = false;

	/**
	 * Retrieve (or lazily create) the singleton instance.
	 *
	 * @return self
	 */
	public static function instance(): self {
		return self::$instance ??= new self();
	}

	/**
	 * Reset the singleton. Intended for use in tests.
	 *
	 * @return void
	 */
	public static function reset(): void {
		self::$instance = null;
	}

	/**
	 * Construct the plugin and wire core dependencies.
	 */
	private function __construct() {
		$this->container = new Container();
		$this->registerDefaultBindings();
	}

	/**
	 * Get the DI container.
	 *
	 * @return Container
	 */
	public function container(): Container {
		return $this->container;
	}

	/**
	 * Boot the plugin. Safe to call multiple times; subsequent calls are no-ops.
	 *
	 * @return void
	 */
	public function boot(): void {
		if ( $this->booted ) {
			return;
		}
		$this->booted = true;

		add_action( 'before_woocommerce_init', array( $this, 'declareHposCompatibility' ) );
		add_action( 'plugins_loaded', array( $this, 'onPluginsLoaded' ) );

		$container = $this->container;

		add_action(
			'admin_menu',
			static function () use ( $container ): void {
				/** @var Menu $menu */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$menu = $container->get( Menu::class );
				$menu->register();

				/** @var AccountsPage $accounts_page */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$accounts_page = $container->get( AccountsPage::class );
				$accounts_page->register();

				/** @var ReferenceCachePage $ref_page */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$ref_page = $container->get( ReferenceCachePage::class );
				$ref_page->register();
			}
		);

		add_action(
			'admin_post_' . AccountsPage::ACTION_SAVE,
			static function () use ( $container ): void {
				/** @var AccountsPage $page */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$page = $container->get( AccountsPage::class );
				$page->handleSave();
			}
		);
		add_action(
			'admin_post_' . AccountsPage::ACTION_DELETE,
			static function () use ( $container ): void {
				/** @var AccountsPage $page */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$page = $container->get( AccountsPage::class );
				$page->handleDelete();
			}
		);
		add_action(
			'admin_post_' . AccountsPage::ACTION_TEST_CONNECTION,
			static function () use ( $container ): void {
				/** @var AccountsPage $page */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$page = $container->get( AccountsPage::class );
				$page->handleTestConnection();
			}
		);
		add_action(
			'admin_post_' . ReferenceCachePage::ACTION_REFRESH,
			static function () use ( $container ): void {
				/** @var ReferenceCachePage $page */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$page = $container->get( ReferenceCachePage::class );
				$page->handleRefresh();
			}
		);

		/** @var AssetRegistrar $assets */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
		$assets = $container->get( AssetRegistrar::class );
		$assets->register();
	}

	/**
	 * Stop pending marketplace tasks on deactivation.
	 *
	 * @return void
	 */
	public static function unschedule(): void {
		if ( ! function_exists( 'as_unschedule_all_actions' ) ) {
			return;
		}
		foreach ( array( 'emag/sync/orders', 'emag/sync/read_validation', 'emag/orders/callback', 'emag/sync/invoices', 'emag/sync/rma', 'emag/sync/publish_listing', 'emag/push/stock', 'emag/sync/reference_cache' ) as $hook ) {
			as_unschedule_all_actions( $hook );
		}
	}

	/**
	 * Declare WooCommerce High-Performance Order Storage (HPOS) compatibility.
	 *
	 * Guarded against environments where WooCommerce is not loaded.
	 *
	 * @return void
	 */
	public function declareHposCompatibility(): void {
		if ( ! class_exists( FeaturesUtil::class ) ) {
			return;
		}
		FeaturesUtil::declare_compatibility( 'custom_order_tables', EMAG_WC_PLUGIN_FILE, true );
	}

	/**
	 * Callback for the `plugins_loaded` hook.
	 *
	 * @return void
	 */
	public function onPluginsLoaded(): void {
		$migrator = $this->buildMigrator();
		if ( null !== $migrator ) {
			$migrator->register( new CreateAccountsTable() );
			$migrator->register( new CreateReferenceCacheTable() );
			( new CatalogServiceProvider() )->boot( $this->container, $migrator );
			( new OrdersServiceProvider() )->boot( $this->container, $migrator );
			( new StockServiceProvider() )->boot( $this->container, $migrator );
			( new ShippingServiceProvider() )->boot( $this->container, $migrator );
			( new RmaServiceProvider() )->boot( $this->container, $migrator );
			( new InvoicingServiceProvider() )->boot( $this->container, $migrator );
			( new CampaignsServiceProvider() )->boot( $this->container, $migrator );
			$migrator->run();
		}

		$container = $this->container;
		add_action(
			ReferenceCachePage::HOOK_SYNC,
			static function ( int $account_id ) use ( $container ): void {
				/** @var ReferenceCacheSync $sync */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$sync = $container->get( ReferenceCacheSync::class );
				$sync->run( $account_id );
			}
		);

		add_action( 'action_scheduler_init', fn() => $this->ensureReferenceCacheSchedules() );
	}

	/**
	 * Ensure every active account has a recurring reference-cache refresh
	 * scheduled via Action Scheduler.
	 *
	 * Guarded with `function_exists` so the plugin still boots in
	 * environments where Action Scheduler has not been loaded yet.
	 *
	 * @return void
	 */
	private function ensureReferenceCacheSchedules(): void {
		if ( ! function_exists( 'as_next_scheduled_action' ) || ! function_exists( 'as_schedule_recurring_action' ) ) {
			return;
		}

		/** @var AccountRepository $accounts */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
		$accounts = $this->container->get( AccountRepository::class );

		foreach ( $accounts->allActive() as $account ) {
			$account_id = $account->id; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Readonly DTO property.
			if ( null === $account_id ) {
				continue;
			}
			$args = array( $account_id );
			if ( false === as_next_scheduled_action( 'emag/sync/read_validation', $args, 'emag-catalog' ) ) {
				as_schedule_recurring_action( time() + wp_rand( 120, 600 ), HOUR_IN_SECONDS, 'emag/sync/read_validation', $args, 'emag-catalog' );
			}
			if ( false === as_next_scheduled_action( ReferenceCachePage::HOOK_SYNC, $args, ReferenceCachePage::GROUP ) ) {
				as_schedule_recurring_action(
					time() + 60,
					DAY_IN_SECONDS,
					ReferenceCachePage::HOOK_SYNC,
					$args,
					ReferenceCachePage::GROUP
				);
			}
		}
	}

	/**
	 * Whether the plugin has been booted.
	 *
	 * @return bool
	 */
	public function isBooted(): bool {
		return $this->booted;
	}

	/**
	 * Build a {@see Migrator} bound to the global $wpdb.
	 *
	 * @return Migrator|null Null when $wpdb has not been initialised yet.
	 */
	private function buildMigrator(): ?Migrator {
		global $wpdb;

		if ( ! $wpdb instanceof \wpdb ) {
			return null;
		}
		return new Migrator( $wpdb );
	}

	/**
	 * Register the container's default service bindings.
	 *
	 * @return void
	 */
	private function registerDefaultBindings(): void {
		$this->container->singleton(
			HttpClient::class,
			static fn(): HttpClient => new WpHttpClient()
		);

		$this->container->singleton(
			LoggerInterface::class,
			static function (): LoggerInterface {
				if ( function_exists( 'wc_get_logger' ) ) {
					return new WcLogger( wc_get_logger() );
				}
				return new NullLogger();
			}
		);

		$this->container->singleton(
			Clock::class,
			static fn(): Clock => new SystemClock()
		);

		$this->container->singleton(
			Menu::class,
			static fn(): Menu => new Menu()
		);

		$this->container->singleton(
			AssetRegistrar::class,
			static fn(): AssetRegistrar => new AssetRegistrar()
		);

		$this->container->singleton(
			KeyProvider::class,
			static fn(): KeyProvider => new KeyProvider()
		);

		$this->container->singleton(
			Encryption::class,
			static function ( Container $c ): Encryption {
				/** @var KeyProvider $provider */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$provider = $c->get( KeyProvider::class );
				return new Encryption( $provider->getKey() );
			}
		);

		$this->container->singleton(
			AccountRepository::class,
			static function ( Container $c ): AccountRepository {
				global $wpdb;
				/** @var Encryption $encryption */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$encryption = $c->get( Encryption::class );
				return new AccountRepository( $wpdb, $encryption );
			}
		);

		$this->container->singleton(
			AccountsPage::class,
			static function ( Container $c ): AccountsPage {
				/** @var AccountRepository $repo */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$repo = $c->get( AccountRepository::class );
				/** @var EmagApiClientFactory $factory */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$factory = $c->get( EmagApiClientFactory::class );
				/** @var LoggerInterface $logger */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$logger = $c->get( LoggerInterface::class );
				return new AccountsPage( $repo, $factory, $logger );
			}
		);

		$this->container->singleton(
			RateLimitConfig::class,
			static fn(): RateLimitConfig => new RateLimitConfig()
		);

		$this->container->singleton(
			TransientStore::class,
			static fn(): TransientStore => new WpTransientStore()
		);

		$this->container->singleton(
			RateLimiter::class,
			static function ( Container $c ): RateLimiter {
				/** @var TransientStore $store */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$store = $c->get( TransientStore::class );
				/** @var RateLimitConfig $config */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$config = $c->get( RateLimitConfig::class );
				/** @var Clock $clock */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$clock = $c->get( Clock::class );
				return new TokenBucketRateLimiter( $store, $config, $clock );
			}
		);

		$this->container->singleton(
			EmagApiClientFactory::class,
			static function ( Container $c ): EmagApiClientFactory {
				/** @var HttpClient $http */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$http = $c->get( HttpClient::class );
				/** @var LoggerInterface $logger */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$logger = $c->get( LoggerInterface::class );
				/** @var RateLimiter $limiter */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$limiter = $c->get( RateLimiter::class );
				return new EmagApiClientFactory(
					$http,
					$logger,
					$limiter,
					defined( 'EMAG_WC_PLUGIN_VERSION' ) ? EMAG_WC_PLUGIN_VERSION : '0.0.0'
				);
			}
		);

		$this->container->singleton(
			ReferenceCache::class,
			static function ( Container $c ): ReferenceCache {
				global $wpdb;
				/** @var Clock $clock */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$clock = $c->get( Clock::class );
				return new ReferenceCache( $wpdb, $clock );
			}
		);

		$this->container->singleton(
			CategoryClient::class,
			static function ( Container $c ): CategoryClient {
				/** @var EmagApiClientFactory $factory */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$factory = $c->get( EmagApiClientFactory::class );
				/** @var ReferenceCache $cache */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$cache = $c->get( ReferenceCache::class );
				/** @var Clock $clock */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$clock = $c->get( Clock::class );
				return new CategoryClient( $factory, $cache, $clock );
			}
		);

		$this->container->singleton(
			VatClient::class,
			static function ( Container $c ): VatClient {
				/** @var EmagApiClientFactory $factory */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$factory = $c->get( EmagApiClientFactory::class );
				/** @var ReferenceCache $cache */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$cache = $c->get( ReferenceCache::class );
				/** @var Clock $clock */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$clock = $c->get( Clock::class );
				return new VatClient( $factory, $cache, $clock );
			}
		);

		$this->container->singleton(
			HandlingTimeClient::class,
			static function ( Container $c ): HandlingTimeClient {
				/** @var EmagApiClientFactory $factory */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$factory = $c->get( EmagApiClientFactory::class );
				/** @var ReferenceCache $cache */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$cache = $c->get( ReferenceCache::class );
				/** @var Clock $clock */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$clock = $c->get( Clock::class );
				return new HandlingTimeClient( $factory, $cache, $clock );
			}
		);

		$this->container->singleton(
			LocalityClient::class,
			static function ( Container $c ): LocalityClient {
				/** @var EmagApiClientFactory $factory */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$factory = $c->get( EmagApiClientFactory::class );
				/** @var ReferenceCache $cache */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$cache = $c->get( ReferenceCache::class );
				/** @var Clock $clock */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$clock = $c->get( Clock::class );
				return new LocalityClient( $factory, $cache, $clock );
			}
		);

		$this->container->singleton(
			CourierAccountsClient::class,
			static function ( Container $c ): CourierAccountsClient {
				/** @var EmagApiClientFactory $factory */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$factory = $c->get( EmagApiClientFactory::class );
				/** @var ReferenceCache $cache */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$cache = $c->get( ReferenceCache::class );
				/** @var Clock $clock */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$clock = $c->get( Clock::class );
				return new CourierAccountsClient( $factory, $cache, $clock );
			}
		);

		$this->container->singleton(
			AddressesClient::class,
			static function ( Container $c ): AddressesClient {
				/** @var EmagApiClientFactory $factory */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$factory = $c->get( EmagApiClientFactory::class );
				/** @var ReferenceCache $cache */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$cache = $c->get( ReferenceCache::class );
				/** @var Clock $clock */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$clock = $c->get( Clock::class );
				return new AddressesClient( $factory, $cache, $clock );
			}
		);

		$this->container->singleton(
			ReferenceCacheSync::class,
			static function ( Container $c ): ReferenceCacheSync {
				/** @var CategoryClient $categories */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$categories = $c->get( CategoryClient::class );
				/** @var VatClient $vat */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$vat = $c->get( VatClient::class );
				/** @var HandlingTimeClient $handling */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$handling = $c->get( HandlingTimeClient::class );
				/** @var LocalityClient $locality */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$locality = $c->get( LocalityClient::class );
				/** @var CourierAccountsClient $couriers */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$couriers = $c->get( CourierAccountsClient::class );
				/** @var AddressesClient $addresses */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$addresses = $c->get( AddressesClient::class );
				/** @var AccountRepository $accounts */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$accounts = $c->get( AccountRepository::class );
				/** @var LoggerInterface $logger */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$logger = $c->get( LoggerInterface::class );
				return new ReferenceCacheSync(
					$categories,
					$vat,
					$handling,
					$locality,
					$couriers,
					$addresses,
					$accounts,
					$logger
				);
			}
		);

		$this->container->singleton(
			ReferenceCachePage::class,
			static function ( Container $c ): ReferenceCachePage {
				unset( $c );
				global $wpdb;
				return new ReferenceCachePage( $wpdb );
			}
		);

		( new CatalogServiceProvider() )->register( $this->container );
		( new OrdersServiceProvider() )->register( $this->container );
		( new StockServiceProvider() )->register( $this->container );
		( new ShippingServiceProvider() )->register( $this->container );
		( new RmaServiceProvider() )->register( $this->container );
		( new InvoicingServiceProvider() )->register( $this->container );
		( new CampaignsServiceProvider() )->register( $this->container );
	}
}
