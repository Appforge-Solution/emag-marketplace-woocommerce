<?php
/**
 * Admin submenu for viewing and acting on eMAG listings.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Catalog\Admin;

use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Admin\Capabilities;
use AppForge\EmagWooCommerce\Admin\Menu;
use AppForge\EmagWooCommerce\Catalog\Hooks\ProductChangeListener;
use AppForge\EmagWooCommerce\Catalog\ListingRepository;
use AppForge\EmagWooCommerce\Enums\SyncStatus;

/**
 * Lists all eMAG listings across accounts and exposes resync / clear
 * actions.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties.
 */
final class ListingsPage {

	/**
	 * Submenu slug.
	 *
	 * @var string
	 */
	public const SLUG = 'emag-marketplace-listings';

	/**
	 * Admin-post action: force-resync a single listing.
	 *
	 * @var string
	 */
	public const ACTION_FORCE_RESYNC = 'emag_force_resync_listing';

	/**
	 * Admin-post action: force-resync listings in bulk.
	 *
	 * @var string
	 */
	public const ACTION_FORCE_RESYNC_BULK = 'emag_force_resync_listings_bulk';

	/**
	 * Admin-post action: clear a listing's last_error.
	 *
	 * @var string
	 */
	public const ACTION_CLEAR_ERROR = 'emag_clear_listing_error';

	/**
	 * Construct the page.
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
	 * Register the submenu.
	 *
	 * @return void
	 */
	public function register(): void {
		add_submenu_page(
			Menu::SLUG,
			__( 'Listings', 'emag-marketplace-woocommerce' ),
			__( 'Listings', 'emag-marketplace-woocommerce' ),
			Capabilities::CAP,
			self::SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * Render the page.
	 *
	 * @return void
	 */
	public function render(): void {
		if ( ! current_user_can( Capabilities::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'emag-marketplace-woocommerce' ) );
		}

		$account_filter = null;
		$status_filter  = null;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filters.
		if ( isset( $_GET['account_id'] ) && is_scalar( $_GET['account_id'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filters.
			$raw = sanitize_text_field( wp_unslash( (string) $_GET['account_id'] ) );
			if ( '' !== $raw ) {
				$account_filter = (int) $raw;
			}
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filters.
		if ( isset( $_GET['sync_status'] ) && is_scalar( $_GET['sync_status'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filters.
			$raw           = sanitize_text_field( wp_unslash( (string) $_GET['sync_status'] ) );
			$status_filter = SyncStatus::tryFrom( $raw );
		}

		$table = new ListingsListTable( $this->listings, $this->accounts );
		$table->setFilters( $account_filter, $status_filter );
		$table->prepare_items();

		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'eMAG Listings', 'emag-marketplace-woocommerce' ) . '</h1>';
		$this->renderFilters( $account_filter, $status_filter );
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( self::ACTION_FORCE_RESYNC_BULK, 'emag_wc_bulk_nonce' );
		echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION_FORCE_RESYNC_BULK ) . '" />';
		$table->display();
		echo '</form>';
		echo '</div>';
	}

	/**
	 * Render filter controls.
	 *
	 * @param int|null        $account_id Current account filter.
	 * @param SyncStatus|null $status     Current status filter.
	 *
	 * @return void
	 */
	private function renderFilters( ?int $account_id, ?SyncStatus $status ): void {
		echo '<form method="get" style="margin-bottom:1em">';
		echo '<input type="hidden" name="page" value="' . esc_attr( self::SLUG ) . '" />';

		echo '<label for="emag-account-filter">' . esc_html__( 'Account', 'emag-marketplace-woocommerce' ) . '</label> ';
		echo '<select id="emag-account-filter" name="account_id">';
		echo '<option value="">' . esc_html__( 'All', 'emag-marketplace-woocommerce' ) . '</option>';
		foreach ( $this->accounts->all() as $account ) {
			$id       = $account->id;
			$selected = ( null !== $id && $account_id === $id ) ? ' selected' : '';
			echo '<option value="' . esc_attr( (string) $id ) . '"' . esc_attr( $selected ) . '>'
				. esc_html( $account->name ) . '</option>';
		}
		echo '</select> ';

		echo '<label for="emag-status-filter">' . esc_html__( 'Status', 'emag-marketplace-woocommerce' ) . '</label> ';
		echo '<select id="emag-status-filter" name="sync_status">';
		echo '<option value="">' . esc_html__( 'All', 'emag-marketplace-woocommerce' ) . '</option>';
		foreach ( SyncStatus::cases() as $case ) {
			$selected = ( $status === $case ) ? ' selected' : '';
			echo '<option value="' . esc_attr( $case->value ) . '"' . esc_attr( $selected ) . '>'
				. esc_html( ucfirst( $case->value ) ) . '</option>';
		}
		echo '</select> ';

		echo '<button type="submit" class="button">' . esc_html__( 'Filter', 'emag-marketplace-woocommerce' ) . '</button>';
		echo '</form>';
	}

	/**
	 * Handle a single force-resync request.
	 *
	 * @return void
	 */
	public function handleForceResync(): void {
		if ( ! current_user_can( Capabilities::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'emag-marketplace-woocommerce' ) );
		}
		check_admin_referer( self::ACTION_FORCE_RESYNC );

		$id = $this->requestInt( 'listing_id' );
		if ( $id > 0 ) {
			$this->enqueuePublish( $id );
		}
		$this->redirectBack( 'resync_queued' );
	}

	/**
	 * Handle a bulk force-resync request.
	 *
	 * @return void
	 */
	public function handleBulkForceResync(): void {
		if ( ! current_user_can( Capabilities::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'emag-marketplace-woocommerce' ) );
		}
		check_admin_referer( self::ACTION_FORCE_RESYNC_BULK, 'emag_wc_bulk_nonce' );

		$ids = array();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Already verified above.
		if ( isset( $_POST['listing_ids'] ) && is_array( $_POST['listing_ids'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Already verified above.
			foreach ( wp_parse_id_list( wp_unslash( $_POST['listing_ids'] ) ) as $raw ) {
				if ( is_scalar( $raw ) ) {
					$int = (int) $raw;
					if ( $int > 0 ) {
						$ids[] = $int;
					}
				}
			}
		}

		if ( isset( $_POST['emag_wc_bulk'] ) && is_string( $_POST['emag_wc_bulk'] ) && 'emag_propose_campaign' === sanitize_key( wp_unslash( $_POST['emag_wc_bulk'] ) ) ) {
			do_action( 'emag_wc_campaign_confirmation', $ids );
			return;
		}
		foreach ( $ids as $id ) {
			$this->enqueuePublish( $id );
		}
		$this->redirectBack( 'resync_queued' );
	}

	/**
	 * Handle the "clear error" action.
	 *
	 * @return void
	 */
	public function handleClearError(): void {
		if ( ! current_user_can( Capabilities::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'emag-marketplace-woocommerce' ) );
		}
		check_admin_referer( self::ACTION_CLEAR_ERROR );

		$id = $this->requestInt( 'listing_id' );
		if ( $id > 0 ) {
			$listing = $this->listings->find( $id );
			if ( null !== $listing ) {
				$this->listings->update( $listing->withSyncStatus( SyncStatus::Pending ) );
			}
		}
		$this->redirectBack( 'error_cleared' );
	}

	/**
	 * Enqueue a publish action for the given listing.
	 *
	 * @param int $listing_id Listing id.
	 *
	 * @return void
	 */
	private function enqueuePublish( int $listing_id ): void {
		$listing = $this->listings->find( $listing_id );
		if ( null !== $listing ) {
			$this->listings->update( $listing->withSyncStatus( SyncStatus::Pending ) );
		}
		if ( function_exists( 'as_enqueue_async_action' ) ) {
			as_enqueue_async_action(
				ProductChangeListener::HOOK_PUBLISH,
				array( $listing_id ),
				ProductChangeListener::GROUP
			);
		}
	}

	/**
	 * Read an int value from GET or POST.
	 *
	 * @param string $key Key.
	 *
	 * @return int
	 */
	private function requestInt( string $key ): int {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended -- Nonce verified by caller.
		$raw = isset( $_POST[ $key ] ) && is_scalar( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( (string) $_POST[ $key ] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checked by the action handler before requestInt().
		if ( '' === $raw && isset( $_GET[ $key ] ) && is_scalar( $_GET[ $key ] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checked by the action handler before requestInt().
			$raw = sanitize_text_field( wp_unslash( (string) $_GET[ $key ] ) );
		}
		if ( ! is_scalar( $raw ) ) {
			return 0;
		}
		return (int) $raw;
	}

	/**
	 * Redirect back to the listings page with a notice query arg.
	 *
	 * @param string $notice Notice key.
	 *
	 * @return void
	 */
	private function redirectBack( string $notice ): void {
		$url = add_query_arg(
			array(
				'page'   => self::SLUG,
				'notice' => $notice,
			),
			admin_url( 'admin.php' )
		);
		wp_safe_redirect( $url );
		exit;
	}
}
