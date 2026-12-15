<?php
/**
 * Resolves a characteristic value from a WC product using mapping rules.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Catalog;

use WC_Product;

/**
 * Pure helper turning a single characteristic mapping rule into a
 * concrete value for a WooCommerce product.
 *
 * A rule is an associative array of the shape:
 *   - `type`: one of `attribute`, `fixed`, `meta`, `taxonomy`.
 *   - `key`: attribute slug (for `attribute` / `meta` types).
 *   - `value`: literal value for `fixed` types.
 *   - `taxonomy`: taxonomy name for `taxonomy` types.
 *
 * If a variation product is passed in and the rule resolves to a
 * non-empty attribute on the variation, the variation's value wins.
 */
final class CharacteristicResolver {

	/**
	 * Resolve a characteristic rule against a WC product (and optional variation).
	 *
	 * @param array<string, mixed> $rule      Mapping rule.
	 * @param WC_Product           $product   Parent product.
	 * @param WC_Product|null      $variation Optional variation override.
	 *
	 * @return mixed Resolved value; unknown rule types return null.
	 */
	public function resolve( array $rule, WC_Product $product, ?WC_Product $variation = null ): mixed {
		$type_raw = $rule['type'] ?? '';
		$type     = is_string( $type_raw ) ? $type_raw : '';

		return match ( $type ) {
			'attribute' => $this->resolveAttribute( $rule, $product, $variation ),
			'fixed'     => $rule['value'] ?? null,
			'meta'      => $this->resolveMeta( $rule, $product ),
			'taxonomy'  => $this->resolveTaxonomy( $rule, $product ),
			default     => null,
		};
	}

	/**
	 * Read a product attribute, preferring variation values when non-empty.
	 *
	 * @param array<string, mixed> $rule      Mapping rule.
	 * @param WC_Product           $product   Parent product.
	 * @param WC_Product|null      $variation Optional variation.
	 *
	 * @return string|null
	 */
	private function resolveAttribute( array $rule, WC_Product $product, ?WC_Product $variation ): ?string {
		$key_raw = $rule['key'] ?? '';
		$key     = is_string( $key_raw ) ? $key_raw : '';
		if ( '' === $key ) {
			return null;
		}

		if ( null !== $variation ) {
			$variant_value = $variation->get_attribute( $key );
			if ( '' !== $variant_value ) {
				return $variant_value;
			}
		}

		$value = $product->get_attribute( $key );
		return '' !== $value ? $value : null;
	}

	/**
	 * Read a post meta value from the product id.
	 *
	 * @param array<string, mixed> $rule    Mapping rule.
	 * @param WC_Product           $product Parent product.
	 *
	 * @return mixed
	 */
	private function resolveMeta( array $rule, WC_Product $product ): mixed {
		$key_raw = $rule['key'] ?? '';
		$key     = is_string( $key_raw ) ? $key_raw : '';
		if ( '' === $key ) {
			return null;
		}

		return get_post_meta( $product->get_id(), $key, true );
	}

	/**
	 * Read the first term label from a taxonomy for the product.
	 *
	 * @param array<string, mixed> $rule    Mapping rule.
	 * @param WC_Product           $product Parent product.
	 *
	 * @return string|null
	 */
	private function resolveTaxonomy( array $rule, WC_Product $product ): ?string {
		$tax_raw  = $rule['taxonomy'] ?? '';
		$taxonomy = is_string( $tax_raw ) ? $tax_raw : '';
		if ( '' === $taxonomy ) {
			return null;
		}

		$terms = get_the_terms( $product->get_id(), $taxonomy );
		if ( ! is_array( $terms ) || array() === $terms ) {
			return null;
		}

		$first = $terms[0] ?? null;
		if ( is_object( $first ) && property_exists( $first, 'name' ) ) {
			$name = $first->name;
			return is_scalar( $name ) ? (string) $name : null;
		}
		if ( is_array( $first ) && isset( $first['name'] ) ) {
			return is_scalar( $first['name'] ) ? (string) $first['name'] : null;
		}
		return null;
	}
}
