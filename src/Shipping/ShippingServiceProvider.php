<?php
/**
 * Wires the Shipping module into the DI container and migrator.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Shipping;

use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClientFactory;
use AppForge\EmagWooCommerce\Api\Resource\AddressesClient;
use AppForge\EmagWooCommerce\Api\Resource\AwbClient;
use AppForge\EmagWooCommerce\Api\Resource\AwbPackageClient;
use AppForge\EmagWooCommerce\Api\Resource\CourierAccountsClient;
use AppForge\EmagWooCommerce\Api\Resource\LocalityClient;
use AppForge\EmagWooCommerce\Api\Resource\OrderVolumetryClient;
use AppForge\EmagWooCommerce\Container\Container;
use AppForge\EmagWooCommerce\Db\Migrator;
use AppForge\EmagWooCommerce\Orders\OrderMapRepository;
use AppForge\EmagWooCommerce\Shipping\Admin\OrderMetaBoxSection;
use AppForge\EmagWooCommerce\Shipping\Migrations\CreateAwbMapTable;
use AppForge\EmagWooCommerce\Support\Clock;
use AppForge\EmagWooCommerce\Support\LoggerInterface;

/**
 * Service provider that bootstraps the shipping module. `register()`
 * binds every shipping service into the container; `boot()` registers
 * the AWB-map migration with the shared migrator.
 */
final class ShippingServiceProvider {

	/**
	 * Bind shipping services into the container.
	 *
	 * @param Container $container DI container.
	 *
	 * @return void
	 */
	public function register( Container $container ): void {
		$container->singleton(
			AwbClient::class,
			static function ( Container $c ): AwbClient {
				/** @var EmagApiClientFactory $factory */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$factory = $c->get( EmagApiClientFactory::class );
				return new AwbClient( $factory );
			}
		);
		$container->singleton(
			AwbPackageClient::class,
			static function ( Container $c ): AwbPackageClient {
				/** @var EmagApiClientFactory $factory */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$factory = $c->get( EmagApiClientFactory::class );
				return new AwbPackageClient( $factory );
			}
		);
		$container->singleton(
			OrderVolumetryClient::class,
			static function ( Container $c ): OrderVolumetryClient {
				/** @var EmagApiClientFactory $factory */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$factory = $c->get( EmagApiClientFactory::class );
				return new OrderVolumetryClient( $factory );
			}
		);

		$container->singleton(
			AwbMapRepository::class,
			static function ( Container $c ): AwbMapRepository {
				unset( $c );
				global $wpdb;
				return new AwbMapRepository( $wpdb );
			}
		);

		$container->singleton(
			PackageService::class,
			static fn(): PackageService => new PackageService()
		);

		$container->singleton(
			AddressResolver::class,
			static function ( Container $c ): AddressResolver {
				/** @var AddressesClient $addresses */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$addresses = $c->get( AddressesClient::class );
				return new AddressResolver( $addresses );
			}
		);
		$container->singleton(
			LocalityResolver::class,
			static function ( Container $c ): LocalityResolver {
				/** @var LocalityClient $loc */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$loc = $c->get( LocalityClient::class );
				return new LocalityResolver( $loc );
			}
		);

		$container->singleton(
			AwbService::class,
			static function ( Container $c ): AwbService {
				/** @var AwbClient $awb */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$awb = $c->get( AwbClient::class );
				/** @var PackageService $packages */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$packages = $c->get( PackageService::class );
				/** @var AddressResolver $addresses */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$addresses = $c->get( AddressResolver::class );
				/** @var LocalityResolver $localities */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$localities = $c->get( LocalityResolver::class );
				/** @var CourierAccountsClient $couriers */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$couriers = $c->get( CourierAccountsClient::class );
				/** @var AwbMapRepository $maps */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$maps = $c->get( AwbMapRepository::class );
				/** @var OrderMapRepository $orders */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$orders = $c->get( OrderMapRepository::class );
				/** @var AccountRepository $accounts */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$accounts = $c->get( AccountRepository::class );
				/** @var LoggerInterface $logger */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$logger = $c->get( LoggerInterface::class );
				/** @var Clock $clock */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$clock = $c->get( Clock::class );
				return new AwbService(
					$awb,
					$packages,
					$addresses,
					$localities,
					$couriers,
					$maps,
					$orders,
					$accounts,
					$logger,
					$clock
				);
			}
		);

		$container->singleton(
			PdfDownloader::class,
			static function ( Container $c ): PdfDownloader {
				/** @var AwbClient $awb */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$awb = $c->get( AwbClient::class );
				return new PdfDownloader( $awb );
			}
		);

		$container->singleton(
			OrderMetaBoxSection::class,
			static function ( Container $c ): OrderMetaBoxSection {
				/** @var AwbMapRepository $maps */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$maps = $c->get( AwbMapRepository::class );
				/** @var CourierAccountsClient $couriers */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$couriers = $c->get( CourierAccountsClient::class );
				/** @var AccountRepository $accounts */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$accounts = $c->get( AccountRepository::class );
				/** @var AwbService $awb */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$awb = $c->get( AwbService::class );
				/** @var PdfDownloader $pdf */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$pdf = $c->get( PdfDownloader::class );
				/** @var LoggerInterface $logger */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$logger = $c->get( LoggerInterface::class );
				return new OrderMetaBoxSection( $maps, $couriers, $accounts, $awb, $pdf, $logger );
			}
		);
	}

	/**
	 * Register migrations (and WC order hooks later).
	 *
	 * @param Container $container DI container.
	 * @param Migrator  $migrator  Shared migrator.
	 *
	 * @return void
	 */
	public function boot( Container $container, Migrator $migrator ): void {
		$migrator->register( new CreateAwbMapTable() );

		add_action(
			'emag/orders/render_metabox_section', // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores -- Namespaced plugin hook.
			static function ( mixed $order ) use ( $container ): void {
				/** @var OrderMetaBoxSection $section */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$section = $container->get( OrderMetaBoxSection::class );
				$section->render( $order );
			}
		);

		add_action(
			'admin_post_' . OrderMetaBoxSection::ACTION_GENERATE,
			static function () use ( $container ): void {
				/** @var OrderMetaBoxSection $section */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$section = $container->get( OrderMetaBoxSection::class );
				$section->handleGenerate();
			}
		);
		add_action(
			'admin_post_' . OrderMetaBoxSection::ACTION_DOWNLOAD_PDF,
			static function () use ( $container ): void {
				/** @var OrderMetaBoxSection $section */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$section = $container->get( OrderMetaBoxSection::class );
				$section->handleDownload();
			}
		);
	}
}
