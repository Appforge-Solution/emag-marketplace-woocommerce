<?php
/**
 * Refreshes validation statuses from product_offer/read.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Catalog;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\Resource\ProductOfferClient;
use AppForge\EmagWooCommerce\Enums\ValidationStatus;
use AppForge\EmagWooCommerce\Exceptions\ApiException;
use AppForge\EmagWooCommerce\Support\LoggerInterface;

/**
 * Polls the eMAG `product_offer/read` endpoint and writes validation
 * statuses back into local listings keyed by `emag_product_id`.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties.
 */
class ValidationStatusReader {

	/**
	 * Construct the reader.
	 *
	 * @param ProductOfferClient $product_offer Product offer API client.
	 * @param ListingRepository  $listings      Listings repository.
	 * @param LoggerInterface    $logger        Logger.
	 */
	public function __construct(
		private readonly ProductOfferClient $product_offer,
		private readonly ListingRepository $listings,
		private readonly LoggerInterface $logger,
	) {
	}

	/**
	 * Refresh validation statuses for a single page.
	 *
	 * @param Account $account  Account context.
	 * @param int     $page     Page number.
	 * @param int     $per_page Page size.
	 *
	 * @return int Number of rows processed.
	 */
	public function refresh( Account $account, int $page = 1, int $per_page = 100 ): int {

		$account_id = $account->id;
		if ( null === $account_id ) {
			return 0;
		}

		try {
			$rows = $this->product_offer->read( $account, $page, $per_page );
		} catch ( ApiException $e ) {
			$this->logger->error(
				'Failed to refresh validation statuses',
				array(
					'account_id' => $account_id,
					'page'       => $page,
					'error'      => $e->getMessage(),
				)
			);
			return 0;
		}

		$processed = 0;
		foreach ( $rows as $row ) {
			$emag_id_raw = $row['id'] ?? null;
			if ( ! is_scalar( $emag_id_raw ) || '' === (string) $emag_id_raw ) {
				continue;
			}
			$listing = $this->listings->findByEmagProductId( $account_id, (string) $emag_id_raw );
			if ( null === $listing || null === $listing->id ) {
				continue;
			}
			$status = $this->resolveStatus( $row );
			if ( null === $status ) {
				continue;
			}
			$this->listings->updateValidationStatus( $listing->id, $status );
			++$processed;
		}

		return count( $rows ) >= $per_page ? count( $rows ) : $processed;
	}

	/**
	 * Extract a ValidationStatus from a product_offer/read row.
	 *
	 * @param array<string, mixed> $row Row.
	 *
	 * @return ValidationStatus|null
	 */
	private function resolveStatus( array $row ): ?ValidationStatus {
		$value = $row['validation_status'] ?? null;
		if ( is_array( $value ) ) {
			$value = $value['value'] ?? $value[0]['value'] ?? null;
		}
		return is_numeric( $value ) ? ValidationStatus::tryFrom( (int) $value ) : null;
	}
}
