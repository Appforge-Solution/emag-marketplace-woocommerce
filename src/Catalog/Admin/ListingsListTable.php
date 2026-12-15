<?php
/**
 * WP_List_Table implementation for the Listings admin screen.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Catalog\Admin;

use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Catalog\Listing;
use AppForge\EmagWooCommerce\Catalog\ListingRepository;
use AppForge\EmagWooCommerce\Enums\SyncStatus;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Renders the catalog listings admin page.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties.
 */
final class ListingsListTable extends \WP_List_Table {

	/**
	 * Listings repository used to fetch rows.
	 *
	 * @var ListingRepository
	 */
	private ListingRepository $listings;

	/**
	 * Accounts repository used to label rows.
	 *
	 * @var AccountRepository
	 */
	private AccountRepository $accounts;

	/**
	 * Optional account filter.
	 *
	 * @var int|null
	 */
	private ?int $filter_account_id = null;

	/**
	 * Optional sync-status filter.
	 *
	 * @var SyncStatus|null
	 */
	private ?SyncStatus $filter_status = null;

	/**
	 * Construct the list table.
	 *
	 * @param ListingRepository $listings Listings repository.
	 * @param AccountRepository $accounts Accounts repository.
	 */
	public function __construct( ListingRepository $listings, AccountRepository $accounts ) {
		parent::__construct(
			array(
				'singular' => 'emag-listing',
				'plural'   => 'emag-listings',
				'ajax'     => false,
			)
		);
		$this->listings = $listings;
		$this->accounts = $accounts;
	}

	/**
	 * Set filter criteria.
	 *
	 * @param int|null        $account_id Account id filter.
	 * @param SyncStatus|null $status     Status filter.
	 *
	 * @return void
	 */
	public function setFilters( ?int $account_id, ?SyncStatus $status ): void {
		$this->filter_account_id = $account_id;
		$this->filter_status     = $status;
	}

	/**
	 * Declare the columns.
	 *
	 * @return array<string, string>
	 */
	public function get_columns(): array {
		$columns = array(
			'cb'                => '<input type="checkbox" />',
			'name'              => __( 'Product', 'emag-marketplace-woocommerce' ),
			'account'           => __( 'Account', 'emag-marketplace-woocommerce' ),
			'variation'         => __( 'Variation', 'emag-marketplace-woocommerce' ),
			'emag_product_id'   => __( 'eMAG product', 'emag-marketplace-woocommerce' ),
			'sync_status'       => __( 'Sync status', 'emag-marketplace-woocommerce' ),
			'validation_status' => __( 'Validation', 'emag-marketplace-woocommerce' ),
			'last_error'        => __( 'Last error', 'emag-marketplace-woocommerce' ),
			'last_synced_at'    => __( 'Last synced', 'emag-marketplace-woocommerce' ),
		);
		/** @var array<string, string> $filtered */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint.
		$filtered = apply_filters( 'emag_wc_listings_columns', $columns ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores -- Namespaced plugin hook.
		return is_array( $filtered ) ? $filtered : $columns;
	}

	/**
	 * Expose bulk actions on the list table.
	 *
	 * @return array<string, string>
	 */
	public function get_bulk_actions(): array { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.MethodNameInvalid
		$actions = array(
			ListingsPage::ACTION_FORCE_RESYNC_BULK => __( 'Force resync', 'emag-marketplace-woocommerce' ),
			'emag_propose_campaign'                => __( 'Propose to campaign', 'emag-marketplace-woocommerce' ),
		);
		/** @var array<string, string> $filtered */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint.
		$filtered = apply_filters( 'emag_wc_listings_bulk_actions', $actions ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores -- Namespaced plugin hook.
		return is_array( $filtered ) ? $filtered : $actions;
	}

	/**
	 * Avoid the default action inputs conflicting with admin-post routing.
	 *
	 * @param string $which Position in table.
	 * @return void
	 */
	protected function bulk_actions( $which = '' ): void { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.MethodNameInvalid -- Core signature.
		if ( 'top' !== $which ) {
			return;
		}
		echo '<select name="emag_wc_bulk" aria-label="' . esc_attr__( 'Bulk action', 'emag-marketplace-woocommerce' ) . '">';
		foreach ( $this->get_bulk_actions() as $key => $label ) {
			echo '<option value="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</option>';
		}
		echo '</select><button class="button" type="submit">' . esc_html__( 'Apply', 'emag-marketplace-woocommerce' ) . '</button>';
	}

	/**
	 * Load rows from the repository.
	 *
	 * @return void
	 */
	public function prepare_items(): void {
		$this->_column_headers = array( $this->get_columns(), array(), array() );

		$candidates = array();
		$accounts   = $this->accounts->all();
		foreach ( $accounts as $account ) {
			$account_id = $account->id;
			if ( null === $account_id ) {
				continue;
			}
			if ( null !== $this->filter_account_id && $this->filter_account_id !== $account_id ) {
				continue;
			}
			foreach ( $this->listings->allByAccount( $account_id ) as $listing ) {
				if ( null !== $this->filter_status && $listing->syncStatus !== $this->filter_status ) {
					continue;
				}
				$candidates[] = array(
					'listing' => $listing,
					'account' => $account,
				);
			}
		}

		$items = array();
		foreach ( $candidates as $pair ) {
			/** @var Listing $listing */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
			$listing = $pair['listing'];
			/** @var \AppForge\EmagWooCommerce\Accounts\Account $account */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
			$account = $pair['account'];

			$product_title = '';
			$product       = wc_get_product( $listing->wcProductId );
			if ( $product instanceof \WC_Product ) {
				$product_title = $product->get_name();
			}

			$variation_title = '—';
			if ( null !== $listing->wcVariationId ) {
				$variation       = wc_get_product( $listing->wcVariationId );
				$variation_title = $variation instanceof \WC_Product ? $variation->get_name() : (string) $listing->wcVariationId;
			}

			$items[] = array(
				'id'                => $listing->id,
				'name'              => $product_title,
				'account'           => $account->name,
				'variation'         => $variation_title,
				'emag_product_id'   => $listing->emagProductId ?? '—',
				'sync_status'       => $listing->syncStatus,
				'validation_status' => null !== $listing->validationStatus ? $listing->validationStatus->label() : '—',
				'last_error'        => null !== $listing->lastError ? $this->truncate( $listing->lastError, 80 ) : '',
				'last_synced_at'    => null !== $listing->lastSyncedAt ? $listing->lastSyncedAt->format( 'Y-m-d H:i' ) : '—',
			);
		}

		$this->items = $items;
	}

	/**
	 * Render the checkbox column.
	 *
	 * @param array<string, mixed> $item Row data.
	 *
	 * @return string
	 */
	public function column_cb( $item ): string { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.MethodNameInvalid
		$id_raw = is_array( $item ) ? ( $item['id'] ?? 0 ) : 0;
		$id     = is_scalar( $id_raw ) ? (int) $id_raw : 0;
		return sprintf(
			'<input type="checkbox" name="listing_ids[]" value="%d" />',
			$id
		);
	}

	/**
	 * Default column renderer.
	 *
	 * @param array<string, mixed> $item        Row data.
	 * @param string               $column_name Column identifier.
	 *
	 * @return string
	 */
	public function column_default( $item, $column_name ): string { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.MethodNameInvalid
		if ( ! is_array( $item ) ) {
			return '';
		}
		$value = $item[ $column_name ] ?? '';
		if ( $value instanceof SyncStatus ) {
			return sprintf(
				'<span class="emag-status emag-status-%s">%s</span>',
				esc_attr( $value->value ),
				esc_html( ucfirst( $value->value ) )
			);
		}
		$default = esc_html( is_scalar( $value ) ? (string) $value : '' );
		/** @var string $filtered */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint.
		$filtered = apply_filters( 'emag_wc_listings_column_content', $default, $column_name, $item ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores -- Namespaced plugin hook.
		return is_string( $filtered ) ? $filtered : $default;
	}

	/**
	 * Renderer for the "name" column including row actions.
	 *
	 * @param array<string, mixed> $item Row data.
	 *
	 * @return string
	 */
	public function column_name( array $item ): string { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.MethodNameInvalid
		$id_raw = $item['id'] ?? 0;
		$id     = is_scalar( $id_raw ) ? (int) $id_raw : 0;

		$force_url = wp_nonce_url(
			add_query_arg(
				array(
					'action'     => ListingsPage::ACTION_FORCE_RESYNC,
					'listing_id' => $id,
				),
				admin_url( 'admin-post.php' )
			),
			ListingsPage::ACTION_FORCE_RESYNC
		);
		$clear_url = wp_nonce_url(
			add_query_arg(
				array(
					'action'     => ListingsPage::ACTION_CLEAR_ERROR,
					'listing_id' => $id,
				),
				admin_url( 'admin-post.php' )
			),
			ListingsPage::ACTION_CLEAR_ERROR
		);

		$actions = array(
			'resync' => sprintf(
				'<a href="%s">%s</a>',
				esc_url( $force_url ),
				esc_html__( 'Force resync', 'emag-marketplace-woocommerce' )
			),
			'clear'  => sprintf(
				'<a href="%s">%s</a>',
				esc_url( $clear_url ),
				esc_html__( 'Clear error', 'emag-marketplace-woocommerce' )
			),
		);

		$name = isset( $item['name'] ) && is_scalar( $item['name'] ) ? (string) $item['name'] : '';
		return sprintf(
			'<strong>%s</strong>%s',
			esc_html( '' !== $name ? $name : '#' . $id ),
			$this->row_actions( $actions )
		);
	}

	/**
	 * Truncate a string to the given length, appending ellipsis.
	 *
	 * @param string $value  Value to truncate.
	 * @param int    $length Max length.
	 *
	 * @return string
	 */
	private function truncate( string $value, int $length ): string {
		if ( strlen( $value ) <= $length ) {
			return $value;
		}
		return substr( $value, 0, $length - 1 ) . '…';
	}
}
