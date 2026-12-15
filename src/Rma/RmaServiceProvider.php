<?php
/**
 * Wires the RMA module into the DI container and migrator.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Rma;

use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClientFactory;
use AppForge\EmagWooCommerce\Api\Resource\RmaClient;
use AppForge\EmagWooCommerce\Container\Container;
use AppForge\EmagWooCommerce\Db\Migrator;
use AppForge\EmagWooCommerce\Orders\OrderMapRepository;
use AppForge\EmagWooCommerce\Rma\Admin\RmaPage;
use AppForge\EmagWooCommerce\Rma\Jobs\RmaSyncJob;
use AppForge\EmagWooCommerce\Rma\Migrations\CreateRmaMapTable;
use AppForge\EmagWooCommerce\Support\Clock;
use AppForge\EmagWooCommerce\Support\LoggerInterface;

/**
 * Service provider that bootstraps the RMA module. Binds the RMA
 * client, map repository, status mapper, refund linker, importer,
 * sync job, and admin page; registers the migration, AS hook, and
 * admin submenu.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties.
 */
final class RmaServiceProvider {

	/**
	 * Bind RMA services into the container.
	 *
	 * @param Container $container DI container.
	 *
	 * @return void
	 */
	public function register( Container $container ): void {
		$container->singleton(
			RmaClient::class,
			static function ( Container $c ): RmaClient {
				/** @var EmagApiClientFactory $factory */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$factory = $c->get( EmagApiClientFactory::class );
				return new RmaClient( $factory );
			}
		);

		$container->singleton(
			RmaMapRepository::class,
			static function ( Container $c ): RmaMapRepository {
				unset( $c );
				global $wpdb;
				return new RmaMapRepository( $wpdb );
			}
		);

		$container->singleton(
			RmaStatusMapper::class,
			static fn(): RmaStatusMapper => new RmaStatusMapper()
		);

		$container->singleton(
			WcRefundLinker::class,
			static function ( Container $c ): WcRefundLinker {
				/** @var LoggerInterface $logger */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$logger = $c->get( LoggerInterface::class );
				return new WcRefundLinker( $logger );
			}
		);

		$container->singleton(
			RmaImporter::class,
			static function ( Container $c ): RmaImporter {
				/** @var RmaClient $client */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$client = $c->get( RmaClient::class );
				/** @var RmaMapRepository $maps */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$maps = $c->get( RmaMapRepository::class );
				/** @var OrderMapRepository $orders */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$orders = $c->get( OrderMapRepository::class );
				/** @var WcRefundLinker $linker */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$linker = $c->get( WcRefundLinker::class );
				/** @var AccountRepository $accounts */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$accounts = $c->get( AccountRepository::class );
				/** @var LoggerInterface $logger */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$logger = $c->get( LoggerInterface::class );
				/** @var Clock $clock */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$clock = $c->get( Clock::class );
				return new RmaImporter( $client, $maps, $orders, $linker, $accounts, $logger, $clock );
			}
		);

		$container->singleton(
			RmaSyncJob::class,
			static function ( Container $c ): RmaSyncJob {
				/** @var RmaImporter $importer */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$importer = $c->get( RmaImporter::class );
				/** @var LoggerInterface $logger */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$logger = $c->get( LoggerInterface::class );
				return new RmaSyncJob( $importer, $logger );
			}
		);

		$container->singleton(
			RmaPage::class,
			static function ( Container $c ): RmaPage {
				/** @var RmaMapRepository $maps */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$maps = $c->get( RmaMapRepository::class );
				/** @var AccountRepository $accounts */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$accounts = $c->get( AccountRepository::class );
				/** @var RmaImporter $importer */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$importer = $c->get( RmaImporter::class );
				return new RmaPage( $maps, $accounts, $importer );
			}
		);
	}

	/**
	 * Register migrations, AS hook, submenu, and schedules.
	 *
	 * @param Container $container DI container.
	 * @param Migrator  $migrator  Shared migrator.
	 *
	 * @return void
	 */
	public function boot( Container $container, Migrator $migrator ): void {
		$migrator->register( new CreateRmaMapTable() );

		add_action(
			'admin_menu',
			static function () use ( $container ): void {
				/** @var RmaPage $page */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$page = $container->get( RmaPage::class );
				$page->register();
			}
		);

		add_action(
			'admin_post_' . RmaPage::ACTION_FORCE_REFRESH,
			static function () use ( $container ): void {
				/** @var RmaPage $page */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$page = $container->get( RmaPage::class );
				$page->handleForceRefresh();
			}
		);
		add_action(
			'admin_post_' . RmaPage::ACTION_FORCE_REFRESH_ACCOUNT,
			static function () use ( $container ): void {
				/** @var RmaPage $page */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$page = $container->get( RmaPage::class );
				$page->handleForceRefreshAccount();
			}
		);

		add_action(
			RmaSyncJob::HOOK,
			static function ( int $account_id ) use ( $container ): void {
				/** @var RmaSyncJob $job */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$job = $container->get( RmaSyncJob::class );
				$job->run( $account_id );
			}
		);

		add_action( 'action_scheduler_init', fn() => $this->ensureRmaSyncSchedules( $container ) );
	}

	/**
	 * Ensure every active account has a recurring 15-minute RMA sync.
	 *
	 * @param Container $container DI container.
	 *
	 * @return void
	 */
	private function ensureRmaSyncSchedules( Container $container ): void {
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
			if ( false === as_next_scheduled_action( RmaSyncJob::HOOK, $args, RmaSyncJob::GROUP ) ) {
				as_schedule_recurring_action(
					time() + 60,
					900,
					RmaSyncJob::HOOK,
					$args,
					RmaSyncJob::GROUP
				);
			}
		}
	}
}
