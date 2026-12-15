<?php
/**
 * Shared admin asset pipeline for the plugin.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Admin;

/**
 * Registers the handles for admin JavaScript and CSS bundles used across
 * the plugin's admin surfaces.
 *
 * Actual enqueueing is intentionally a no-op while the bundles are
 * empty placeholders — this keeps page loads fast (no extra HTTP) but
 * preserves a single authoritative place to switch on real asset
 * delivery once the admin UI grows client-side behaviour. Consumers
 * that need to extend the pipeline can listen to the
 * `emag_wc_admin_assets_registered` action.
 */
final class AssetRegistrar {

	/**
	 * Script handle for the shared admin JS bundle.
	 */
	public const HANDLE_ADMIN_JS = 'emag-admin';

	/**
	 * Stylesheet handle for the shared admin CSS bundle.
	 */
	public const HANDLE_ADMIN_CSS = 'emag-admin';

	/**
	 * Hook fires after the registrar has run for a given admin page.
	 */
	public const HOOK_REGISTERED = 'emag_wc_admin_assets_registered';

	/**
	 * Wire the registrar into WordPress.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueueAdminAssets' ) );
	}

	/**
	 * Conditional enqueue callback.
	 *
	 * Fires on every admin page load but only takes action on plugin-owned
	 * screens (the eMAG admin submenus and the WC product-data meta box).
	 *
	 * @param string $hook_suffix Current admin page hook suffix supplied by WP.
	 *
	 * @return void
	 */
	public function enqueueAdminAssets( string $hook_suffix ): void {
		if ( ! $this->isEmagAdminPage( $hook_suffix ) ) {
			return;
		}

		/**
		 * Fires once the asset registrar has matched a plugin-owned admin
		 * page. Listeners can enqueue their own extension bundles here.
		 *
		 * @param string $hook_suffix Current admin page hook suffix.
		 */
		do_action( 'emag_wc_admin_assets_registered', $hook_suffix );
	}

	/**
	 * Whether the current admin page belongs to the plugin.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 *
	 * @return bool
	 */
	private function isEmagAdminPage( string $hook_suffix ): bool {
		return str_contains( $hook_suffix, 'emag-marketplace' )
			|| str_contains( $hook_suffix, 'emag_product_data' );
	}
}
