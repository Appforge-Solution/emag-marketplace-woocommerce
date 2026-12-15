<?php
/**
 * Registers the four custom WC order statuses used by the Orders module.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Orders;

/**
 * Hooks into `init` to register four custom order statuses
 * (`wc-emag-new`, `wc-emag-ack`, `wc-emag-prepared`, `wc-emag-returned`)
 * and into `wc_order_statuses` so they show up in the WC dropdown.
 */
final class StatusRegistrar {

	/**
	 * WC status slug (without the `wc-` prefix) for freshly-received eMAG orders.
	 */
	public const STATUS_NEW = 'emag-new';

	/**
	 * WC status slug for orders that have been acknowledged to eMAG but not yet processed.
	 */
	public const STATUS_ACK = 'emag-ack';

	/**
	 * WC status slug for orders prepared for pickup.
	 */
	public const STATUS_PREPARED = 'emag-prepared';

	/**
	 * WC status slug for orders returned by the buyer.
	 */
	public const STATUS_RETURNED = 'emag-returned';

	/**
	 * Register the hooks. Safe to call multiple times; WordPress
	 * deduplicates identical callbacks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'registerPostStatuses' ) );
		add_filter( 'wc_order_statuses', array( $this, 'filterStatusDropdown' ) );
	}

	/**
	 * Register the four post statuses on `init`.
	 *
	 * @return void
	 */
	public function registerPostStatuses(): void {
		register_post_status(
			'wc-' . self::STATUS_NEW,
			array(
				'label'                     => _x( 'eMAG — New', 'Order status', 'emag-marketplace-woocommerce' ),
				'public'                    => false,
				'exclude_from_search'       => false,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				/* translators: %s: number of orders */
				'label_count'               => _n_noop( 'eMAG — New <span class="count">(%s)</span>', 'eMAG — New <span class="count">(%s)</span>', 'emag-marketplace-woocommerce' ),
			)
		);
		register_post_status(
			'wc-' . self::STATUS_ACK,
			array(
				'label'                     => _x( 'eMAG — Acknowledged', 'Order status', 'emag-marketplace-woocommerce' ),
				'public'                    => false,
				'exclude_from_search'       => false,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				/* translators: %s: number of orders */
				'label_count'               => _n_noop( 'eMAG — Acknowledged <span class="count">(%s)</span>', 'eMAG — Acknowledged <span class="count">(%s)</span>', 'emag-marketplace-woocommerce' ),
			)
		);
		register_post_status(
			'wc-' . self::STATUS_PREPARED,
			array(
				'label'                     => _x( 'eMAG — Prepared', 'Order status', 'emag-marketplace-woocommerce' ),
				'public'                    => false,
				'exclude_from_search'       => false,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				/* translators: %s: number of orders */
				'label_count'               => _n_noop( 'eMAG — Prepared <span class="count">(%s)</span>', 'eMAG — Prepared <span class="count">(%s)</span>', 'emag-marketplace-woocommerce' ),
			)
		);
		register_post_status(
			'wc-' . self::STATUS_RETURNED,
			array(
				'label'                     => _x( 'eMAG — Returned', 'Order status', 'emag-marketplace-woocommerce' ),
				'public'                    => false,
				'exclude_from_search'       => false,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				/* translators: %s: number of orders */
				'label_count'               => _n_noop( 'eMAG — Returned <span class="count">(%s)</span>', 'eMAG — Returned <span class="count">(%s)</span>', 'emag-marketplace-woocommerce' ),
			)
		);
	}

	/**
	 * Inject the four statuses into the WC admin status dropdown.
	 *
	 * @param mixed $statuses Current statuses (key => label). May be any iterable.
	 *
	 * @return array<string, string>
	 */
	public function filterStatusDropdown( mixed $statuses ): array {
		$out = is_array( $statuses ) ? $statuses : array();

		$out[ 'wc-' . self::STATUS_NEW ]      = _x( 'eMAG — New', 'Order status', 'emag-marketplace-woocommerce' );
		$out[ 'wc-' . self::STATUS_ACK ]      = _x( 'eMAG — Acknowledged', 'Order status', 'emag-marketplace-woocommerce' );
		$out[ 'wc-' . self::STATUS_PREPARED ] = _x( 'eMAG — Prepared', 'Order status', 'emag-marketplace-woocommerce' );
		$out[ 'wc-' . self::STATUS_RETURNED ] = _x( 'eMAG — Returned', 'Order status', 'emag-marketplace-woocommerce' );

		// phpcs:ignore WordPress.PHP.StrictComparisons.LooseComparison -- Explicit string-keyed map; array_map preserves keys.
		return array_map(
			static fn( mixed $v ): string => is_scalar( $v ) ? (string) $v : '',
			$out
		);
	}
}
