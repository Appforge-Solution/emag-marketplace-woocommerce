<?php
/**
 * Builds eMAG shipping Package DTOs from WooCommerce orders.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Shipping;

use WC_Order;
use WC_Order_Item;
use WC_Product;

/**
 * Composes a Package from a WC_Order's line items: sums weights,
 * picks max of line-item dimensions, and chooses parcel/envelope
 * via a lightweight heuristic.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Uses WooCommerce accessors that follow snake_case by convention.
 */
class PackageService {

	/**
	 * Threshold below which we classify as envelope (kg).
	 */
	private const ENVELOPE_MAX_KG = 0.5;

	/**
	 * Build a Package DTO for a WC order.
	 *
	 * @param WC_Order $order Order to inspect.
	 *
	 * @return Package
	 */
	public function buildForOrder( WC_Order $order ): Package {
		$weight     = 0.0;
		$max_length = 0.0;
		$max_width  = 0.0;
		$max_height = 0.0;
		$names      = array();

		foreach ( $order->get_items() as $item ) {
			if ( ! $item instanceof WC_Order_Item ) {
				continue;
			}
			$product = null;
			if ( method_exists( $item, 'get_product' ) ) {
				$product = $item->get_product();
			}
			if ( ! $product instanceof WC_Product ) {
				continue;
			}

			$qty = method_exists( $item, 'get_quantity' ) ? (int) $item->get_quantity() : 1;

			if ( method_exists( $product, 'get_weight' ) ) {
				$w       = (float) $product->get_weight();
				$weight += $w * max( 1, $qty );
			}
			if ( method_exists( $product, 'get_length' ) ) {
				$max_length = max( $max_length, (float) $product->get_length() );
			}
			if ( method_exists( $product, 'get_width' ) ) {
				$max_width = max( $max_width, (float) $product->get_width() );
			}
			if ( method_exists( $product, 'get_height' ) ) {
				$max_height = max( $max_height, (float) $product->get_height() );
			}
			if ( method_exists( $product, 'get_name' ) ) {
				$names[] = (string) $product->get_name();
			}
		}

		if ( function_exists( 'wc_get_weight' ) && function_exists( 'wc_get_dimension' ) ) {
			$weight     = (float) wc_get_weight( $weight, 'kg' );
			$max_height = (float) wc_get_dimension( $max_height, 'cm' );
			$max_length = (float) wc_get_dimension( $max_length, 'cm' );
			$max_width  = (float) wc_get_dimension( $max_width, 'cm' );
		}
		$type = $weight > 0 && $weight < self::ENVELOPE_MAX_KG && $max_height <= 3.0
			? Package::TYPE_ENVELOPE
			: Package::TYPE_PARCEL;

		return new Package(
			null,
			$type,
			$weight,
			$max_length,
			$max_width,
			$max_height,
			implode( ', ', array_slice( $names, 0, 5 ) )
		);
	}
}
