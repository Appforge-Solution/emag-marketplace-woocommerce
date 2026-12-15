<?php
/**
 * Shipping section rendered inside the eMAG order meta box.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Shipping\Admin;

use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Admin\Capabilities;
use AppForge\EmagWooCommerce\Api\Resource\CourierAccountsClient;
use AppForge\EmagWooCommerce\Exceptions\ApiException;
use AppForge\EmagWooCommerce\Shipping\AwbMapRepository;
use AppForge\EmagWooCommerce\Shipping\AwbService;
use AppForge\EmagWooCommerce\Shipping\PdfDownloader;
use AppForge\EmagWooCommerce\Support\LoggerInterface;
use RuntimeException;
use WC_Order;

/**
 * Renders the "Shipping / AWB" section of the eMAG order meta box and
 * services the generate + PDF-download admin-post handlers.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties.
 */
final class OrderMetaBoxSection {

	public const ACTION_GENERATE     = 'emag_generate_awb';
	public const ACTION_DOWNLOAD_PDF = 'emag_download_awb_pdf';

	/** Query-arg key used to surface AWB errors on the order edit screen. */
	public const NOTICE_PARAM = 'emag_awb_notice';

	/**
	 * Construct the section.
	 *
	 * @param AwbMapRepository      $maps       AWB map repository.
	 * @param CourierAccountsClient $couriers   Courier accounts client.
	 * @param AccountRepository     $accounts   Account repository.
	 * @param AwbService            $awb        AWB service.
	 * @param PdfDownloader         $pdf        PDF downloader.
	 * @param LoggerInterface       $logger     Logger.
	 */
	public function __construct(
		private readonly AwbMapRepository $maps,
		private readonly CourierAccountsClient $couriers,
		private readonly AccountRepository $accounts,
		private readonly AwbService $awb,
		private readonly PdfDownloader $pdf,
		private readonly LoggerInterface $logger,
	) {
	}

	/**
	 * Render the section when the `emag/orders/render_metabox_section`
	 * action fires.
	 *
	 * @param mixed $order The current WC order (opaque to PHPStan via action).
	 *
	 * @return void
	 */
	public function render( mixed $order ): void {
		if ( ! current_user_can( Capabilities::CAP ) || ! $order instanceof WC_Order ) {
			return;
		}

		$account_id_raw = $order->get_meta( '_emag_account_id' );
		$account_id     = is_scalar( $account_id_raw ) ? (int) $account_id_raw : 0;
		if ( 0 === $account_id ) {
			return;
		}

		$account = $this->accounts->find( $account_id );
		if ( null === $account ) {
			return;
		}

		$maps = $this->maps->findByWcOrderId( $order->get_id() );
		$map  = array() !== $maps ? $maps[0] : null;

		echo '<hr /><h4>' . esc_html__( 'Shipping / AWB', 'emag-marketplace-woocommerce' ) . '</h4>';

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only query arg driving a display-only notice.
		if ( isset( $_GET[ self::NOTICE_PARAM ] ) && is_string( $_GET[ self::NOTICE_PARAM ] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only query arg.
			$raw_notice     = rawurldecode( sanitize_text_field( wp_unslash( $_GET[ self::NOTICE_PARAM ] ) ) );
			$notice_message = (string) $raw_notice;
			if ( '' !== $notice_message ) {
				echo '<div class="notice notice-error inline"><p>' . esc_html( $notice_message ) . '</p></div>';
			}
		}

		if ( null !== $map ) {
			echo '<p><strong>' . esc_html__( 'AWB id:', 'emag-marketplace-woocommerce' ) . '</strong> ' . esc_html( (string) $map->emagAwbId ) . '</p>';
			if ( null !== $map->trackingUrl && '' !== $map->trackingUrl ) {
				echo '<p><a href="' . esc_url( $map->trackingUrl ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Track shipment', 'emag-marketplace-woocommerce' ) . '</a></p>';
			}

			$download_url = wp_nonce_url(
				add_query_arg(
					array(
						'action'      => self::ACTION_DOWNLOAD_PDF,
						'wc_order_id' => $order->get_id(),
						'awb_id'      => $map->emagAwbId,
					),
					admin_url( 'admin-post.php' )
				),
				self::ACTION_DOWNLOAD_PDF
			);
			echo '<p><a class="button" href="' . esc_url( $download_url ) . '">' . esc_html__( 'Download PDF', 'emag-marketplace-woocommerce' ) . '</a></p>';
			return;
		}

		if ( 3 !== (int) filter_var( $order->get_meta( '_emag_order_type' ), FILTER_VALIDATE_INT )
			|| ! in_array( (int) filter_var( $order->get_meta( '_emag_status_code' ), FILTER_VALIDATE_INT ), array( 2, 3 ), true ) ) {
			return;
		}
		// No AWB yet — offer the generate form.
		try {
			$couriers = $this->couriers->read( $account );
		} catch ( \Throwable $e ) {
			$couriers = array();
			$this->logger->warning(
				'OrderMetaBoxSection: courier list unavailable',
				array( 'error' => $e->getMessage() )
			);
		}

		// WooCommerce already wraps the editor in a form.
		add_action(
			'admin_footer',
			static function () use ( $order ): void {
				echo '<form id="emag-awb" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
				echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION_GENERATE ) . '" />';
				echo '<input type="hidden" name="wc_order_id" value="' . esc_attr( (string) $order->get_id() ) . '" />';
				wp_nonce_field( self::ACTION_GENERATE );
				echo '</form>';
			}
		);
		if ( 1 === (int) filter_var( $order->get_meta( '_emag_payment_mode_id' ), FILTER_VALIDATE_INT ) && ! $order->get_meta( '_emag_payment_status' ) ) {
			echo '<label>' . esc_html__( 'Cash to collect in order currency', 'emag-marketplace-woocommerce' ) . ' <input form="emag-awb" name="cod" type="number" step="0.01" min="0.01" max="999999999" required /></label>';
		}
		echo '<p><label>' . esc_html__( 'Courier account', 'emag-marketplace-woocommerce' ) . ' ';
		echo '<select form="emag-awb" name="courier_account_id" required>';
		if ( array() === $couriers ) {
			echo '<option value="">' . esc_html__( 'No courier accounts available', 'emag-marketplace-woocommerce' ) . '</option>';
		}
		foreach ( $couriers as $courier ) {
			$allowed = $order->get_meta( '_emag_enforced_couriers' );
			if ( ! $courier->active || ! in_array( $courier->type, array( '2', '3' ), true ) || ( is_array( $allowed ) && ! in_array( $courier->id, array_map( 'intval', $allowed ), true ) ) ) {
				continue;
			}
			echo '<option value="' . esc_attr( (string) $courier->id ) . '">' . esc_html( $courier->name ) . '</option>';
		}
		echo '</select></label></p>';
		echo '<p><button form="emag-awb" type="submit" class="button button-primary">' . esc_html__( 'Generate AWB', 'emag-marketplace-woocommerce' ) . '</button></p>';
	}

	/**
	 * Handle the "Generate AWB" admin-post submission.
	 *
	 * @return void
	 */
	public function handleGenerate(): void {
		if ( ! current_user_can( Capabilities::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to perform this action.', 'emag-marketplace-woocommerce' ) );
		}
		check_admin_referer( self::ACTION_GENERATE );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified via check_admin_referer above.
		$wc_order_id = isset( $_POST['wc_order_id'] ) && is_scalar( $_POST['wc_order_id'] ) ? (int) sanitize_text_field( wp_unslash( (string) $_POST['wc_order_id'] ) ) : 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified via check_admin_referer above.
		$courier_id = isset( $_POST['courier_account_id'] ) && is_scalar( $_POST['courier_account_id'] ) ? (int) sanitize_text_field( wp_unslash( (string) $_POST['courier_account_id'] ) ) : 0;

		$notice = '';
		if ( $wc_order_id > 0 && $courier_id > 0 ) {
			try {
				$cod = isset( $_POST['cod'] ) && is_string( $_POST['cod'] ) ? sanitize_text_field( wp_unslash( $_POST['cod'] ) ) : null;
				$this->awb->createForWcOrder( $wc_order_id, $courier_id, $cod );
			} catch ( ApiException $e ) {
				$notice = __( 'Check the shipping details and courier eligibility before trying again.', 'emag-marketplace-woocommerce' );
				$this->logger->warning(
					'OrderMetaBoxSection: AWB generation refused',
					array(
						'wc_order_id' => $wc_order_id,
						'error'       => $e->getMessage(),
					)
				);
			} catch ( \Throwable $e ) {
				$notice = __( 'AWB generation failed. See the eMAG log for details.', 'emag-marketplace-woocommerce' );
				$this->logger->error(
					'OrderMetaBoxSection: AWB generation failed',
					array(
						'wc_order_id' => $wc_order_id,
						'error'       => $e->getMessage(),
					)
				);
			}
		}

		$redirect = is_string( wp_get_referer() ) ? wp_get_referer() : admin_url();
		if ( '' !== $notice ) {
			$redirect = add_query_arg( self::NOTICE_PARAM, rawurlencode( $notice ), $redirect );
		}
		wp_safe_redirect( $redirect );
	}

	/**
	 * Handle the "Download PDF" admin-post request.
	 *
	 * @return void
	 */
	public function handleDownload(): void {
		if ( ! current_user_can( Capabilities::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to perform this action.', 'emag-marketplace-woocommerce' ) );
		}
		check_admin_referer( self::ACTION_DOWNLOAD_PDF );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Verified via check_admin_referer above.
		$wc_order_id = isset( $_GET['wc_order_id'] ) && is_scalar( $_GET['wc_order_id'] ) ? (int) sanitize_text_field( wp_unslash( (string) $_GET['wc_order_id'] ) ) : 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Verified via check_admin_referer above.
		$awb_id = isset( $_GET['awb_id'] ) && is_scalar( $_GET['awb_id'] ) ? (int) sanitize_text_field( wp_unslash( (string) $_GET['awb_id'] ) ) : 0;

		if ( 0 === $wc_order_id || 0 === $awb_id ) {
			wp_die( esc_html__( 'Invalid AWB download request.', 'emag-marketplace-woocommerce' ) );
		}

		$maps = $this->maps->findByWcOrderId( $wc_order_id );
		$map  = null;
		foreach ( $maps as $candidate ) {
			if ( $candidate->emagAwbId === $awb_id ) {
				$map = $candidate;
				break;
			}
		}
		if ( null === $map ) {
			wp_die( esc_html__( 'AWB map not found.', 'emag-marketplace-woocommerce' ) );
		}

		$account = $this->accounts->find( $map->accountId );
		if ( null === $account ) {
			wp_die( esc_html__( 'Account not found.', 'emag-marketplace-woocommerce' ) );
		}

		try {
			$bytes = $this->pdf->download( $account, $awb_id );
		} catch ( RuntimeException $e ) {
			$this->logger->error(
				'OrderMetaBoxSection: PDF download failed',
				array(
					'awb_id' => $awb_id,
					'error'  => $e->getMessage(),
				)
			);
			wp_die( esc_html__( 'Could not fetch AWB PDF.', 'emag-marketplace-woocommerce' ) );
		}

		nocache_headers();
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Content-Type: application/pdf' );
		header( 'Content-Disposition: attachment; filename="awb-' . $awb_id . '.pdf"' );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Authenticated PDF bytes checked by the API client cannot be HTML escaped.
		echo $bytes;
		exit;
	}
}
