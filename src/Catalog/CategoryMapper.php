<?php
/**
 * Resolves category + characteristic mappings for a WC product.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Catalog;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\Resource\CategoryClient;
use WC_Product;

/**
 * Glues {@see CategoryMappingRepository} and {@see CharacteristicResolver}
 * together to answer two questions the publisher needs:
 *   1. Which eMAG category (and characteristic rules) applies to a
 *      WC product category term under a given account?
 *   2. Given a mapping and a product, what is the resulting list of
 *      characteristic entries the eMAG API expects?
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties.
 */
class CategoryMapper {

	/**
	 * Construct the mapper.
	 *
	 * @param CategoryMappingRepository $repository Mapping storage.
	 * @param CategoryClient            $categories Category reference client (used for ID validation).
	 * @param CharacteristicResolver    $resolver   Value resolver.
	 */
	public function __construct(
		private readonly CategoryMappingRepository $repository,
		private readonly CategoryClient $categories,
		private readonly CharacteristicResolver $resolver,
	) {
	}

	/**
	 * Expose the category client for admin screens that render category
	 * dropdowns and characteristic schemas from {@see CategoryClient::read()}.
	 *
	 * @return CategoryClient
	 */
	public function categories(): CategoryClient {
		return $this->categories;
	}

	/**
	 * Resolve the category mapping for a WC term under an account.
	 *
	 * @param Account $account     Account whose mapping is requested.
	 * @param int     $wc_term_id  WC `product_cat` term id.
	 *
	 * @return CategoryMapping|null
	 */
	public function resolveCategoryMapping( Account $account, int $wc_term_id ): ?CategoryMapping {
		$account_id = $account->id;
		if ( null === $account_id ) {
			return null;
		}
		return $this->repository->findForTerm( $account_id, $wc_term_id );
	}

	/**
	 * Produce the `characteristics` array for an eMAG `product_offer/save` payload.
	 *
	 * @param Account         $account   Account context (kept for future use).
	 * @param CategoryMapping $mapping   Mapping carrying the per-characteristic rules.
	 * @param WC_Product      $product   Parent product.
	 * @param WC_Product|null $variation Optional variation.
	 *
	 * @return list<array<string, mixed>> List of `{id, value, tag?}` rows.
	 */
	public function buildCharacteristicsPayload(
		Account $account,
		CategoryMapping $mapping,
		WC_Product $product,
		?WC_Product $variation
	): array {
		unset( $account );
		$out = array();
		foreach ( $mapping->characteristicMappingJson as $char_id => $rule ) {
			if ( ! is_array( $rule ) ) {
				continue;
			}
			// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline @var narrows the rule shape.
			/** @var array<string, mixed> $rule */
			$id = is_numeric( $rule['id'] ?? null ) ? (int) $rule['id'] : (int) $char_id;
			if ( $id < 1 || $id > 65535 ) {
				continue;
			}
			$value = $this->resolver->resolve( $rule, $product, $variation );
			if ( ! is_scalar( $value ) || '' === (string) $value ) {
				continue;
			}
			$tag_raw = $rule['tag'] ?? null;
			$entry   = array(
				'id'    => $id,
				'value' => (string) $value,
			);
			if ( is_string( $tag_raw ) && '' !== $tag_raw ) {
				$entry['tag'] = $tag_raw;
			}
			$out[] = $entry;
		}
		return $out;
	}
}
