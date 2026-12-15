<?php
/**
 * Wires every Orders-namespace service into the DI container.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Orders;

use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClientFactory;
use AppForge\EmagWooCommerce\Api\Resource\OrderClient;
use AppForge\EmagWooCommerce\Container\Container;
use AppForge\EmagWooCommerce\Db\Migrator;
use AppForge\EmagWooCommerce\Orders\Admin\MetaBox;
use AppForge\EmagWooCommerce\Orders\Callback\CallbackController;
use AppForge\EmagWooCommerce\Orders\Callback\CallbackHandler;
use AppForge\EmagWooCommerce\Orders\Jobs\OrderSyncJob;
use AppForge\EmagWooCommerce\Support\Clock;
use AppForge\EmagWooCommerce\Support\LoggerInterface;
use WC_Order;

/**
 * Service provider that bootstraps the orders module.
 *
 * `register()` binds every orders service into the container.
 * `boot()` plugs migrations into the migrator and registers the WC /
 * Action Scheduler / admin-post / REST hooks.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties.
 */
final class OrdersServiceProvider {

	/**
	 * Bind orders services into the container.
	 *
	 * @param Container $container DI container.
	 *
	 * @return void
	 */
	public function register( Container $container ): void {
		$container->singleton(
			OrderClient::class,
			static function ( Container $c ): OrderClient {
				/** @var EmagApiClientFactory $factory */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$factory = $c->get( EmagApiClientFactory::class );
				return new OrderClient( $factory );
			}
		);

		$container->singleton(
			OrderMapRepository::class,
			static function ( Container $c ): OrderMapRepository {
				unset( $c );
				global $wpdb;
				return new OrderMapRepository( $wpdb );
			}
		);

		$container->singleton(
			StatusMapper::class,
			static fn(): StatusMapper => new StatusMapper()
		);

		$container->singleton(
			StatusRegistrar::class,
			static fn(): StatusRegistrar => new StatusRegistrar()
		);

		$container->singleton(
			StockGuard::class,
			static fn(): StockGuard => new StockGuard()
		);

		$container->singleton(
			OrderFactory::class,
			static function ( Container $c ): OrderFactory {
				/** @var StatusMapper $mapper */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$mapper = $c->get( StatusMapper::class );
				/** @var LoggerInterface $logger */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$logger = $c->get( LoggerInterface::class );
				/** @var Clock $clock */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$clock = $c->get( Clock::class );
				return new OrderFactory( $mapper, $logger, $clock );
			}
		);

		$container->singleton(
			OrderAcknowledger::class,
			static function ( Container $c ): OrderAcknowledger {
				/** @var OrderClient $client */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$client = $c->get( OrderClient::class );
				/** @var LoggerInterface $logger */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$logger = $c->get( LoggerInterface::class );
				return new OrderAcknowledger( $client, $logger );
			}
		);

		$container->singleton(
			OrderImporter::class,
			static function ( Container $c ): OrderImporter {
				/** @var OrderClient $client */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$client = $c->get( OrderClient::class );
				/** @var OrderFactory $factory */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$factory = $c->get( OrderFactory::class );
				/** @var OrderMapRepository $repo */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$repo = $c->get( OrderMapRepository::class );
				/** @var OrderAcknowledger $ack */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$ack = $c->get( OrderAcknowledger::class );
				/** @var AccountRepository $accounts */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$accounts = $c->get( AccountRepository::class );
				/** @var LoggerInterface $logger */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$logger = $c->get( LoggerInterface::class );
				/** @var Clock $clock */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$clock = $c->get( Clock::class );
				return new OrderImporter( $client, $factory, $repo, $ack, $accounts, $logger, $clock );
			}
		);

		$container->singleton(
			OrderSyncJob::class,
			static function ( Container $c ): OrderSyncJob {
				/** @var OrderImporter $importer */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$importer = $c->get( OrderImporter::class );
				/** @var LoggerInterface $logger */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$logger = $c->get( LoggerInterface::class );
				return new OrderSyncJob( $importer, $logger );
			}
		);

		$container->singleton(
			MetaBox::class,
			static function ( Container $c ): MetaBox {
				/** @var AccountRepository $accounts */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$accounts = $c->get( AccountRepository::class );
				/** @var OrderMapRepository $maps */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$maps = $c->get( OrderMapRepository::class );
				/** @var OrderAcknowledger $ack */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$ack = $c->get( OrderAcknowledger::class );
				return new MetaBox( $accounts, $maps, $ack );
			}
		);

		$container->singleton(
			CallbackController::class,
			static function ( Container $c ): CallbackController {
				/** @var LoggerInterface $logger */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$logger = $c->get( LoggerInterface::class );
				return new CallbackController( $logger );
			}
		);

		$container->singleton(
			CallbackHandler::class,
			static function ( Container $c ): CallbackHandler {
				/** @var LoggerInterface $logger */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$logger = $c->get( LoggerInterface::class );
				return new CallbackHandler( $logger );
			}
		);
	}

	/**
	 * Register migrations and hooks.
	 *
	 * @param Container $container DI container.
	 * @param Migrator  $migrator  Migrator to register order migrations with.
	 *
	 * @return void
	 */
	public function boot( Container $container, Migrator $migrator ): void {
		$migrator->register( new Migrations\CreateOrderMapTable() );

		/** @var StatusRegistrar $registrar */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
		$registrar = $container->get( StatusRegistrar::class );
		$registrar->register();

		add_filter(
			'woocommerce_can_reduce_order_stock',
			static function ( mixed $reduce, mixed $order ) use ( $container ): bool {
				/** @var StockGuard $guard */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$guard = $container->get( StockGuard::class );
				if ( ! $order instanceof WC_Order ) {
					return (bool) $reduce;
				}
				return $guard->shouldReduceStock( (bool) $reduce, $order );
			},
			10,
			2
		);

		$register_meta_box = static function () use ( $container ): void {
			/** @var MetaBox $box */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
			$box = $container->get( MetaBox::class );
			$box->register();
		};
		add_action( 'add_meta_boxes', $register_meta_box );
		add_action( 'add_meta_boxes_woocommerce_page_wc-orders', $register_meta_box );

		add_action(
			'admin_post_' . MetaBox::ACTION_ACK,
			static function () use ( $container ): void {
				/** @var MetaBox $box */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$box = $container->get( MetaBox::class );
				$box->handleAcknowledge();
			}
		);

		add_action(
			'rest_api_init',
			static function () use ( $container ): void {
				/** @var CallbackController $controller */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$controller = $container->get( CallbackController::class );
				$controller->registerRoutes();
			}
		);

		add_action(
			CallbackController::HOOK,
			static function ( string $event, array $payload ) use ( $container ): void {
				/** @var CallbackHandler $handler */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$handler = $container->get( CallbackHandler::class );
				$handler->handle( $event, $payload );
			},
			10,
			2
		);

		add_action(
			OrderSyncJob::HOOK,
			static function ( int $account_id, int $order_id = 0 ) use ( $container ): void {
				/** @var OrderSyncJob $job */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
				$job = $container->get( OrderSyncJob::class );
				$job->run( $account_id, $order_id );
			},
			10,
			2
		);

		add_action( 'action_scheduler_init', fn() => $this->ensureOrderSyncSchedules( $container ) );
	}

	/**
	 * Ensure every active account has a recurring 5-minute order sync
	 * scheduled.
	 *
	 * @param Container $container DI container.
	 *
	 * @return void
	 */
	private function ensureOrderSyncSchedules( Container $container ): void {
		if ( ! function_exists( 'as_next_scheduled_action' ) || ! function_exists( 'as_schedule_recurring_action' ) ) {
			return;
		}

		/** @var AccountRepository $accounts */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
		$accounts = $container->get( AccountRepository::class );
		foreach ( $accounts->allActive() as $account ) {
			$account_id = $account->id;
			if ( null === $account_id ) {
				continue;
			}
			$args = array( $account_id );
			if ( false === as_next_scheduled_action( OrderSyncJob::HOOK, $args, OrderSyncJob::GROUP ) ) {
				as_schedule_recurring_action(
					time() + 60,
					300,
					OrderSyncJob::HOOK,
					$args,
					OrderSyncJob::GROUP
				);
			}
		}
	}
}
