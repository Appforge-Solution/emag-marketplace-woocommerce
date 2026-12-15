<?php
/**
 * Resource client for the `category/read` endpoint.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\Resource;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClientFactory;
use AppForge\EmagWooCommerce\Api\Dto\Category;
use AppForge\EmagWooCommerce\Cache\ReferenceCache;
use AppForge\EmagWooCommerce\Support\Clock;

/**
 * Cached reader for the eMAG category tree.
 *
 * Tree listings (no id) are cached under `tree-page-{N}-lang-{L}`; a
 * detail lookup for a single category id uses `detail-{id}-lang-{L}`.
 * `refresh()` wipes every entry under the `categories` type for the
 * account.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly Account DTO properties.
 */
class CategoryClient {

	private const TYPE = 'categories';
	private const TTL  = 86400;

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
	 * Read the category tree (or a single category) for an account.
	 *
	 * @param Account     $account      Account whose categories are requested.
	 * @param int|null    $category_id  Specific category id, or null for the tree.
	 * @param int         $page         Pagination page when listing the tree.
	 * @param int         $per_page     Pagination size when listing the tree.
	 * @param string|null $language     Optional language override sent to eMAG.
	 *
	 * @return list<Category>
	 */
	public function read( Account $account, ?int $category_id = null, int $page = 1, int $per_page = 100, ?string $language = null ): array {
		$cache_key  = $this->cacheKey( $category_id, $page, $language ) . '-' . $per_page;
		$account_id = $account->id;
		$entry      = $this->cache->get( $account_id, self::TYPE, $cache_key );
		if ( null !== $entry && $entry->isFresh( $this->clock->now() ) ) {
			return $this->hydrate( $entry->payload['results'] ?? array() );
		}

		$payload = array();
		if ( null === $category_id ) {
			$payload['currentPage']  = $page;
			$payload['itemsPerPage'] = $per_page;
		} else {
			$payload['id']                = $category_id;
			$payload['valuesCurrentPage'] = max( 1, $page );
			$payload['valuesPerPage']     = min( 100, max( 1, $per_page ) );
		}
		if ( null !== $language ) {
			$payload['language'] = $language;
		}

		$results = $this->factory->forAccount( $account )->request( 'category', 'read', $payload );
		$this->cache->put( $account_id, self::TYPE, $cache_key, array( 'results' => $results ), self::TTL );

		return $this->hydrate( $results );
	}

	/**
	 * Invalidate every cached category entry for an account and re-read the tree.
	 *
	 * @param Account $account Account whose cached categories are refreshed.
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
	 * @param int|null    $category_id Category id.
	 * @param int         $page        Pagination page.
	 * @param string|null $language    Optional language.
	 *
	 * @return string
	 */
	private function cacheKey( ?int $category_id, int $page, ?string $language ): string {
		$lang = null !== $language && '' !== $language ? $language : 'default';
		if ( null === $category_id ) {
			return sprintf( 'tree-page-%d-lang-%s', $page, $lang );
		}
		return sprintf( 'detail-%d-page-%d-lang-%s', $category_id, $page, $lang );
	}

	/**
	 * Hydrate raw rows into Category DTOs.
	 *
	 * @param mixed $rows Loosely-typed rows from the cache or API.
	 *
	 * @return list<Category>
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
				$out[] = Category::fromApiRow( $row );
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
		$rows  = $this->factory->forAccount( $account )->request( 'category', 'count', $filters );
		$count = $rows[0]['noOfItems'] ?? $rows[0]['count'] ?? 0;
		return is_numeric( $count ) ? (int) $count : 0;
	}
}
