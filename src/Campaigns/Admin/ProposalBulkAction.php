<?php
/**
 * Admin bulk action that proposes a set of listings into a campaign.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Campaigns\Admin;

use AppForge\EmagWooCommerce\Admin\Capabilities;
use AppForge\EmagWooCommerce\Campaigns\CampaignProposalService;
use AppForge\EmagWooCommerce\Catalog\Admin\ListingsPage;
use AppForge\EmagWooCommerce\Support\LoggerInterface;

/**
 * Handles the "Propose to campaign" bulk action submitted from the
 * Listings list-table.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties.
 */
final class ProposalBulkAction {

	public const ACTION = 'emag_propose_listings_to_campaign';

	/**
	 * Construct the action.
	 *
	 * @param CampaignProposalService $service Campaign proposal service.
	 * @param LoggerInterface         $logger  Logger.
	 */
	public function __construct(
		private readonly CampaignProposalService $service,
		private readonly LoggerInterface $logger,
	) {
	}

	/**
	 * Handle the bulk-action submission from the Listings page.
	 *
	 * Expects POST parameters:
	 *   - listing_ids[]: int ids
	 *   - campaign_id:   int
	 *   - sale_price:    decimal string
	 *
	 * @return void
	 */
	public function handle(): void {
		if ( ! current_user_can( Capabilities::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to perform this action.', 'emag-marketplace-woocommerce' ) );
		}
		check_admin_referer( self::ACTION );

		$ids = array();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
		if ( isset( $_POST['listing_ids'] ) && is_array( $_POST['listing_ids'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
			foreach ( wp_parse_id_list( wp_unslash( $_POST['listing_ids'] ) ) as $raw ) {
				if ( is_scalar( $raw ) ) {
					$int = (int) $raw;
					if ( $int > 0 ) {
						$ids[] = $int;
					}
				}
			}
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
		$stock       = isset( $_POST['stock'] ) && is_string( $_POST['stock'] ) ? sanitize_text_field( wp_unslash( $_POST['stock'] ) ) : '';
		$campaign_id = isset( $_POST['campaign_id'] ) && is_scalar( $_POST['campaign_id'] ) ? (int) sanitize_text_field( wp_unslash( (string) $_POST['campaign_id'] ) ) : 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
		$sale_price_raw = isset( $_POST['sale_price'] ) && is_scalar( $_POST['sale_price'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['sale_price'] ) ) : '';
		$sale_price     = '' !== $sale_price_raw ? (float) str_replace( ',', '.', $sale_price_raw ) : 0.0;

		$ok     = 0;
		$failed = 0;
		foreach ( $ids as $listing_id ) {
			if ( ! ctype_digit( $stock ) || (int) $stock > 255 || $campaign_id <= 0 || $campaign_id > 16777215 || $sale_price <= 0.0 ) {
				++$failed;
				continue;
			}
			try {
				$this->service->propose( $listing_id, $campaign_id, $sale_price, (int) $stock );
				++$ok;
			} catch ( \Throwable $e ) {
				++$failed;
				$this->logger->error(
					'ProposalBulkAction: propose failed',
					array(
						'listing_id' => $listing_id,
						'error'      => $e->getMessage(),
					)
				);
			}
		}

		$url = add_query_arg(
			array(
				'page'             => ListingsPage::SLUG,
				'campaign_success' => $ok,
				'campaign_failed'  => $failed,
			),
			admin_url( 'admin.php' )
		);
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Render the confirmation form for the bulk action, when the list
	 * table submits `emag_propose_campaign` with a list of listing ids.
	 *
	 * @param array $ids Listing ids.
	 * @phpstan-param list<int> $ids
	 *
	 * @return void
	 */
	public function renderConfirmationForm( array $ids ): void {
		if ( ! current_user_can( Capabilities::CAP ) ) {
			return;
		}
		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'Propose listings to campaign', 'emag-marketplace-woocommerce' ) . '</h1>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '" />';
		wp_nonce_field( self::ACTION );
		foreach ( $ids as $id ) {
			echo '<input type="hidden" name="listing_ids[]" value="' . esc_attr( (string) $id ) . '" />';
		}
		echo '<table class="form-table">';
		echo '<tr><th><label for="emag-campaign-id">' . esc_html__( 'Campaign id', 'emag-marketplace-woocommerce' ) . '</label></th>';
		echo '<td><input type="number" id="emag-campaign-id" name="campaign_id" required min="1" /></td></tr>';
		echo '<tr><th><label for="emag-stock">' . esc_html__( 'Campaign stock', 'emag-marketplace-woocommerce' ) . '</label></th>';
		echo '<td><input type="number" id="emag-stock" name="stock" min="0" max="255" required /></td></tr>';
		echo '<tr><th><label for="emag-sale-price">' . esc_html__( 'Sale price', 'emag-marketplace-woocommerce' ) . '</label></th>';
		echo '<td><input type="text" id="emag-sale-price" name="sale_price" required /></td></tr>';
		echo '</table>';
		echo '<p><button type="submit" class="button button-primary">' . esc_html__( 'Propose', 'emag-marketplace-woocommerce' ) . '</button></p>';
		echo '</form>';
		echo '</div>';
	}
}
