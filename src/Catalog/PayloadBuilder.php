<?php
/**
 * Builds eMAG product_offer / offer payloads from WC products.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Catalog;

use AppForge\EmagWooCommerce\Accounts\Account;
use WC_Product;

/**
 * Pure translator between WooCommerce product data and the JSON shape
 * expected by `product_offer/save` (full) and `offer/save` (light).
 *
 * Variation overrides apply when a variation is passed: SKU, price,
 * stock, images, weight and per-product attributes fall back to the
 * parent when the variation's corresponding getter returns an empty
 * value.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties.
 */
class PayloadBuilder {

	/**
	 * Default warehouse id used in stock and handling_time entries.
	 *
	 * Defaults to warehouse 1 for single-warehouse sellers; the plugin
	 * does not yet expose multi-warehouse configuration.
	 *
	 * @var int
	 */
	private const WAREHOUSE_ID = 1;

	/**
	 * Build the full `product_offer/save` payload.
	 *
	 * @param Listing                    $listing         Listing being published.
	 * @param Account                    $account         Account context.
	 * @param CategoryMapping            $mapping         Category mapping with characteristic rules.
	 * @param WC_Product                 $product         Parent product.
	 * @param WC_Product|null            $variation       Optional variation.
	 * @param list<array<string, mixed>> $characteristics Pre-built characteristics list.
	 *
	 * @return array<string, mixed>
	 */
	public function buildFullOfferPayload(
		Listing $listing,
		Account $account,
		CategoryMapping $mapping,
		WC_Product $product,
		?WC_Product $variation,
		array $characteristics
	): array {
		$source    = null !== $variation ? $variation : $product;
		$sku       = $this->firstNonEmpty( $source->get_sku(), $product->get_sku() );
		$price     = $this->resolvePrice( $product, $variation );
		$handling  = $account->defaultHandlingTime;
		$stock_qty = $this->resolveStockQuantity( $product, $variation );
		$status    = $this->resolveStatus( $product, $variation );
		$vat_id    = $account->defaultVatId;
		$brand     = $this->resolveBrand( $mapping, $product );
		$images    = $this->buildImages( $product, $variation );
		$part_no   = $this->firstNonEmpty( $this->metaString( $source, '_emag_part_number' ), $sku );
		$url       = $source->get_permalink();
		$warranty  = $this->metaInt( $source, '_emag_warranty' );
		if ( 0 === $warranty ) {
			$warranty = $this->metaInt( $product, '_emag_warranty' );
		}
		$min_price  = $this->floatOrNull( $source->get_meta( '_emag_min_sale_price' ) ) ?? $this->floatOrNull( $product->get_meta( '_emag_min_sale_price' ) );
		$max_price  = $this->floatOrNull( $source->get_meta( '_emag_max_sale_price' ) ) ?? $this->floatOrNull( $product->get_meta( '_emag_max_sale_price' ) );
		$reco_price = $this->floatOrNull( $source->get_meta( '_emag_recommended_price' ) ) ?? $this->floatOrNull( $product->get_meta( '_emag_recommended_price' ) );

		$payload = array(
			'id'              => $listing->wcVariationId ?? $listing->wcProductId,
			'name'            => $product->get_name(),
			'description'     => $product->get_description(),
			'brand'           => $brand,
			'category_id'     => $mapping->emagCategoryId,
			'ean'             => $this->resolveEans( $listing, $source, $product ),
			'part_number'     => $part_no,
			'url'             => $url,
			'family'          => $this->buildFamily( $mapping, $listing ),
			'characteristics' => $characteristics,
			'images'          => $images,
			'sale_price'      => $price,
			'vat_id'          => $vat_id,
			'stock'           => array(
				array(
					'warehouse_id' => self::WAREHOUSE_ID,
					'value'        => $stock_qty,
				),
			),
			'handling_time'   => array(
				array(
					'warehouse_id' => self::WAREHOUSE_ID,
					'value'        => $handling,
				),
			),
			'status'          => $status,
			'warranty'        => $warranty,
			'source_language' => $account->sourceLanguage,
		);

		if ( null !== $reco_price ) {
			$payload['recommended_price'] = $reco_price;
		}
		if ( null !== $min_price ) {
			$payload['min_sale_price'] = $min_price;
		}
		if ( null !== $max_price ) {
			$payload['max_sale_price'] = $max_price;
		}

		return array_filter( $payload, static fn( mixed $value ): bool => null !== $value && '' !== $value && array() !== $value );
	}

	/**
	 * Build the light `offer/save` payload.
	 *
	 * @param Listing         $listing   Listing being published.
	 * @param WC_Product      $product   Parent product.
	 * @param WC_Product|null $variation Optional variation.
	 *
	 * @return array<string, mixed>
	 */
	public function buildLightOfferPayload( Listing $listing, WC_Product $product, ?WC_Product $variation ): array {
		return array(
			'id'         => (int) ( $listing->emagProductId ?? $listing->wcVariationId ?? $listing->wcProductId ),
			'sale_price' => $this->resolvePrice( $product, $variation ),
			'stock'      => array(
				array(
					'warehouse_id' => self::WAREHOUSE_ID,
					'value'        => $this->resolveStockQuantity( $product, $variation ),
				),
			),
			'status'     => $this->resolveStatus( $product, $variation ),
		);
	}

	/**
	 * Resolve sale price, preferring variation.
	 *
	 * @param WC_Product      $product   Parent product.
	 * @param WC_Product|null $variation Optional variation.
	 *
	 * @return float
	 */
	private function resolvePrice( WC_Product $product, ?WC_Product $variation ): float {
		$source = $variation ?? $product;
		$price  = (float) $source->get_price();
		if ( $price <= 0 ) {
			$price = (float) $source->get_regular_price();
		}
		if ( function_exists( 'wc_get_price_excluding_tax' ) ) {
			$price = (float) wc_get_price_excluding_tax( $source, array( 'price' => $price ) );
		}
		return round( $price, 4 );
	}

	/**
	 * Resolve stock quantity, preferring variation.
	 *
	 * @param WC_Product      $product   Parent product.
	 * @param WC_Product|null $variation Optional variation.
	 *
	 * @return int
	 */
	private function resolveStockQuantity( WC_Product $product, ?WC_Product $variation ): int {
		if ( null !== $variation && $variation->get_manage_stock() ) {
			return max( 0, min( 65535, (int) $variation->get_stock_quantity() ) );
		}
		if ( $product->get_manage_stock() ) {
			return max( 0, min( 65535, (int) $product->get_stock_quantity() ) );
		}
		return 0;
	}

	/**
	 * Resolve offer status (1 active / 0 inactive) from meta or default 1.
	 *
	 * @param WC_Product      $product   Parent product.
	 * @param WC_Product|null $variation Optional variation.
	 *
	 * @return int
	 */
	private function resolveStatus( WC_Product $product, ?WC_Product $variation ): int {
		$source = null !== $variation ? $variation : $product;
		$raw    = $source->get_meta( '_emag_status' );
		if ( is_scalar( $raw ) && '' !== (string) $raw ) {
			return in_array( (int) $raw, array( 0, 1, 2 ), true ) ? (int) $raw : 0;
		}
		return 1;
	}

	/**
	 * Resolve the brand string, falling back to meta.
	 *
	 * @param CategoryMapping $mapping Mapping (unused for now, kept for future taxonomy resolver use).
	 * @param WC_Product      $product Parent product.
	 *
	 * @return string
	 */
	private function resolveBrand( CategoryMapping $mapping, WC_Product $product ): string {
		unset( $mapping );
		$brand = $product->get_meta( '_emag_brand' );
		return is_scalar( $brand ) ? (string) $brand : '';
	}

	/**
	 * Build the EAN list, tolerating multiple CSV entries in meta.
	 *
	 * @param Listing    $listing Listing context.
	 * @param WC_Product $source  Preferred source (variation or parent).
	 * @param WC_Product $product Parent fallback.
	 *
	 * @return list<string>
	 */
	private function resolveEans( Listing $listing, WC_Product $source, WC_Product $product ): array {
		$raw = $source->get_meta( '_emag_ean' );
		if ( ! is_scalar( $raw ) || '' === (string) $raw ) {
			$raw = $product->get_meta( '_emag_ean' );
		}
		if ( ! is_scalar( $raw ) || '' === (string) $raw ) {
			$raw = $listing->ean;
		}
		if ( null === $raw || '' === $raw ) {
			return array();
		}
		$parts = array_map( 'trim', explode( ',', (string) $raw ) );
		$out   = array();
		foreach ( $parts as $p ) {
			if ( '' !== $p ) {
				$out[] = $p;
			}
		}
		return $out;
	}

	/**
	 * Build the `family` block for grouped variations.
	 *
	 * @param CategoryMapping $mapping Mapping.
	 * @param Listing         $listing Listing being published.
	 *
	 * @return array<string, mixed>|null
	 */
	private function buildFamily( CategoryMapping $mapping, Listing $listing ): ?array {
		$family_type = $mapping->familyTypeId;
		if ( null === $family_type ) {
			return null;
		}
		return array(
			'id'             => $listing->wcProductId,
			'family_type_id' => $family_type,
			'name'           => 'family-' . $listing->wcProductId,
		);
	}

	/**
	 * Build the ordered list of image URLs.
	 *
	 * @param WC_Product      $product   Parent product.
	 * @param WC_Product|null $variation Optional variation.
	 *
	 * @return list<array<string, mixed>>
	 */
	private function buildImages( WC_Product $product, ?WC_Product $variation ): array {
		$ids = array();
		if ( null !== $variation ) {
			$variation_id = $variation->get_image_id();
			if ( $variation_id > 0 ) {
				$ids[] = $variation_id;
			}
		}
		$parent_id = $product->get_image_id();
		if ( $parent_id > 0 && ! in_array( $parent_id, $ids, true ) ) {
			$ids[] = $parent_id;
		}
		foreach ( $product->get_gallery_image_ids() as $gid ) {
			$gid_int = (int) $gid;
			if ( $gid_int > 0 && ! in_array( $gid_int, $ids, true ) ) {
				$ids[] = $gid_int;
			}
		}

		$out = array();
		foreach ( $ids as $image_id ) {
			$url = wp_get_attachment_url( (int) $image_id );
			if ( ! is_string( $url ) || '' === $url ) {
				continue;
			}
			$out[] = array(
				'display_type' => empty( $out ) ? 1 : 2,
				'url'          => $url,
			);
		}
		return $out;
	}

	/**
	 * Pick the first non-empty string from a list.
	 *
	 * @param string ...$values Candidate values.
	 *
	 * @return string
	 */
	private function firstNonEmpty( string ...$values ): string {
		foreach ( $values as $v ) {
			if ( '' !== $v ) {
				return $v;
			}
		}
		return '';
	}

	/**
	 * Coerce to a float if parseable, else null.
	 *
	 * @param mixed $raw Value.
	 *
	 * @return float|null
	 */
	private function floatOrNull( mixed $raw ): ?float {
		if ( ! is_scalar( $raw ) || '' === (string) $raw ) {
			return null;
		}
		return round( (float) $raw, 4 );
	}

	/**
	 * Read a scalar meta value as a string (empty when missing).
	 *
	 * @param WC_Product $p   Product or variation.
	 * @param string     $key Meta key.
	 *
	 * @return string
	 */
	private function metaString( WC_Product $p, string $key ): string {
		$raw = $p->get_meta( $key );
		return is_scalar( $raw ) ? (string) $raw : '';
	}

	/**
	 * Read a scalar meta value as an int (0 when missing).
	 *
	 * @param WC_Product $p   Product or variation.
	 * @param string     $key Meta key.
	 *
	 * @return int
	 */
	private function metaInt( WC_Product $p, string $key ): int {
		$raw = $p->get_meta( $key );
		return is_scalar( $raw ) ? (int) $raw : 0;
	}
}
