<?php
/**
 * Admin submenu for viewing eMAG RMAs.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Rma\Admin;

use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Admin\Capabilities;
use AppForge\EmagWooCommerce\Admin\Menu;
use AppForge\EmagWooCommerce\Rma\RmaImporter;
use AppForge\EmagWooCommerce\Rma\RmaMapRepository;
use AppForge\EmagWooCommerce\Rma\RmaStatus;

/**
 * Lists eMAG RMAs across accounts and exposes force-refresh actions.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties.
 */
final class RmaPage {

	public const SLUG                         = 'emag-marketplace-rma';
	public const ACTION_FORCE_REFRESH         = 'emag_force_refresh_rma';
	public const ACTION_FORCE_REFRESH_ACCOUNT = 'emag_force_refresh_account_rmas';

	/**
	 * Construct the page.
	 *
	 * @param RmaMapRepository  $maps     Map repository.
	 * @param AccountRepository $accounts Accounts repository.
	 * @param RmaImporter       $importer Importer for force-refresh.
	 */
	public function __construct(
		private readonly RmaMapRepository $maps,
		private readonly AccountRepository $accounts,
		private readonly RmaImporter $importer,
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
			__( 'RMA', 'emag-marketplace-woocommerce' ),
			__( 'RMA', 'emag-marketplace-woocommerce' ),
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
		if ( isset( $_GET['status'] ) && is_scalar( $_GET['status'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filters.
			$raw           = sanitize_text_field( wp_unslash( (string) $_GET['status'] ) );
			$status_filter = '' !== $raw ? RmaStatus::tryFrom( (int) $raw ) : null;
		}

		$table = new RmaListTable( $this->maps, $this->accounts );
		$table->setFilters( $account_filter, $status_filter );
		$table->prepare_items();

		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'eMAG RMA', 'emag-marketplace-woocommerce' ) . '</h1>';
		$this->renderFilters( $account_filter, $status_filter );
		$table->display();
		echo '</div>';
	}

	/**
	 * Render filter controls.
	 *
	 * @param int|null       $account_id Current account filter.
	 * @param RmaStatus|null $status     Current status filter.
	 *
	 * @return void
	 */
	private function renderFilters( ?int $account_id, ?RmaStatus $status ): void {
		echo '<form method="get" style="margin-bottom:1em">';
		echo '<input type="hidden" name="page" value="' . esc_attr( self::SLUG ) . '" />';

		echo '<label for="emag-rma-account">' . esc_html__( 'Account', 'emag-marketplace-woocommerce' ) . '</label> ';
		echo '<select id="emag-rma-account" name="account_id">';
		echo '<option value="">' . esc_html__( 'All', 'emag-marketplace-woocommerce' ) . '</option>';
		foreach ( $this->accounts->all() as $account ) {
			$id       = $account->id;
			$selected = ( null !== $id && $account_id === $id ) ? ' selected' : '';
			echo '<option value="' . esc_attr( (string) $id ) . '"' . esc_attr( $selected ) . '>' . esc_html( $account->name ) . '</option>';
		}
		echo '</select> ';

		echo '<label for="emag-rma-status">' . esc_html__( 'Status', 'emag-marketplace-woocommerce' ) . '</label> ';
		echo '<select id="emag-rma-status" name="status">';
		echo '<option value="">' . esc_html__( 'All', 'emag-marketplace-woocommerce' ) . '</option>';
		foreach ( RmaStatus::cases() as $case ) {
			$selected = ( null !== $status && $case === $status ) ? ' selected' : '';
			echo '<option value="' . esc_attr( (string) $case->value ) . '"' . esc_attr( $selected ) . '>' . esc_html( $case->label() ) . '</option>';
		}
		echo '</select> ';

		echo '<button type="submit" class="button">' . esc_html__( 'Filter', 'emag-marketplace-woocommerce' ) . '</button>';
		echo '</form>';
	}

	/**
	 * Handle the single-row force-refresh admin-post request.
	 *
	 * @return void
	 */
	public function handleForceRefresh(): void {
		if ( ! current_user_can( Capabilities::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'emag-marketplace-woocommerce' ) );
		}
		check_admin_referer( self::ACTION_FORCE_REFRESH );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Verified above.
		$map_id = isset( $_GET['rma_map_id'] ) && is_scalar( $_GET['rma_map_id'] ) ? (int) sanitize_text_field( wp_unslash( (string) $_GET['rma_map_id'] ) ) : 0;
		if ( $map_id > 0 ) {
			// We don't have a per-RMA refresh; run the account-wide importer.
			// A future optimisation may add a targeted rma/read filter.
			$map = null;
			foreach ( $this->accounts->all() as $account ) {
				$id = $account->id;
				if ( null === $id ) {
					continue;
				}
				foreach ( $this->maps->listByAccount( $id ) as $candidate ) {
					if ( $candidate->id === $map_id ) {
						$map = $candidate;
						break 2;
					}
				}
			}
			if ( null !== $map ) {
				$this->importer->run( $map->accountId );
			}
		}
		$this->redirectBack();
	}

	/**
	 * Handle the account-wide force-refresh admin-post request.
	 *
	 * @return void
	 */
	public function handleForceRefreshAccount(): void {
		if ( ! current_user_can( Capabilities::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'emag-marketplace-woocommerce' ) );
		}
		check_admin_referer( self::ACTION_FORCE_REFRESH_ACCOUNT );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Verified above.
		$account_id = isset( $_GET['account_id'] ) && is_scalar( $_GET['account_id'] ) ? (int) sanitize_text_field( wp_unslash( (string) $_GET['account_id'] ) ) : 0;
		if ( $account_id > 0 ) {
			$this->importer->run( $account_id );
		}
		$this->redirectBack();
	}

	/**
	 * Redirect back to the RMA page.
	 *
	 * @return void
	 */
	private function redirectBack(): void {
		wp_safe_redirect(
			add_query_arg(
				array( 'page' => self::SLUG ),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}
}
