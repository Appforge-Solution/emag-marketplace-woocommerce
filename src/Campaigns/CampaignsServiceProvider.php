<?php
/**
 * Wires the Campaigns module into the DI container.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Campaigns;

use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClientFactory;
use AppForge\EmagWooCommerce\Api\Resource\CampaignProposalsClient;
use AppForge\EmagWooCommerce\Api\Resource\SmartDealsClient;
use AppForge\EmagWooCommerce\Campaigns\Admin\ProposalBulkAction;
use AppForge\EmagWooCommerce\Campaigns\Admin\SmartDealsColumn;
use AppForge\EmagWooCommerce\Catalog\ListingRepository;
use AppForge\EmagWooCommerce\Container\Container;
use AppForge\EmagWooCommerce\Db\Migrator;
use AppForge\EmagWooCommerce\Support\LoggerInterface;

/**
 * Service provider that bootstraps the Campaigns module.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties.
 */
final class CampaignsServiceProvider {

	/**
	 * Bind campaign services into the container.
	 *
	 * @param Container $container DI container.
	 *
	 * @return void
	 */
	public function register( Container $container ): void {
		$container->singleton(
			CampaignProposalsClient::class,
			static function ( Container $c ): CampaignProposalsClient {
				/** @var EmagApiClientFactory $factory */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$factory = $c->get( EmagApiClientFactory::class );
				return new CampaignProposalsClient( $factory );
			}
		);
		$container->singleton(
			SmartDealsClient::class,
			static function ( Container $c ): SmartDealsClient {
				/** @var EmagApiClientFactory $factory */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$factory = $c->get( EmagApiClientFactory::class );
				return new SmartDealsClient( $factory );
			}
		);

		$container->singleton(
			CampaignProposalService::class,
			static function ( Container $c ): CampaignProposalService {
				/** @var CampaignProposalsClient $client */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$client = $c->get( CampaignProposalsClient::class );
				/** @var ListingRepository $listings */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$listings = $c->get( ListingRepository::class );
				/** @var AccountRepository $accounts */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$accounts = $c->get( AccountRepository::class );
				/** @var LoggerInterface $logger */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$logger = $c->get( LoggerInterface::class );
				return new CampaignProposalService( $client, $listings, $accounts, $logger );
			}
		);
		$container->singleton(
			SmartDealsService::class,
			static function ( Container $c ): SmartDealsService {
				/** @var SmartDealsClient $client */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$client = $c->get( SmartDealsClient::class );
				/** @var ListingRepository $listings */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$listings = $c->get( ListingRepository::class );
				/** @var AccountRepository $accounts */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$accounts = $c->get( AccountRepository::class );
				/** @var LoggerInterface $logger */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$logger = $c->get( LoggerInterface::class );
				return new SmartDealsService( $client, $listings, $accounts, $logger );
			}
		);

		$container->singleton(
			ProposalBulkAction::class,
			static function ( Container $c ): ProposalBulkAction {
				/** @var CampaignProposalService $service */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$service = $c->get( CampaignProposalService::class );
				/** @var LoggerInterface $logger */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$logger = $c->get( LoggerInterface::class );
				return new ProposalBulkAction( $service, $logger );
			}
		);
		$container->singleton(
			SmartDealsColumn::class,
			static function ( Container $c ): SmartDealsColumn {
				/** @var SmartDealsService $service */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$service = $c->get( SmartDealsService::class );
				return new SmartDealsColumn( $service );
			}
		);
	}

	/**
	 * Register admin hooks + Action Scheduler handlers.
	 *
	 * @param Container $container DI container.
	 * @param Migrator  $migrator  Shared migrator.
	 *
	 * @return void
	 */
	public function boot( Container $container, Migrator $migrator ): void {
		unset( $migrator );
		add_action(
			'emag_wc_campaign_confirmation',
			static function ( array $ids ) use ( $container ): void {
				$action = $container->get( ProposalBulkAction::class );
				if ( $action instanceof ProposalBulkAction ) {
					$action->renderConfirmationForm( $ids );
				}
			}
		);

		add_action(
			'admin_init',
			static function () use ( $container ): void {
				/** @var SmartDealsColumn $column */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$column = $container->get( SmartDealsColumn::class );
				$column->register();
			}
		);

		add_action(
			'admin_post_' . ProposalBulkAction::ACTION,
			static function () use ( $container ): void {
				/** @var ProposalBulkAction $action */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint, not a docblock.
				$action = $container->get( ProposalBulkAction::class );
				$action->handle();
			}
		);
	}
}
