<?php
/**
 * Wires every catalog-namespace service into the DI container.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Catalog;

use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClientFactory;
use AppForge\EmagWooCommerce\Api\Resource\CategoryClient;
use AppForge\EmagWooCommerce\Api\Resource\DocumentationClient;
use AppForge\EmagWooCommerce\Api\Resource\MeasurementsClient;
use AppForge\EmagWooCommerce\Api\Resource\OfferClient;
use AppForge\EmagWooCommerce\Api\Resource\ProductOfferClient;
use AppForge\EmagWooCommerce\Catalog\Admin\CategoryMappingPage;
use AppForge\EmagWooCommerce\Catalog\Admin\ListingsPage;
use AppForge\EmagWooCommerce\Catalog\Admin\ProductTab;
use AppForge\EmagWooCommerce\Catalog\Hooks\ProductChangeListener;
use AppForge\EmagWooCommerce\Catalog\Jobs\PublishListingJob;
use AppForge\EmagWooCommerce\Catalog\Jobs\ReadValidationJob;
use AppForge\EmagWooCommerce\Container\Container;
use AppForge\EmagWooCommerce\Db\Migrator;
use AppForge\EmagWooCommerce\Support\Clock;
use AppForge\EmagWooCommerce\Support\LoggerInterface;

/**
 * Service provider that bootstraps the catalog module.
 *
 * `register()` binds every catalog service as a container singleton.
 * `boot()` plugs migrations into the migrator and registers the
 * WooCommerce / Action Scheduler / admin-post hooks.
 */
final class CatalogServiceProvider {

	/**
	 * Bind catalog services into the container.
	 *
	 * @param Container $container DI container.
	 *
	 * @return void
	 */
	public function register( Container $container ): void {
		$container->singleton(
			ProductOfferClient::class,
			static function ( Container $c ): ProductOfferClient {
				/** @var EmagApiClientFactory $factory */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$factory = $c->get( EmagApiClientFactory::class );
				return new ProductOfferClient( $factory );
			}
		);

		$container->singleton(
			OfferClient::class,
			static function ( Container $c ): OfferClient {
				/** @var EmagApiClientFactory $factory */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$factory = $c->get( EmagApiClientFactory::class );
				return new OfferClient( $factory );
			}
		);

		$container->singleton(
			MeasurementsClient::class,
			static function ( Container $c ): MeasurementsClient {
				/** @var EmagApiClientFactory $factory */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$factory = $c->get( EmagApiClientFactory::class );
				return new MeasurementsClient( $factory );
			}
		);

		$container->singleton(
			DocumentationClient::class,
			static function ( Container $c ): DocumentationClient {
				/** @var EmagApiClientFactory $factory */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$factory = $c->get( EmagApiClientFactory::class );
				return new DocumentationClient( $factory );
			}
		);

		$container->singleton(
			ListingRepository::class,
			static function ( Container $c ): ListingRepository {
				unset( $c );
				global $wpdb;
				return new ListingRepository( $wpdb );
			}
		);

		$container->singleton(
			CategoryMappingRepository::class,
			static function ( Container $c ): CategoryMappingRepository {
				unset( $c );
				global $wpdb;
				return new CategoryMappingRepository( $wpdb );
			}
		);

		$container->singleton(
			CharacteristicResolver::class,
			static fn(): CharacteristicResolver => new CharacteristicResolver()
		);

		$container->singleton(
			CategoryMapper::class,
			static function ( Container $c ): CategoryMapper {
				/** @var CategoryMappingRepository $repo */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$repo = $c->get( CategoryMappingRepository::class );
				/** @var CategoryClient $cats */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$cats = $c->get( CategoryClient::class );
				/** @var CharacteristicResolver $resolver */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$resolver = $c->get( CharacteristicResolver::class );
				return new CategoryMapper( $repo, $cats, $resolver );
			}
		);

		$container->singleton(
			PayloadBuilder::class,
			static fn(): PayloadBuilder => new PayloadBuilder()
		);

		$container->singleton(
			Publisher::class,
			static function ( Container $c ): Publisher {
				/** @var ListingRepository $listings */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$listings = $c->get( ListingRepository::class );
				/** @var CategoryMapper $mapper */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$mapper = $c->get( CategoryMapper::class );
				/** @var PayloadBuilder $builder */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$builder = $c->get( PayloadBuilder::class );
				/** @var ProductOfferClient $product */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$product = $c->get( ProductOfferClient::class );
				/** @var OfferClient $offer */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$offer = $c->get( OfferClient::class );
				/** @var AccountRepository $accounts */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$accounts = $c->get( AccountRepository::class );
				/** @var LoggerInterface $logger */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$logger = $c->get( LoggerInterface::class );
				/** @var Clock $clock */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$clock = $c->get( Clock::class );
				return new Publisher( $listings, $mapper, $builder, $product, $offer, $accounts, $logger, $clock );
			}
		);

		$container->singleton(
			EanMatcher::class,
			static function ( Container $c ): EanMatcher {
				/** @var DocumentationClient $docs */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$docs = $c->get( DocumentationClient::class );
				return new EanMatcher( $docs );
			}
		);

		$container->singleton(
			ValidationStatusReader::class,
			static function ( Container $c ): ValidationStatusReader {
				/** @var ProductOfferClient $product */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$product = $c->get( ProductOfferClient::class );
				/** @var ListingRepository $listings */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$listings = $c->get( ListingRepository::class );
				/** @var LoggerInterface $logger */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$logger = $c->get( LoggerInterface::class );
				return new ValidationStatusReader( $product, $listings, $logger );
			}
		);

		$container->singleton(
			ProductChangeListener::class,
			static function ( Container $c ): ProductChangeListener {
				/** @var ListingRepository $listings */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$listings = $c->get( ListingRepository::class );
				/** @var AccountRepository $accounts */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$accounts = $c->get( AccountRepository::class );
				/** @var LoggerInterface $logger */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$logger = $c->get( LoggerInterface::class );
				return new ProductChangeListener( $listings, $accounts, $logger );
			}
		);

		$container->singleton(
			PublishListingJob::class,
			static function ( Container $c ): PublishListingJob {
				/** @var Publisher $publisher */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$publisher = $c->get( Publisher::class );
				/** @var LoggerInterface $logger */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$logger = $c->get( LoggerInterface::class );
				return new PublishListingJob( $publisher, $logger );
			}
		);

		$container->singleton(
			ReadValidationJob::class,
			static function ( Container $c ): ReadValidationJob {
				/** @var ValidationStatusReader $reader */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$reader = $c->get( ValidationStatusReader::class );
				/** @var AccountRepository $accounts */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$accounts = $c->get( AccountRepository::class );
				/** @var LoggerInterface $logger */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$logger = $c->get( LoggerInterface::class );
				return new ReadValidationJob( $reader, $accounts, $logger );
			}
		);

		$container->singleton(
			ListingsPage::class,
			static function ( Container $c ): ListingsPage {
				/** @var ListingRepository $listings */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$listings = $c->get( ListingRepository::class );
				/** @var AccountRepository $accounts */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$accounts = $c->get( AccountRepository::class );
				return new ListingsPage( $listings, $accounts );
			}
		);

		$container->singleton(
			CategoryMappingPage::class,
			static function ( Container $c ): CategoryMappingPage {
				/** @var CategoryMappingRepository $repo */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$repo = $c->get( CategoryMappingRepository::class );
				/** @var AccountRepository $accounts */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$accounts = $c->get( AccountRepository::class );
				return new CategoryMappingPage( $repo, $accounts );
			}
		);

		$container->singleton(
			ProductTab::class,
			static function ( Container $c ): ProductTab {
				/** @var ListingRepository $listings */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$listings = $c->get( ListingRepository::class );
				/** @var AccountRepository $accounts */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$accounts = $c->get( AccountRepository::class );
				return new ProductTab( $listings, $accounts );
			}
		);
	}

	/**
	 * Register migrations and hooks.
	 *
	 * @param Container $container DI container.
	 * @param Migrator  $migrator  Migrator to register catalog migrations with.
	 *
	 * @return void
	 */
	public function boot( Container $container, Migrator $migrator ): void {
		$migrator->register( new Migrations\CreateListingsTable() );
		$migrator->register( new Migrations\CreateCategoryMapTable() );

		/** @var ProductChangeListener $listener */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
		$listener = $container->get( ProductChangeListener::class );
		add_action( 'woocommerce_admin_process_product_object', array( ProductTab::class, 'save' ) );
		add_action( 'woocommerce_update_product', array( $listener, 'onProductChange' ) );
		add_action( 'woocommerce_update_product_variation', array( $listener, 'onVariationChange' ) );

		add_action(
			ProductChangeListener::HOOK_PUBLISH,
			static function ( int $listing_id ) use ( $container ): void {
				/** @var PublishListingJob $job */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$job = $container->get( PublishListingJob::class );
				$job->run( $listing_id );
			}
		);
		add_action(
			'emag/sync/read_validation',
			static function ( int $account_id ) use ( $container ): void {
				/** @var ReadValidationJob $job */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$job = $container->get( ReadValidationJob::class );
				$job->run( $account_id );
			}
		);

		add_action(
			'admin_menu',
			static function () use ( $container ): void {
				/** @var ListingsPage $page */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$page = $container->get( ListingsPage::class );
				$page->register();
				/** @var CategoryMappingPage $cat_page */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$cat_page = $container->get( CategoryMappingPage::class );
				$cat_page->register();
			}
		);

		add_filter(
			'woocommerce_product_data_tabs',
			static function ( mixed $tabs ) use ( $container ): array {
				/** @var ProductTab $tab */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$tab = $container->get( ProductTab::class );
				return $tab->addTab( is_array( $tabs ) ? $tabs : array() );
			}
		);
		add_action(
			'woocommerce_product_data_panels',
			static function () use ( $container ): void {
				/** @var ProductTab $tab */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$tab = $container->get( ProductTab::class );
				$tab->renderPanel();
			}
		);

		add_action(
			'admin_post_' . ListingsPage::ACTION_FORCE_RESYNC,
			static function () use ( $container ): void {
				/** @var ListingsPage $page */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$page = $container->get( ListingsPage::class );
				$page->handleForceResync();
			}
		);
		add_action(
			'admin_post_' . ListingsPage::ACTION_FORCE_RESYNC_BULK,
			static function () use ( $container ): void {
				/** @var ListingsPage $page */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$page = $container->get( ListingsPage::class );
				$page->handleBulkForceResync();
			}
		);
		add_action(
			'admin_post_' . ListingsPage::ACTION_CLEAR_ERROR,
			static function () use ( $container ): void {
				/** @var ListingsPage $page */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$page = $container->get( ListingsPage::class );
				$page->handleClearError();
			}
		);
		add_action(
			'admin_post_' . CategoryMappingPage::ACTION_SAVE,
			static function () use ( $container ): void {
				/** @var CategoryMappingPage $page */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$page = $container->get( CategoryMappingPage::class );
				$page->handleSave();
			}
		);
		add_action(
			'admin_post_' . CategoryMappingPage::ACTION_DELETE,
			static function () use ( $container ): void {
				/** @var CategoryMappingPage $page */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$page = $container->get( CategoryMappingPage::class );
				$page->handleDelete();
			}
		);
	}
}
