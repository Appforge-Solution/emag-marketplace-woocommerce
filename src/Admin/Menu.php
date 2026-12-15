<?php
/**
 * Top-level admin menu registration.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Admin;

/**
 * Registers the "eMAG Marketplace" top-level admin menu entry.
 *
 * The dashboard rendered by this class is intentionally minimal; the
 * Accounts submenus own their own rendering. All entry
 * points gate on {@see Capabilities::CAP} so callers without the
 * integration capability cannot reach the screens.
 */
final class Menu {

	/**
	 * Admin menu slug for the top-level eMAG Marketplace entry.
	 *
	 * @var string
	 */
	public const SLUG = 'emag-marketplace';

	/**
	 * Register the top-level menu on the `admin_menu` hook.
	 *
	 * @return void
	 */
	public function register(): void {
		add_menu_page(
			__( 'eMAG Marketplace', 'emag-marketplace-woocommerce' ),
			__( 'eMAG Marketplace', 'emag-marketplace-woocommerce' ),
			Capabilities::CAP,
			self::SLUG,
			array( $this, 'renderDashboard' ),
			'dashicons-store',
			56
		);
	}

	/**
	 * Render the top-level dashboard screen.
	 *
	 * @return void
	 */
	public function renderDashboard(): void {
		if ( ! current_user_can( Capabilities::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'emag-marketplace-woocommerce' ) );
		}

		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'eMAG Marketplace', 'emag-marketplace-woocommerce' ) . '</h1>';
		echo '<p>' . esc_html__( 'Welcome. Configure your accounts from the Accounts submenu.', 'emag-marketplace-woocommerce' ) . '</p>';
		echo '</div>';
	}
}
