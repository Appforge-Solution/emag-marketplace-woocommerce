<?php
/**
 * Reads Smart Deals badge eligibility + target price for a listing.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Campaigns;

use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Api\Resource\SmartDealsClient;
use AppForge\EmagWooCommerce\Catalog\ListingRepository;
use AppForge\EmagWooCommerce\Support\LoggerInterface;

/**
 * Wraps {@see SmartDealsClient::priceCheck()} with
 * a simple 1-hour transient cache, keyed by `(account, product)`.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties.
 */
class SmartDealsService {

	/**
	 * Transient TTL, in seconds (1 hour).
	 */
	private const CACHE_TTL = 3600;

	/**
	 * Construct the service.
	 *
	 * @param SmartDealsClient  $client    Smart Deals API client.
	 * @param ListingRepository $listings  Listings repository.
	 * @param AccountRepository $accounts  Accounts repository.
	 * @param LoggerInterface   $logger    Logger.
	 */
	public function __construct(
		private readonly SmartDealsClient $client,
		private readonly ListingRepository $listings,
		private readonly AccountRepository $accounts,
		private readonly LoggerInterface $logger,
	) {
	}

	/**
	 * Fetch the Smart Deals row for a listing.
	 *
	 * @param int $listing_id Listing id.
	 *
	 * @return array<string, mixed>|null
	 */
	public function forListing( int $listing_id ): ?array {

		$listing = $this->listings->find( $listing_id );
		if ( null === $listing || null === $listing->emagProductId ) {
			return null;
		}
		$account = $this->accounts->find( $listing->accountId );
		if ( null === $account ) {
			return null;
		}

		$product_id = (int) $listing->emagProductId;
		$cache_key  = 'emag_smart_deals_' . $listing->accountId . '_' . $product_id;
		if ( function_exists( 'get_transient' ) ) {
			$cached = get_transient( $cache_key );
			if ( is_array( $cached ) ) {
				// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline @var hint narrows the cache hit shape.
				/** @var array<string, mixed> $cached */
				return $cached;
			}
		}

		$row = $this->client->priceCheck( $account, $product_id );
		if ( null !== $row && function_exists( 'set_transient' ) ) {
			set_transient( $cache_key, $row, self::CACHE_TTL );
		}
		$this->logger->debug(
			'SmartDealsService: cache miss',
			array(
				'listing_id' => $listing_id,
				'product_id' => $product_id,
			)
		);
		return $row;
	}
}
