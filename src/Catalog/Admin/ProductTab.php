<?php
/**
 * Adds an "eMAG" tab to the WC product editor.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Catalog\Admin;

use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Admin\Capabilities;
use AppForge\EmagWooCommerce\Catalog\Listing;
use AppForge\EmagWooCommerce\Catalog\ListingRepository;

/**
 * Renders per-account listing status inside a custom tab on the
 * WooCommerce product data metabox.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties.
 */
final class ProductTab {

	/**
	 * Panel id used by the tab and panel hooks.
	 *
	 * @var string
	 */
	private const PANEL_ID = 'emag_product_data';

	/**
	 * Construct the tab.
	 *
	 * @param ListingRepository $listings Listings repository.
	 * @param AccountRepository $accounts Accounts repository.
	 */
	public function __construct(
		private readonly ListingRepository $listings,
		private readonly AccountRepository $accounts,
	) {
	}

	/**
	 * Add the tab to the WC product data metabox.
	 *
	 * @param array<string, array<string, mixed>> $tabs Existing tabs.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function addTab( array $tabs ): array {
		if ( ! current_user_can( Capabilities::CAP ) ) {
			return $tabs;
		}
		$tabs['emag'] = array(
			'label'    => __( 'eMAG', 'emag-marketplace-woocommerce' ),
			'target'   => self::PANEL_ID,
			'class'    => array( 'show_if_simple', 'show_if_variable' ),
			'priority' => 95,
		);
		return $tabs;
	}

	/**
	 * Render the tab panel on the product data metabox.
	 *
	 * @return void
	 */
	public function renderPanel(): void {
		global $post;
		if ( ! current_user_can( Capabilities::CAP ) ) {
			return;
		}

		$product_id = 0;
		if ( is_object( $post ) && isset( $post->ID ) ) {
			$id_raw     = $post->ID;
			$product_id = is_scalar( $id_raw ) ? (int) $id_raw : 0;
		}

		echo '<div id="' . esc_attr( self::PANEL_ID ) . '" class="panel woocommerce_options_panel">';
		echo '<div class="options_group">';
		wp_nonce_field( 'emag_wc_offer', 'emag_wc_offer_nonce' );
		foreach ( self::fields() as $key => $label ) {
			woocommerce_wp_text_input(
				array(
					'id'    => $key,
					'label' => $label,
				)
			);
		}
		echo '<h4 style="padding:0 12px">' . esc_html__( 'eMAG listing status', 'emag-marketplace-woocommerce' ) . '</h4>';
		echo '<table class="widefat striped" style="margin:0 12px 12px">';
		echo '<thead><tr>';
		echo '<th>' . esc_html__( 'Account', 'emag-marketplace-woocommerce' ) . '</th>';
		echo '<th>' . esc_html__( 'Sync status', 'emag-marketplace-woocommerce' ) . '</th>';
		echo '<th>' . esc_html__( 'Validation', 'emag-marketplace-woocommerce' ) . '</th>';
		echo '<th>' . esc_html__( 'Last error', 'emag-marketplace-woocommerce' ) . '</th>';
		echo '<th>' . esc_html__( 'Last synced', 'emag-marketplace-woocommerce' ) . '</th>';
		echo '<th>' . esc_html__( 'Actions', 'emag-marketplace-woocommerce' ) . '</th>';
		echo '</tr></thead><tbody>';

		foreach ( $this->accounts->allActive() as $account ) {
			$account_id = $account->id;
			if ( null === $account_id ) {
				continue;
			}
			$listing = $product_id > 0
				? $this->listings->findByWcProduct( $account_id, $product_id, null )
				: null;

			echo '<tr>';
			echo '<td>' . esc_html( $account->name ) . '</td>';
			echo '<td>' . esc_html( null !== $listing ? $listing->syncStatus->value : '—' ) . '</td>';
			echo '<td>' . esc_html( $this->validationLabel( $listing ) ) . '</td>';
			echo '<td>' . esc_html( null !== $listing && null !== $listing->lastError ? $listing->lastError : '' ) . '</td>';
			echo '<td>' . esc_html( $this->lastSyncedLabel( $listing ) ) . '</td>';
			echo '<td>' . $this->renderActionButton( $listing ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Output is pre-escaped by renderActionButton().
			echo '</tr>';
		}

		echo '</tbody></table>';
		echo '</div>';
		echo '</div>';
	}

	/**
	 * Validation-status label for a listing.
	 *
	 * @param Listing|null $listing Listing.
	 *
	 * @return string
	 */
	private function validationLabel( ?Listing $listing ): string {
		if ( null === $listing || null === $listing->validationStatus ) {
			return '—';
		}
		return $listing->validationStatus->label();
	}

	/**
	 * Last-synced label for a listing.
	 *
	 * @param Listing|null $listing Listing.
	 *
	 * @return string
	 */
	private function lastSyncedLabel( ?Listing $listing ): string {
		if ( null === $listing || null === $listing->lastSyncedAt ) {
			return '—';
		}
		return $listing->lastSyncedAt->format( 'Y-m-d H:i' );
	}

	/**
	 * Render the force-sync action button, returning a safe HTML string.
	 *
	 * @param Listing|null $listing Listing.
	 *
	 * @return string
	 */
	private function renderActionButton( ?Listing $listing ): string {
		if ( null === $listing || null === $listing->id ) {
			return '—';
		}
		$url = wp_nonce_url(
			add_query_arg(
				array(
					'action'     => ListingsPage::ACTION_FORCE_RESYNC,
					'listing_id' => $listing->id,
				),
				admin_url( 'admin-post.php' )
			),
			ListingsPage::ACTION_FORCE_RESYNC
		);
		return sprintf(
			'<a href="%s" class="button button-secondary">%s</a>',
			esc_url( $url ),
			esc_html__( 'Force sync', 'emag-marketplace-woocommerce' )
		);
	}

	/**
	 * Editable product-level offer defaults.
	 *
	 * @return array<string,string>
	 */
	private static function fields(): array {
		return array(
			'_emag_brand'             => __( 'Brand', 'emag-marketplace-woocommerce' ),
			'_emag_part_number'       => __( 'Part number (defaults to SKU)', 'emag-marketplace-woocommerce' ),
			'_emag_ean'               => __( 'Barcodes (comma separated)', 'emag-marketplace-woocommerce' ),
			'_emag_warranty'          => __( 'Warranty in months', 'emag-marketplace-woocommerce' ),
			'_emag_min_sale_price'    => __( 'Minimum price excluding VAT', 'emag-marketplace-woocommerce' ),
			'_emag_max_sale_price'    => __( 'Maximum price excluding VAT', 'emag-marketplace-woocommerce' ),
			'_emag_recommended_price' => __( 'Recommended price excluding VAT', 'emag-marketplace-woocommerce' ),
		);
	}

	/**
	 * Store product data during WooCommerce's authenticated edit operation.
	 *
	 * @param \WC_Product $product Product being saved.
	 * @return void
	 */
	public static function save( \WC_Product $product ): void {
		if ( ! current_user_can( Capabilities::CAP ) || ! current_user_can( 'edit_post', $product->get_id() )
			|| ! isset( $_POST['emag_wc_offer_nonce'] ) || ! is_string( $_POST['emag_wc_offer_nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['emag_wc_offer_nonce'] ) ), 'emag_wc_offer' ) ) {
			return;
		}
		foreach ( array_keys( self::fields() ) as $key ) {
			if ( ! isset( $_POST[ $key ] ) || ! is_string( $_POST[ $key ] ) ) {
				continue;
			}
			$value = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
			if ( str_ends_with( $key, '_price' ) && '' !== $value ) {
				$value = wc_format_decimal( $value, 4 );
			}
			if ( '_emag_warranty' === $key && '' !== $value ) {
				$value = (string) min( 255, max( 0, (int) $value ) );
			}
			$product->update_meta_data( $key, $value );
		}
	}
}
