<?php
/**
 * Resource client for `campaign_proposals/save`.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\Resource;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClientFactory;

/**
 * Thin wrapper around `campaign_proposals/save`.
 */
class CampaignProposalsClient {

	/**
	 * Construct the client.
	 *
	 * @param EmagApiClientFactory $factory API client factory.
	 */
	public function __construct(
		private readonly EmagApiClientFactory $factory,
	) {
	}

	/**
	 * Propose an offer into a campaign.
	 *
	 * @param Account              $account Account.
	 * @param array<string, mixed> $payload Payload.
	 *
	 * @throws \AppForge\EmagWooCommerce\Exceptions\ApiException On invalid input.
	 * @return array<string, mixed> First result row.
	 */
	public function save( Account $account, array $payload ): array {
		foreach ( array( 'id', 'campaign_id' ) as $key ) {
			if ( ! is_int( $payload[ $key ] ?? null ) || $payload[ $key ] < 1 || $payload[ $key ] > 16777215 ) {
				throw new \AppForge\EmagWooCommerce\Exceptions\ApiException( 'Invalid campaign or product id.' );
			}
		}
		if ( ! is_int( $payload['stock'] ?? null ) || $payload['stock'] < 0 || $payload['stock'] > 255 || ! is_numeric( $payload['sale_price'] ?? null ) || $payload['sale_price'] <= 0 ) {
			throw new \AppForge\EmagWooCommerce\Exceptions\ApiException( 'Invalid campaign stock or price.' );
		}
		$results = $this->factory->forAccount( $account )->request( 'campaign_proposals', 'save', $payload );
		return $results[0] ?? array();
	}
}
