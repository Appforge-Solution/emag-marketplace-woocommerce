<?php
/**
 * Resource client for the `locality/read` endpoint.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\Resource;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClientFactory;
use AppForge\EmagWooCommerce\Api\Dto\Locality;
use AppForge\EmagWooCommerce\Cache\ReferenceCache;
use AppForge\EmagWooCommerce\Support\Clock;

/**
 * Cached reader for the eMAG localities catalogue.
 *
 * Locality datasets are large but change infrequently so the TTL is
 * extended to 72h. Cache keys encode country, page and optional
 * name so different scopes don't collide. `refresh()` wipes every
 * entry under the `localities` type for the account.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly Account DTO properties.
 */
class LocalityClient {

	private const TYPE = 'localities';
	private const TTL  = 259200;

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
	 * Read the localities catalogue for an account, hitting the cache first.
	 *
	 * @param Account     $account      Account whose localities are requested.
	 * @param string|null $country_code Optional country filter.
	 * @param int         $page         Pagination page.
	 * @param int         $per_page     Pagination size.
	 * @param string|null $name      Optional name filter.
	 *
	 * @return list<Locality>
	 */
	public function read( Account $account, ?string $country_code = null, int $page = 1, int $per_page = 100, ?string $name = null ): array {
		$cache_key  = $this->cacheKey( $country_code, $page, $name ) . '-' . $per_page;
		$account_id = $account->id;
		$entry      = $this->cache->get( $account_id, self::TYPE, $cache_key );
		if ( null !== $entry && $entry->isFresh( $this->clock->now() ) ) {
			return $this->hydrate( $entry->payload['results'] ?? array() );
		}

		$payload = array(
			'currentPage'  => $page,
			'itemsPerPage' => $per_page,
		);
		if ( null !== $country_code ) {
			$payload['country_code'] = $country_code;
		}
		if ( null !== $name ) {
			$payload['name'] = $name;
		}

		$results = $this->factory->forAccount( $account )->request( 'locality', 'read', $payload );
		$this->cache->put( $account_id, self::TYPE, $cache_key, array( 'results' => $results ), self::TTL );

		return $this->hydrate( $results );
	}

	/**
	 * Invalidate every cached locality entry for an account and re-read the default page.
	 *
	 * @param Account $account Account whose cache entries are refreshed.
	 *
	 * @return void
	 */
	public function refresh( Account $account ): void {
		$this->cache->invalidateAll( $account->id, self::TYPE );
		$this->read( $account );
	}

	/**
	 * Build the cache key for a read call.
	 *
	 * @param string|null $country_code Country filter.
	 * @param int         $page         Pagination page.
	 * @param string|null $name      City filter.
	 *
	 * @return string
	 */
	private function cacheKey( ?string $country_code, int $page, ?string $name ): string {
		$cc   = null !== $country_code && '' !== $country_code ? $country_code : 'any';
		$city = null !== $name && '' !== $name ? $name : 'any';
		return sprintf( 'country-%s-page-%d-name-%s', $cc, $page, $city );
	}

	/**
	 * Hydrate raw rows into Locality DTOs.
	 *
	 * @param mixed $rows Loosely-typed rows from the cache or API.
	 *
	 * @return list<Locality>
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
				$out[] = Locality::fromApiRow( $row );
			}
		}
		return $out;
	}
	/**
	 * Count records using the marketplace filters.
	 *
	 * @param Account             $account Marketplace account.
	 * @param array<string,mixed> $filters Optional filters.
	 * @return int
	 */
	public function count( Account $account, array $filters = array() ): int {
		$rows  = $this->factory->forAccount( $account )->request( 'locality', 'count', $filters );
		$count = $rows[0]['noOfItems'] ?? $rows[0]['count'] ?? 0;
		return is_numeric( $count ) ? (int) $count : 0;
	}
}
