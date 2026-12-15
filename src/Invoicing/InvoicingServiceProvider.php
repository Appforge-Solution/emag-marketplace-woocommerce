<?php
/**
 * Wires the Invoicing module into the DI container and migrator.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Invoicing;

use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClientFactory;
use AppForge\EmagWooCommerce\Api\Resource\CustomerInvoiceClient;
use AppForge\EmagWooCommerce\Api\Resource\InvoiceCategoriesClient;
use AppForge\EmagWooCommerce\Api\Resource\InvoiceClient;
use AppForge\EmagWooCommerce\Container\Container;
use AppForge\EmagWooCommerce\Db\Migrator;
use AppForge\EmagWooCommerce\Invoicing\Admin\OrderMetaBoxSection;
use AppForge\EmagWooCommerce\Invoicing\Jobs\InvoiceSyncJob;
use AppForge\EmagWooCommerce\Invoicing\Migrations\CreateInvoiceMapTable;
use AppForge\EmagWooCommerce\Orders\OrderMapRepository;
use AppForge\EmagWooCommerce\Support\Clock;
use AppForge\EmagWooCommerce\Support\LoggerInterface;

/**
 * Service provider that bootstraps the Invoicing module.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties.
 */
final class InvoicingServiceProvider {

	/**
	 * Bind invoicing services into the container.
	 *
	 * @param Container $container DI container.
	 *
	 * @return void
	 */
	public function register( Container $container ): void {
		$container->singleton(
			InvoiceClient::class,
			static function ( Container $c ): InvoiceClient {
				/** @var EmagApiClientFactory $factory */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$factory = $c->get( EmagApiClientFactory::class );
				return new InvoiceClient( $factory );
			}
		);
		$container->singleton(
			CustomerInvoiceClient::class,
			static function ( Container $c ): CustomerInvoiceClient {
				/** @var EmagApiClientFactory $factory */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$factory = $c->get( EmagApiClientFactory::class );
				return new CustomerInvoiceClient( $factory );
			}
		);
		$container->singleton(
			InvoiceCategoriesClient::class,
			static function ( Container $c ): InvoiceCategoriesClient {
				/** @var EmagApiClientFactory $factory */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$factory = $c->get( EmagApiClientFactory::class );
				return new InvoiceCategoriesClient( $factory );
			}
		);

		$container->singleton(
			InvoiceMapRepository::class,
			static function ( Container $c ): InvoiceMapRepository {
				unset( $c );
				global $wpdb;
				return new InvoiceMapRepository( $wpdb );
			}
		);

		$container->singleton(
			InvoiceImporter::class,
			static function ( Container $c ): InvoiceImporter {
				/** @var InvoiceClient $client */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$client = $c->get( InvoiceClient::class );
				/** @var InvoiceMapRepository $maps */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$maps = $c->get( InvoiceMapRepository::class );
				/** @var OrderMapRepository $orders */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$orders = $c->get( OrderMapRepository::class );
				/** @var AccountRepository $accounts */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$accounts = $c->get( AccountRepository::class );
				/** @var LoggerInterface $logger */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$logger = $c->get( LoggerInterface::class );
				/** @var Clock $clock */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$clock = $c->get( Clock::class );
				return new InvoiceImporter( $client, $maps, $orders, $accounts, $logger, $clock );
			}
		);

		$container->singleton(
			CustomerInvoiceImporter::class,
			static function ( Container $c ): CustomerInvoiceImporter {
				/** @var CustomerInvoiceClient $client */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$client = $c->get( CustomerInvoiceClient::class );
				/** @var InvoiceMapRepository $maps */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$maps = $c->get( InvoiceMapRepository::class );
				/** @var OrderMapRepository $orders */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$orders = $c->get( OrderMapRepository::class );
				/** @var AccountRepository $accounts */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$accounts = $c->get( AccountRepository::class );
				/** @var LoggerInterface $logger */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$logger = $c->get( LoggerInterface::class );
				/** @var Clock $clock */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$clock = $c->get( Clock::class );
				return new CustomerInvoiceImporter( $client, $maps, $orders, $accounts, $logger, $clock );
			}
		);

		$container->singleton(
			InvoiceSyncJob::class,
			static function ( Container $c ): InvoiceSyncJob {
				/** @var InvoiceImporter $invoices */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$invoices = $c->get( InvoiceImporter::class );
				/** @var CustomerInvoiceImporter $customers */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$customers = $c->get( CustomerInvoiceImporter::class );
				/** @var LoggerInterface $logger */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$logger = $c->get( LoggerInterface::class );
				return new InvoiceSyncJob( $invoices, $customers, $logger );
			}
		);

		$container->singleton(
			OrderMetaBoxSection::class,
			static function ( Container $c ): OrderMetaBoxSection {
				/** @var InvoiceMapRepository $maps */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$maps = $c->get( InvoiceMapRepository::class );
				return new OrderMetaBoxSection( $maps );
			}
		);
	}

	/**
	 * Register migrations, meta-box hook, AS hook, and schedules.
	 *
	 * @param Container $container DI container.
	 * @param Migrator  $migrator  Shared migrator.
	 *
	 * @return void
	 */
	public function boot( Container $container, Migrator $migrator ): void {
		$migrator->register( new CreateInvoiceMapTable() );

		add_action(
			'emag/orders/render_metabox_section', // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores -- Namespaced plugin hook.
			static function ( mixed $order ) use ( $container ): void {
				/** @var OrderMetaBoxSection $section */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$section = $container->get( OrderMetaBoxSection::class );
				$section->render( $order );
			}
		);

		add_action(
			InvoiceSyncJob::HOOK,
			static function ( int $account_id ) use ( $container ): void {
				/** @var InvoiceSyncJob $job */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$job = $container->get( InvoiceSyncJob::class );
				$job->run( $account_id );
			}
		);

		add_action( 'action_scheduler_init', fn() => $this->ensureInvoiceSchedules( $container ) );
	}

	/**
	 * Ensure every active account has a recurring hourly invoice sync.
	 *
	 * @param Container $container DI container.
	 *
	 * @return void
	 */
	private function ensureInvoiceSchedules( Container $container ): void {
		if ( ! function_exists( 'as_next_scheduled_action' ) || ! function_exists( 'as_schedule_recurring_action' ) ) {
			return;
		}

		/** @var AccountRepository $accounts */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
		$accounts = $container->get( AccountRepository::class );
		foreach ( $accounts->allActive() as $account ) {
			$account_id = $account->id;
			if ( null === $account_id ) {
				continue;
			}
			$args = array( $account_id );
			if ( false === as_next_scheduled_action( InvoiceSyncJob::HOOK, $args, InvoiceSyncJob::GROUP ) ) {
				as_schedule_recurring_action(
					time() + 60,
					3600,
					InvoiceSyncJob::HOOK,
					$args,
					InvoiceSyncJob::GROUP
				);
			}
		}
	}
}
