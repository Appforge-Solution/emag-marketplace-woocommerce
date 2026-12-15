<?php
/**
 * Smart Deals column for the listings admin list-table.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Campaigns\Admin;

use AppForge\EmagWooCommerce\Campaigns\SmartDealsService;

/**
 * Adds a "Smart Deals" column to the listings list-table showing
 * badge eligibility + target price for each listing.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties.
 */
final class SmartDealsColumn {

	public const COLUMN_ID = 'emag_smart_deals';

	/**
	 * Construct the column.
	 *
	 * @param SmartDealsService $service Smart deals service.
	 */
	public function __construct(
		private readonly SmartDealsService $service,
	) {
	}

	/**
	 * Hook the filters on the listings list-table.
	 *
	 * @return void
	 */
	public function register(): void {
		add_filter( 'emag_wc_listings_columns', array( $this, 'appendColumn' ) ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores -- Namespaced plugin hook.
		add_filter( 'emag_wc_listings_column_content', array( $this, 'renderColumn' ), 10, 3 ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores -- Namespaced plugin hook.
	}

	/**
	 * Append the Smart Deals column to the columns array.
	 *
	 * @param mixed $columns Current column map (string-indexed).
	 *
	 * @return array<string, string>
	 */
	public function appendColumn( mixed $columns ): array {
		$columns = is_array( $columns ) ? $columns : array();
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint.
		/** @var array<string, string> $columns */
		$columns[ self::COLUMN_ID ] = __( 'Smart Deals', 'emag-marketplace-woocommerce' );
		return $columns;
	}

	/**
	 * Render the column content for a given listing row.
	 *
	 * @param mixed $fallback    Default content pre-computed by the list table.
	 * @param mixed $column_name Column identifier.
	 * @param mixed $item        Row data array.
	 *
	 * @return string
	 */
	public function renderColumn( mixed $fallback, mixed $column_name, mixed $item ): string {
		$fallback = is_string( $fallback ) ? $fallback : '';
		if ( self::COLUMN_ID !== $column_name ) {
			return $fallback;
		}
		if ( ! is_array( $item ) ) {
			return $fallback;
		}
		$id_raw = $item['id'] ?? 0;
		$id     = is_scalar( $id_raw ) ? (int) $id_raw : 0;
		if ( 0 === $id ) {
			return '—';
		}

		$row = $this->service->forListing( $id );
		if ( null === $row ) {
			return '—';
		}
		$eligible = isset( $row['eligible'] ) && (bool) $row['eligible'];
		$target   = isset( $row['target_price'] ) && is_scalar( $row['target_price'] ) ? (string) $row['target_price'] : '';
		$badge    = $eligible
			? '<span class="emag-smart-deals-badge eligible">' . esc_html__( 'Eligible', 'emag-marketplace-woocommerce' ) . '</span>'
			: '<span class="emag-smart-deals-badge ineligible">' . esc_html__( 'Not eligible', 'emag-marketplace-woocommerce' ) . '</span>';
		return $badge . ' ' . esc_html( $target );
	}
}
