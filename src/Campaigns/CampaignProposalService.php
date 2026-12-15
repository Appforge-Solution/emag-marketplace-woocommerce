<?php
/**
 * Proposes eMAG listings into campaigns.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Campaigns;

use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Api\Resource\CampaignProposalsClient;
use AppForge\EmagWooCommerce\Catalog\ListingRepository;
use AppForge\EmagWooCommerce\Support\LoggerInterface;
use RuntimeException;

/**
 * Orchestrates proposing a listing's offer into an eMAG campaign.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties.
 */
class CampaignProposalService {

	/**
	 * Construct the service.
	 *
	 * @param CampaignProposalsClient $client    Campaign proposals API client.
	 * @param ListingRepository       $listings  Listings repository.
	 * @param AccountRepository       $accounts  Accounts repository.
	 * @param LoggerInterface         $logger    Logger.
	 */
	public function __construct(
		private readonly CampaignProposalsClient $client,
		private readonly ListingRepository $listings,
		private readonly AccountRepository $accounts,
		private readonly LoggerInterface $logger,
	) {
	}

	/**
	 * Propose a listing into a campaign.
	 *
	 * @param int   $listing_id  Listing id.
	 * @param int   $campaign_id eMAG campaign id.
	 * @param float $sale_price  Sale price to propose.
	 * @param int   $stock Campaign allocation.
	 *
	 * @return array<string, mixed> API response row.
	 *
	 * @throws RuntimeException When the listing or its account is missing, or has no eMAG product id.
	 */
	public function propose( int $listing_id, int $campaign_id, float $sale_price, int $stock ): array {

		$listing = $this->listings->find( $listing_id );
		if ( null === $listing ) {
			throw new RuntimeException( 'Listing not found: ' . $listing_id ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Developer-facing log string.
		}
		if ( null === $listing->emagProductId ) {
			throw new RuntimeException( 'Listing has no eMAG product id yet: ' . $listing_id ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Developer-facing log string.
		}
		$account = $this->accounts->find( $listing->accountId );
		if ( null === $account ) {
			throw new RuntimeException( 'Account missing for listing: ' . $listing_id ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Developer-facing log string.
		}

		$payload = array(
			'campaign_id' => $campaign_id,
			'id'          => (int) $listing->emagProductId,
			'stock'       => $stock,
			'sale_price'  => round( $sale_price, 4 ),
		);

		$this->logger->info(
			'CampaignProposalService: proposing listing',
			array(
				'listing_id'  => $listing_id,
				'campaign_id' => $campaign_id,
			)
		);

		return $this->client->save( $account, $payload );
	}
}
