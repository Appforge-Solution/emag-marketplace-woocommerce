<?php
/**
 * Resource client for the `courier_accounts/read` endpoint.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\Resource;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClientFactory;
use AppForge\EmagWooCommerce\Api\Dto\CourierAccount;
use AppForge\EmagWooCommerce\Cache\ReferenceCache;
use AppForge\EmagWooCommerce\Support\Clock;

/**
 * Cached reader for the eMAG courier accounts catalogue.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly Account DTO properties.
 */
class CourierAccountsClient {

	private const TYPE      = 'courier_accounts';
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
	 * Read the courier accounts catalogue for an account, hitting the cache first.
	 *
	 * @param Account $account Account whose courier list is requested.
	 *
	 * @return list<CourierAccount>
	 */
	public function read( Account $account ): array {
		$account_id = $account->id;
		$entry      = $this->cache->get( $account_id, self::TYPE, self::CACHE_KEY );
		if ( null !== $entry && $entry->isFresh( $this->clock->now() ) ) {
			return $this->hydrate( $entry->payload['results'] ?? array() );
		}

		$results = $this->factory->forAccount( $account )->request( 'courier_accounts', 'read' );
		$this->cache->put( $account_id, self::TYPE, self::CACHE_KEY, array( 'results' => $results ), self::TTL );

		return $this->hydrate( $results );
	}

	/**
	 * Invalidate the cached courier accounts entry and re-read it.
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
	 * Hydrate raw rows into CourierAccount DTOs.
	 *
	 * @param mixed $rows Loosely-typed rows from the cache or API.
	 *
	 * @return list<CourierAccount>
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
				$out[] = CourierAccount::fromApiRow( $row );
			}
		}
		return $out;
	}
}
