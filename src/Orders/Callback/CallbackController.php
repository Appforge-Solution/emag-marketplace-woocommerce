<?php
/**
 * REST callback endpoint for eMAG push notifications.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Orders\Callback;

use AppForge\EmagWooCommerce\Support\LoggerInterface;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Registers `GET or POST /wp-json/emag/v1/callback/{event}` and forwards
 * payloads to an Action Scheduler job so the HTTP response stays
 * fast and the real work happens asynchronously.
 *
 * Authentication is a shared-secret header (`X-Emag-Secret`) compared
 * to the `emag_wc_callback_secret` option; the option is generated on
 * first access when missing.
 */
final class CallbackController {

	/**
	 * Action Scheduler hook fired for every callback.
	 */
	public const HOOK = 'emag/orders/callback';

	/**
	 * Action Scheduler group used for callback jobs.
	 */
	public const GROUP = 'emag-orders';

	/**
	 * Option name storing the shared secret.
	 */
	public const OPTION_SECRET = 'emag_wc_callback_secret';

	/**
	 * Construct the controller.
	 *
	 * @param LoggerInterface $logger Logger.
	 */
	public function __construct( private readonly LoggerInterface $logger ) {
	}

	/**
	 * Register the REST route on `rest_api_init`.
	 *
	 * @return void
	 */
	public function registerRoutes(): void {
		register_rest_route(
			'emag/v1',
			'/callback/(?P<event>[a-z_.\-]+)',
			array(
				'methods'             => array( 'GET', 'POST' ),
				'callback'            => array( $this, 'callback' ),
				'permission_callback' => array( $this, 'permissionCallback' ),
				'args'                => array(
					'event' => array( 'type' => 'string' ),
				),
			)
		);
	}

	/**
	 * Permission callback: matches `X-Emag-Secret` against the stored secret.
	 *
	 * @param WP_REST_Request $request REST request.
	 *
	 * @return bool|\WP_Error
	 */
	public function permissionCallback( WP_REST_Request $request ): bool|\WP_Error {
		$header = $request->get_header( 'X-Emag-Secret' );
		$secret = $this->secret();
		if ( ! is_string( $header ) || '' === $header ) {
			$header = $request->get_param( 'token' );
		}
		if ( ! is_string( $header ) || '' === $header || ! hash_equals( $secret, $header ) ) {
			return new \WP_Error( 'emag_wc_callback_forbidden', __( 'Invalid callback secret.', 'emag-marketplace-woocommerce' ), array( 'status' => 403 ) );
		}
		return true;
	}

	/**
	 * Route callback: enqueue an async Action Scheduler job carrying
	 * the event and the payload, respond 202.
	 *
	 * @param WP_REST_Request $request REST request.
	 *
	 * @return WP_REST_Response
	 */
	public function callback( WP_REST_Request $request ): WP_REST_Response {
		$event_raw  = $request->get_param( 'event' );
		$event      = is_scalar( $event_raw ) ? (string) $event_raw : '';
		$body       = $request->get_json_params();
		$account_id = $request->get_param( 'account_id' ) ?? $body['account_id'] ?? null;
		$order_id   = $request->get_param( 'order_id' ) ?? $body['order_id'] ?? $body['emag_order_id'] ?? null;
		if ( ! in_array( $event, array( 'order.new', 'order.updated', 'order.canceled', 'order.cancelled' ), true )
			|| ! is_scalar( $account_id ) || ! is_scalar( $order_id )
			|| ! ctype_digit( (string) $account_id ) || ! ctype_digit( (string) $order_id )
			|| (int) $account_id < 1 || (int) $order_id < 1 || (int) $order_id > 4294967295 ) {
			return new WP_REST_Response( array( 'accepted' => false ), 400 );
		}
		$body = array(
			'account_id' => (int) $account_id,
			'order_id'   => (int) $order_id,
		);
		if ( ! function_exists( 'as_enqueue_async_action' ) || ! as_enqueue_async_action( self::HOOK, array( $event, $body ), self::GROUP ) ) {
			$this->logger->warning( 'Unable to queue marketplace callback.' );
			return new WP_REST_Response( array( 'accepted' => false ), 503 );
		}

		return new WP_REST_Response( array( 'accepted' => true ), 202 );
	}

	/**
	 * Fetch or generate the shared callback secret.
	 *
	 * @return string
	 */
	public function secret(): string {
		$existing = get_option( self::OPTION_SECRET );
		if ( is_string( $existing ) && '' !== $existing ) {
			return $existing;
		}
		$secret = wp_generate_password( 48, false );
		update_option( self::OPTION_SECRET, $secret, false );
		return $secret;
	}
}
