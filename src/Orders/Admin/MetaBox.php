<?php
/**
 * HPOS-compatible admin meta box rendering eMAG order details.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Orders\Admin;

use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Admin\Capabilities;
use AppForge\EmagWooCommerce\Enums\EmagOrderStatus;
use AppForge\EmagWooCommerce\Orders\OrderAcknowledger;
use AppForge\EmagWooCommerce\Orders\OrderMapRepository;
use WC_Order;
use WP_Post;

/**
 * Registers and renders the eMAG order meta box.
 *
 * Hooks both the legacy `add_meta_boxes` action and the HPOS-specific
 * `add_meta_boxes_woocommerce_page_wc-orders` action so the box shows
 * up regardless of the active order-edit UI.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties.
 */
final class MetaBox {

	/**
	 * Meta box id used by both registrations.
	 */
	public const BOX_ID = 'emag_order_meta_box';

	/**
	 * Admin-post action for manual acknowledge.
	 */
	public const ACTION_ACK = 'emag_manual_acknowledge_order';

	/**
	 * Construct the meta box.
	 *
	 * @param AccountRepository  $accounts     Account repository.
	 * @param OrderMapRepository $maps         Order map repository.
	 * @param OrderAcknowledger  $acknowledger Acknowledger used by the manual button.
	 */
	public function __construct(
		private readonly AccountRepository $accounts,
		private readonly OrderMapRepository $maps,
		private readonly OrderAcknowledger $acknowledger,
	) {
	}

	/**
	 * Register the `add_meta_box` callbacks.
	 *
	 * @param mixed $screen Screen id / post_type (HPOS passes the screen).
	 *
	 * @return void
	 */
	public function register( mixed $screen = null ): void {
		unset( $screen );
		add_meta_box(
			self::BOX_ID,
			__( 'eMAG marketplace order', 'emag-marketplace-woocommerce' ),
			array( $this, 'render' ),
			array( 'shop_order', 'woocommerce_page_wc-orders' ),
			'side',
			'high'
		);
	}

	/**
	 * Render the meta box for either legacy or HPOS UI.
	 *
	 * @param mixed $post_or_order WP_Post (legacy) or WC_Order (HPOS).
	 *
	 * @return void
	 */
	public function render( mixed $post_or_order ): void {
		if ( ! current_user_can( Capabilities::CAP ) ) {
			return;
		}
		$order = $this->normaliseOrder( $post_or_order );
		if ( ! $order instanceof WC_Order ) {
			echo '<p>' . esc_html__( 'Order not available.', 'emag-marketplace-woocommerce' ) . '</p>';
			return;
		}

		$account_id_raw = $order->get_meta( '_emag_account_id' );
		$account_id     = is_scalar( $account_id_raw ) ? (int) $account_id_raw : 0;
		if ( 0 === $account_id ) {
			echo '<p>' . esc_html__( 'Not an eMAG order.', 'emag-marketplace-woocommerce' ) . '</p>';
			return;
		}

		$emag_order_id_raw = $order->get_meta( '_emag_order_id' );
		$emag_order_id     = is_scalar( $emag_order_id_raw ) ? (int) $emag_order_id_raw : 0;
		$status_raw        = $order->get_meta( '_emag_status_code' );
		$status_code       = is_scalar( $status_raw ) ? (int) $status_raw : 0;
		$status            = EmagOrderStatus::tryFrom( $status_code );
		$payment_raw       = $order->get_meta( '_emag_payment_mode_detailed' );
		$payment           = is_scalar( $payment_raw ) ? (string) $payment_raw : '';
		$reason_raw        = $order->get_meta( '_emag_cancellation_reason' );
		$reason            = is_scalar( $reason_raw ) ? (string) $reason_raw : '';
		$vouchers          = $order->get_meta( '_emag_vouchers' );
		$couriers          = $order->get_meta( '_emag_courier_accounts_properties' );

		$account      = $this->accounts->find( $account_id );
		$account_name = null !== $account ? $account->name : (string) $account_id;

		echo '<div class="emag-order-meta-box">';
		echo '<p><strong>' . esc_html__( 'eMAG order id:', 'emag-marketplace-woocommerce' ) . '</strong> ' . esc_html( (string) $emag_order_id ) . '</p>';
		echo '<p><strong>' . esc_html__( 'Account:', 'emag-marketplace-woocommerce' ) . '</strong> ' . esc_html( $account_name ) . '</p>';
		echo '<p><strong>' . esc_html__( 'Status:', 'emag-marketplace-woocommerce' ) . '</strong> ' . esc_html( (string) $status_code ) . ( null !== $status ? ' — ' . esc_html( $status->label() ) : '' ) . '</p>';
		if ( '' !== $payment ) {
			echo '<p><strong>' . esc_html__( 'Payment:', 'emag-marketplace-woocommerce' ) . '</strong> ' . esc_html( $payment ) . '</p>';
		}
		if ( '' !== $reason ) {
			echo '<p><strong>' . esc_html__( 'Cancellation reason:', 'emag-marketplace-woocommerce' ) . '</strong> ' . esc_html( $reason ) . '</p>';
		}

		if ( is_array( $vouchers ) && array() !== $vouchers ) {
			echo '<p><strong>' . esc_html__( 'Vouchers', 'emag-marketplace-woocommerce' ) . '</strong></p>';
			echo '<ul>';
			foreach ( $vouchers as $voucher ) {
				if ( ! is_array( $voucher ) ) {
					continue;
				}
				$name = isset( $voucher['voucher_name'] ) && is_scalar( $voucher['voucher_name'] ) ? (string) $voucher['voucher_name'] : '';
				$val  = isset( $voucher['sale_price'] ) && is_scalar( $voucher['sale_price'] ) ? (string) $voucher['sale_price'] : '';
				echo '<li>' . esc_html( $name ) . ' — ' . esc_html( $val ) . '</li>';
			}
			echo '</ul>';
		}

		if ( is_array( $couriers ) && array() !== $couriers ) {
			echo '<p><strong>' . esc_html__( 'Courier accounts', 'emag-marketplace-woocommerce' ) . '</strong></p>';
			echo '<pre style="white-space:pre-wrap;">' . esc_html( (string) wp_json_encode( $couriers ) ) . '</pre>';
		}

		$raw = $order->get_meta( '_emag_raw_payload_hash' );
		if ( is_scalar( $raw ) && '' !== (string) $raw ) {
			echo '<p><small>' . esc_html__( 'Payload hash:', 'emag-marketplace-woocommerce' ) . ' ' . esc_html( (string) $raw ) . '</small></p>';
		}

		$this->renderButtons( $order );
		if ( null !== $account ) {
			echo '<p><a href="' . esc_url( $account->platform->marketplaceUrl() ) . '">' . esc_html__( 'Manage cancellations in Marketplace', 'emag-marketplace-woocommerce' ) . '</a></p>';
		}

		/**
		 * Fires inside the eMAG order meta box, after the built-in fields
		 * and buttons have been rendered. Extension modules (Shipping,
		 * Invoicing, etc.) use this hook to inject extra UI sections.
		 *
		 * @param WC_Order $order The current WC order.
		 */
		do_action( 'emag/orders/render_metabox_section', $order ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores -- Namespaced hook naming is used across the plugin.

		echo '</div>';
	}

	/**
	 * Render the manual acknowledgement button.
	 *
	 * @param WC_Order $order Order whose id is passed in the hidden field.
	 *
	 * @return void
	 */
	private function renderButtons( WC_Order $order ): void {
		if ( 1 !== (int) filter_var( $order->get_meta( '_emag_status_code' ), FILTER_VALIDATE_INT ) || 3 !== (int) filter_var( $order->get_meta( '_emag_order_type' ), FILTER_VALIDATE_INT ) ) {
			return;
		}
		echo '<button type="submit" form="emag-ack" class="button">' . esc_html__( 'Manual acknowledge', 'emag-marketplace-woocommerce' ) . '</button>';
		add_action(
			'admin_footer',
			static function () use ( $order ): void {
				echo '<form id="emag-ack" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
				echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION_ACK ) . '" />';
				echo '<input type="hidden" name="wc_order_id" value="' . esc_attr( (string) $order->get_id() ) . '" />';
				wp_nonce_field( self::ACTION_ACK );
				echo '</form>';
			}
		);
	}

	/**
	 * Admin-post handler for manual acknowledge.
	 *
	 * @return void
	 */
	public function handleAcknowledge(): void {
		if ( ! current_user_can( Capabilities::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to perform this action.', 'emag-marketplace-woocommerce' ) );
		}
		check_admin_referer( self::ACTION_ACK );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified via check_admin_referer above.
		$wc_order_id = isset( $_POST['wc_order_id'] ) && is_scalar( $_POST['wc_order_id'] ) ? (int) sanitize_text_field( wp_unslash( (string) $_POST['wc_order_id'] ) ) : 0;
		$map         = 0 !== $wc_order_id ? $this->maps->findByWcOrderId( $wc_order_id ) : null;
		$order       = wc_get_order( $wc_order_id );
		if ( null === $map || 1 !== $map->emagStatus || ! $order instanceof WC_Order || 3 !== (int) filter_var( $order->get_meta( '_emag_order_type' ), FILTER_VALIDATE_INT ) ) {
			wp_safe_redirect( is_string( wp_get_referer() ) ? wp_get_referer() : admin_url() );
			return;
		}
		$account = $this->accounts->find( $map->accountId );
		if ( null === $account ) {
			wp_safe_redirect( is_string( wp_get_referer() ) ? wp_get_referer() : admin_url() );
			return;
		}
		$this->acknowledger->acknowledge( $account, $map->emagOrderId );
		wp_safe_redirect( is_string( wp_get_referer() ) ? wp_get_referer() : admin_url() );
	}

	/**
	 * Normalise the callback argument to a WC_Order instance.
	 *
	 * @param mixed $post_or_order WP_Post (legacy) or WC_Order (HPOS).
	 *
	 * @return WC_Order|null
	 */
	private function normaliseOrder( mixed $post_or_order ): ?WC_Order {
		if ( $post_or_order instanceof WC_Order ) {
			return $post_or_order;
		}
		if ( $post_or_order instanceof WP_Post ) {
			$order = wc_get_order( $post_or_order->ID );
			return $order instanceof WC_Order ? $order : null;
		}
		return null;
	}
}
