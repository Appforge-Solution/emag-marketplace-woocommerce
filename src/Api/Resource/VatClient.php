<?php
/**
 * Resource client for the `vat/read` endpoint.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\Resource;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClientFactory;
use AppForge\EmagWooCommerce\Api\Dto\VatRate;
use AppForge\EmagWooCommerce\Cache\ReferenceCache;
use AppForge\EmagWooCommerce\Support\Clock;

/**
 * Cached reader for the eMAG VAT rate catalogue.
 *
 * VAT rates change rarely; this client fronts `vat/read` with a 24h
 * entry in {@see ReferenceCache} so repeated lookups during sync jobs
 * stay off the wire.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly Account DTO properties that are part of the public Account contract.
 */
class VatClient {

	private const TYPE      = 'vat';
	private const CACHE_KEY = 'all';
	private const TTL       = 86400;

	/**
	 * Construct the client.
	 *
	 * @param EmagApiClientFactory $factory Factory producing per-account API clients.
	 * @param ReferenceCache       $cache   Reference cache used to back the resource.
	 * @param Clock                $clock   Clock used to evaluate freshness.
	 */
	public function __construct(
		private readonly EmagApiClientFactory $factory,
		private readonly ReferenceCache $cache,
		private readonly Clock $clock,
	) {
	}

	/**
	 * Read the VAT catalogue for an account, hitting the cache first.
	 *
	 * @param Account $account Account whose VAT list is requested.
	 *
	 * @return list<VatRate>
	 */
	public function read( Account $account ): array {
		$account_id = $account->id;
		$entry      = $this->cache->get( $account_id, self::TYPE, self::CACHE_KEY );
		if ( null !== $entry && $entry->isFresh( $this->clock->now() ) ) {
			return $this->hydrate( $entry->payload['results'] ?? array() );
		}

		$results = $this->factory->forAccount( $account )->request( 'vat', 'read' );
		$this->cache->put( $account_id, self::TYPE, self::CACHE_KEY, array( 'results' => $results ), self::TTL );

		return $this->hydrate( $results );
	}

	/**
	 * Invalidate the cached VAT entry and re-read it.
	 *
	 * @param Account $account Account whose cache entry is refreshed.
	 *
	 * @return void
	 */
	public function refresh( Account $account ): void {
		$this->cache->invalidate( $account->id, self::TYPE, self::CACHE_KEY );
		$this->read( $account );
	}

	/**
	 * Hydrate raw rows into VatRate DTOs.
	 *
	 * @param mixed $rows Loosely-typed rows from the cache or API.
	 *
	 * @return list<VatRate>
	 */
	private function hydrate( mixed $rows ): array {
		if ( ! is_array( $rows ) ) {
			return array();
		}

		$out = array();
		foreach ( $rows as $row ) {
			if ( is_array( $row ) ) {
				// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline @var narrows the row shape for PHPStan.
				/** @var array<string, mixed> $row */
				$out[] = VatRate::fromApiRow( $row );
			}
		}
		return $out;
	}
}
