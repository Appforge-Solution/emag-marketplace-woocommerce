<?php
/**
 * Orchestrates publishing WC listings to the eMAG API.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Catalog;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Api\Resource\OfferClient;
use AppForge\EmagWooCommerce\Api\Resource\ProductOfferClient;
use AppForge\EmagWooCommerce\Enums\SyncStatus;
use AppForge\EmagWooCommerce\Exceptions\ApiException;
use AppForge\EmagWooCommerce\Support\Clock;
use AppForge\EmagWooCommerce\Support\LoggerInterface;
use RuntimeException;
use WC_Product;

/**
 * Orchestrates the flow from a queued listing id to a saved eMAG offer.
 *
 * On each invocation {@see self::publish()}:
 *   - loads the listing, account and WC product;
 *   - resolves the category mapping (by WC product's first category);
 *   - builds a payload and hashes it to deduplicate against the last
 *     successful send;
 *   - decides whether to hit `product_offer/save` (full) or the
 *     lightweight `offer/save`, based on whether the listing already
 *     has an eMAG product id.
 *
 * All exit branches update the listing: success via `markSynced`,
 * failure via `markFailed` + re-throw, skip-by-hash via a no-op.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties.
 */
class Publisher {

	/**
	 * Construct the publisher.
	 *
	 * @param ListingRepository  $listings      Listings repository.
	 * @param CategoryMapper     $mapper        Category + characteristic resolver.
	 * @param PayloadBuilder     $builder       Payload builder.
	 * @param ProductOfferClient $product_offer Full offer client.
	 * @param OfferClient        $offer         Lightweight offer client.
	 * @param AccountRepository  $accounts      Accounts repository.
	 * @param LoggerInterface    $logger        Logger.
	 * @param Clock              $clock         Clock used for last_synced_at.
	 */
	public function __construct(
		private readonly ListingRepository $listings,
		private readonly CategoryMapper $mapper,
		private readonly PayloadBuilder $builder,
		private readonly ProductOfferClient $product_offer,
		private readonly OfferClient $offer,
		private readonly AccountRepository $accounts,
		private readonly LoggerInterface $logger,
		private readonly Clock $clock,
	) {
	}

	/**
	 * Publish a listing by id.
	 *
	 * @param int $listing_id Listing id to publish.
	 *
	 * @return void
	 *
	 * @throws RuntimeException When the listing cannot be loaded.
	 * @throws ApiException     When the eMAG API rejects the payload.
	 */
	public function publish( int $listing_id ): void {

		$listing = $this->listings->find( $listing_id );
		if ( null === $listing ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Developer-facing log string.
			throw new RuntimeException( 'Listing ' . $listing_id . ' not found' );
		}

		$account = $this->accounts->find( $listing->accountId );
		if ( null === $account || ! $account->isActive ) {
			$this->listings->markFailed( $listing_id, 'Account not found' );
			return;
		}

		$product = wc_get_product( $listing->wcProductId );
		if ( ! $product instanceof WC_Product ) {
			$this->listings->markFailed( $listing_id, 'WC product not found' );
			return;
		}

		$variation = null;
		if ( null !== $listing->wcVariationId ) {
			$variation_raw = wc_get_product( $listing->wcVariationId );
			if ( $variation_raw instanceof WC_Product ) {
				$variation = $variation_raw;
			} else {
				$this->listings->markFailed( $listing_id, 'Product variation not found' );
				return;
			}
		}

		$term_id = $this->firstCategoryTermId( $product );
		if ( 0 === $term_id ) {
			$this->listings->markFailed( $listing_id, 'Product has no category' );
			return;
		}

		$mapping = $this->mapper->resolveCategoryMapping( $account, $term_id );
		if ( null === $mapping ) {
			$this->listings->markFailed( $listing_id, 'No category mapping' );
			return;
		}

		$use_light = null !== $listing->emagProductId;
		$payload   = $use_light
			? $this->builder->buildLightOfferPayload( $listing, $product, $variation )
			: $this->buildFullPayload( $listing, $account, $mapping, $product, $variation );

		if ( function_exists( 'get_woocommerce_currency' ) ) {
			$currency = get_woocommerce_currency();
			if ( $currency !== $account->platform->defaultCurrency()->value ) {
				if ( ! in_array( $currency, array( 'EUR', 'PLN' ), true ) ) {
					$this->listings->markFailed( $listing_id, 'Unsupported store currency for this marketplace.' );
					return;
				}
				$payload['currency_type'] = $currency;
			}
		}
		$hash = $this->hashPayload( $payload );
		if ( $listing->lastSentPayloadHash === $hash && SyncStatus::Synced === $listing->syncStatus ) {
			$this->logger->debug(
				'Skipping publish; payload unchanged',
				array(
					'listing_id' => $listing_id,
					'hash'       => $hash,
				)
			);
			return;
		}

		try {
			if ( $use_light ) {
				$this->offer->save( $account, $payload );
			} else {
				$this->validateNewOffer( $account, $mapping, $payload );
				$this->product_offer->save( $account, $payload );
			}
		} catch ( ApiException $e ) {
			$this->listings->markFailed( $listing_id, $e->getMessage() );
			throw $e;
		}

		$emag_product_id = (string) ( $listing->emagProductId ?? $this->stringValue( $payload['id'] ?? '' ) );
		$this->listings->markSynced( $listing_id, $emag_product_id, $hash, $this->clock->now() );
	}

	/**
	 * Build a full payload including characteristics.
	 *
	 * @param Listing         $listing   Listing being published.
	 * @param Account         $account   Account context.
	 * @param CategoryMapping $mapping   Category mapping.
	 * @param WC_Product      $product   Parent product.
	 * @param WC_Product|null $variation Optional variation.
	 *
	 * @return array<string, mixed>
	 */
	private function buildFullPayload(
		Listing $listing,
		Account $account,
		CategoryMapping $mapping,
		WC_Product $product,
		?WC_Product $variation
	): array {
		$chars = $this->mapper->buildCharacteristicsPayload( $account, $mapping, $product, $variation );
		return $this->builder->buildFullOfferPayload( $listing, $account, $mapping, $product, $variation, $chars );
	}

	/**
	 * Resolve the first WC product category term id.
	 *
	 * @param WC_Product $product Product.
	 *
	 * @return int Term id, or 0 when the product has no category.
	 */
	private function firstCategoryTermId( WC_Product $product ): int {
		$ids = $product->get_category_ids();
		if ( ! is_array( $ids ) ) {
			return 0;
		}
		foreach ( $ids as $id ) {
			$int_id = (int) $id;
			if ( $int_id > 0 ) {
				return $int_id;
			}
		}
		return 0;
	}

	/**
	 * Compute a stable SHA-256 hash of a payload.
	 *
	 * @param array<string, mixed> $payload Payload.
	 *
	 * @return string Hex hash.
	 */
	private function hashPayload( array $payload ): string {
		$json = wp_json_encode( $payload );
		return hash( 'sha256', is_string( $json ) ? $json : '' );
	}

	/**
	 * Coerce a mixed value into a string.
	 *
	 * @param mixed $raw Value.
	 *
	 * @return string
	 */
	private function stringValue( mixed $raw ): string {
		return is_scalar( $raw ) ? (string) $raw : '';
	}

	/**
	 * Check first-publication requirements before sending product data.
	 *
	 * @param Account             $account Seller account.
	 * @param CategoryMapping     $mapping Selected category.
	 * @param array<string,mixed> $payload New product.
	 * @throws ApiException When required offer data is missing.
	 * @return void
	 */
	private function validateNewOffer( Account $account, CategoryMapping $mapping, array $payload ): void {
		$price = $payload['sale_price'] ?? null;
		$min   = $payload['min_sale_price'] ?? null;
		$max   = $payload['max_sale_price'] ?? null;
		if ( ! is_numeric( $price ) || ! is_numeric( $min ) || ! is_numeric( $max ) || $min <= 0 || $min >= $max || $price < $min || $price > $max
			|| ( isset( $payload['recommended_price'] ) && $payload['recommended_price'] <= $price ) ) {
			throw new ApiException( 'Set valid minimum and maximum net prices around the current offer price.' );
		}
		if ( empty( $payload['vat_id'] ) || empty( $payload['brand'] ) || empty( $payload['name'] ) || ! is_string( $payload['part_number'] ?? null ) || strlen( $payload['part_number'] ) > 25
			|| $mapping->emagCategoryId < 1 || $mapping->emagCategoryId > 65535 || ! in_array( $payload['status'] ?? null, array( 0, 1 ), true ) ) {
			throw new ApiException( 'Check category, status, brand, part number, name and VAT id before publishing.' );
		}
		$eans = $payload['ean'] ?? array();
		if ( is_array( $eans ) ) {
			foreach ( $eans as $ean ) {
				if ( ! is_string( $ean ) || ! preg_match( '/^[0-9]{6,14}$/D', $ean ) ) {
					throw new ApiException( 'Barcodes must contain 6 to 14 digits.' );
				}
			}
		}
		$category = $this->mapper->categories()->read( $account, $mapping->emagCategoryId )[0] ?? null;
		if ( null === $category || ! $category->isAllowed || ( $category->isEanRequired && ! $eans ) || ( $category->isWarrantyRequired && empty( $payload['warranty'] ) ) ) {
			throw new ApiException( 'Check category access, barcode and warranty requirements.' );
		}
		$values = is_array( $payload['characteristics'] ?? null ) ? $payload['characteristics'] : array();
		foreach ( $category->characteristics as $characteristic ) {
			$rows = array_filter( $values, static fn( mixed $row ): bool => is_array( $row ) && ( $row['id'] ?? null ) === $characteristic->id );
			if ( ( $characteristic->isMandatory && ! $rows ) || ( $rows && array_diff( $characteristic->tags, array_column( $rows, 'tag' ) ) ) ) {
				throw new ApiException( 'Check required characteristics and tags for this category.' );
			}
		}
	}
}
