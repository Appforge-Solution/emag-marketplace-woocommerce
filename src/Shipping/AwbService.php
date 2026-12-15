<?php
/**
 * High-level AWB generation service for WC orders.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Shipping;

use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Api\Resource\AwbClient;
use AppForge\EmagWooCommerce\Api\Resource\CourierAccountsClient;
use AppForge\EmagWooCommerce\Exceptions\ApiException;
use AppForge\EmagWooCommerce\Orders\OrderMapRepository;
use AppForge\EmagWooCommerce\Support\Clock;
use AppForge\EmagWooCommerce\Support\LoggerInterface;
use RuntimeException;
use WC_Order;

/**
 * Orchestrates AWB creation: loads the WC order, its eMAG mapping,
 * resolves addresses + locality, builds the package + payload, calls
 * `awb/save`, persists an `emag_awb_map` row, and stores the tracking
 * URL in the order meta.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties.
 */
class AwbService {

	public const META_AWB_ID       = '_emag_awb_id';
	public const META_TRACKING_URL = '_emag_tracking_url';

	/**
	 * Construct the service.
	 *
	 * @param AwbClient             $awb            AWB API client.
	 * @param PackageService        $packages       Package builder.
	 * @param AddressResolver       $addresses      Pickup/return address resolver.
	 * @param LocalityResolver      $localities     Locality resolver.
	 * @param CourierAccountsClient $couriers       Courier accounts client (unused here, kept for future use).
	 * @param AwbMapRepository      $maps           AWB map repository.
	 * @param OrderMapRepository    $orders         Order map repository.
	 * @param AccountRepository     $accounts       Accounts repository.
	 * @param LoggerInterface       $logger         Logger.
	 * @param Clock                 $clock          Clock.
	 */
	public function __construct(
		private readonly AwbClient $awb,
		private readonly PackageService $packages,
		private readonly AddressResolver $addresses,
		private readonly LocalityResolver $localities,
		private readonly CourierAccountsClient $couriers,
		private readonly AwbMapRepository $maps,
		private readonly OrderMapRepository $orders,
		private readonly AccountRepository $accounts,
		private readonly LoggerInterface $logger,
		private readonly Clock $clock,
	) {
	}

	/**
	 * Generate an AWB for a WC order.
	 *
	 * @param int                   $wc_order_id         WC order id.
	 * @param int                   $courier_account_id  Courier account to use.
	 * @param int|float|string|null $cod Confirmed cash to collect for unpaid COD orders
	 *                                  (`19990`, `49.90` or a numeric string such as "49.90").
	 *
	 * @return AwbResult
	 *
	 * @throws RuntimeException When order / order-map / account / shipping data is missing.
	 * @throws ApiException     When the shipping address cannot be matched to an eMAG locality, or the remote call fails.
	 */
	public function createForWcOrder( int $wc_order_id, int $courier_account_id, int|float|string|null $cod = null ): AwbResult {

		$order = null;
		if ( function_exists( 'wc_get_order' ) ) {
			$order = wc_get_order( $wc_order_id );
		}
		if ( ! $order instanceof WC_Order ) {
			throw new RuntimeException( 'WC order not found: ' . $wc_order_id ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Developer-facing log string, not HTML output.
		}

		$account_id_raw = $order->get_meta( '_emag_account_id', true );
		$account_id     = is_scalar( $account_id_raw ) ? (int) $account_id_raw : 0;
		if ( $account_id <= 0 ) {
			throw new RuntimeException( 'WC order is not an eMAG order: ' . $wc_order_id ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Developer-facing log string, not HTML output.
		}
		$account = $this->accounts->find( $account_id );
		if ( null === $account ) {
			throw new RuntimeException( 'eMAG account missing for order: ' . $wc_order_id ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Developer-facing log string, not HTML output.
		}

		$emag_order_id_raw = $order->get_meta( '_emag_order_id', true );
		$emag_order_id     = is_scalar( $emag_order_id_raw ) ? (int) $emag_order_id_raw : 0;
		if ( $emag_order_id <= 0 ) {
			throw new RuntimeException( 'Missing _emag_order_id meta on WC order: ' . $wc_order_id ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Developer-facing log string, not HTML output.
		}

		// Sanity-check the order-map row is wired up to this order before calling the carrier.
		$order_map = $this->orders->findByEmagOrderId( $account_id, $emag_order_id );
		if ( null === $order_map || $order_map->wcOrderId !== $wc_order_id || 3 !== (int) filter_var( $order->get_meta( '_emag_order_type' ), FILTER_VALIDATE_INT ) || ! in_array( $order_map->emagStatus, array( 2, 3 ), true ) ) {
			throw new ApiException( 'Only acknowledged or prepared seller orders can ship.' );
		}
		if ( $order->get_meta( self::META_AWB_ID ) || $this->maps->findByWcOrderId( $wc_order_id ) ) {
			throw new ApiException( 'This order already has a shipping label.' );
		}
		$allowed = $order->get_meta( '_emag_enforced_couriers' );
		$known   = false;
		foreach ( $this->couriers->read( $account ) as $courier ) {
			if ( $courier->id === $courier_account_id && $courier->active && in_array( $courier->type, array( '2', '3' ), true ) ) {
				$known = true;
				break;
			}
		}
		if ( ! $known || ( is_array( $allowed ) && ! in_array( $courier_account_id, array_map( 'intval', $allowed ), true ) ) ) {
			throw new ApiException( 'Courier unavailable for this order.' );
		}
		$package  = $this->packages->buildForOrder( $order );
		$pickup   = $this->addresses->pickupAddressId( $account );
		$locality = (int) filter_var( $order->get_meta( '_emag_shipping_locality_id' ), FILTER_VALIDATE_INT );
		if ( $locality < 1 ) {
			$locality = $this->localities->resolve( $account, $order->get_shipping_city(), $order->get_shipping_postcode() );
		}
		$name   = trim( $order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name() );
		$phone  = preg_replace( '/[\s()-]/', '', $order->get_shipping_phone() );
		$street = trim( $order->get_shipping_address_1() . ' ' . $order->get_shipping_address_2() );
		if ( ! $pickup || strlen( $name ) < 3 || strlen( $street ) < 3 || ! preg_match( '/^\+?[0-9]{8,11}$/D', (string) $phone ) ) {
			throw new ApiException( 'Check pickup and shipping contact details before issuing the label.' );
		}
		$collect    = 1 === (int) filter_var( $order->get_meta( '_emag_payment_mode_id' ), FILTER_VALIDATE_INT ) && ! $order->get_meta( '_emag_payment_status' );
		$cod_amount = $collect ? self::codAmount( $cod, $order->get_currency() ) : 0;
		$payload    = array(
			'order_id'           => $emag_order_id,
			'courier_account_id' => $courier_account_id,
			'sender'             => array( 'address_id' => (string) $pickup ),
			'receiver'           => array(
				'name'        => $name,
				'contact'     => $name,
				'phone1'      => $phone,
				'locality_id' => $locality,
				'street'      => $street,
				'zipcode'     => $order->get_shipping_postcode(),
			),
			'is_oversize'        => 0,
			'parcel_number'      => (int) ( Package::TYPE_PARCEL === $package->type ),
			'envelope_number'    => (int) ( Package::TYPE_ENVELOPE === $package->type ),
			'cod'                => $cod_amount,
			'currency'           => $order->get_currency(),
		);
		$locker     = $order->get_meta( '_emag_locker_id' );
		if ( is_string( $locker ) && '' !== $locker ) {
			$payload['locker_id'] = $locker;
		}
		if ( min( $package->toApiRow() ) > 0 && max( $package->toApiRow() ) <= 99999 ) {
			$payload['packages'] = array( $package->toApiRow() );
			$payload['weight']   = $package->weight;
		}

		$this->logger->info(
			'AwbService: creating AWB',
			array(
				'wc_order_id'     => $wc_order_id,
				'emag_order_id'   => $emag_order_id,
				'courier_account' => $courier_account_id,
			)
		);

		$result    = $this->awb->save( $account, $payload );
		$label_row = is_array( $result['awb'] ?? null ) ? ( $result['awb'][0] ?? $result['awb'] ) : array();
		if ( is_array( $label_row ) && isset( $label_row['emag_id'] ) ) {
			$result['emag_id'] = $label_row['emag_id'];
			$result['barcode'] = $label_row['awb_barcode'] ?? $label_row['awb_number'] ?? '';
		}
		if ( is_array( $result['status'] ?? null ) ) {
			$result['status'] = $result['status']['code'] ?? $result['status'][0]['code'] ?? '';
		}
		$awb_id  = isset( $result['emag_id'] ) && is_scalar( $result['emag_id'] ) ? (int) $result['emag_id'] : 0;
		$barcode = isset( $result['barcode'] ) && is_scalar( $result['barcode'] ) ? (string) $result['barcode'] : '';
		$url     = isset( $result['tracking_url'] ) && is_scalar( $result['tracking_url'] ) ? (string) $result['tracking_url'] : null;
		$label   = isset( $result['label_url'] ) && is_scalar( $result['label_url'] ) ? (string) $result['label_url'] : null;
		$status  = isset( $result['status'] ) && is_scalar( $result['status'] ) ? (string) $result['status'] : 'Pending';

		if ( $awb_id < 1 ) {
			throw new ApiException( 'No barcode id returned. Check Marketplace before retrying.' );
		}
		$this->maps->create(
			new AwbMap( null, $account_id, $awb_id, $wc_order_id, $courier_account_id, $status, $url, null, $this->clock->now(), $this->clock->now() )
		);

		$order->update_meta_data( self::META_AWB_ID, (string) $awb_id );
		if ( null !== $url ) {
			$order->update_meta_data( self::META_TRACKING_URL, $url );
		}
		$order->save();

		return new AwbResult( $awb_id, $barcode, $url, $label, $status );
	}

	/**
	 * Validate the confirmed cash-on-delivery amount without rounding it.
	 *
	 * Accepts an int, a float or a plain decimal string. The amount must be
	 * finite, positive, at most 999 999 999 and exact in the order currency:
	 * whole forints for HUF, at most two decimals otherwise. `49.999` or
	 * `19990.5` HUF is refused rather than silently rounded.
	 *
	 * @param int|float|string|null $cod      Amount the courier collects.
	 * @param string                $currency ISO 4217 order currency.
	 * @return float
	 *
	 * @throws ApiException When the amount is missing, malformed or not exact.
	 */
	public static function codAmount( int|float|string|null $cod, string $currency ): float {
		$decimals = 'HUF' === strtoupper( trim( $currency ) ) ? 0 : 2;

		if ( is_string( $cod ) ) {
			$cod = trim( $cod );
			if ( ! preg_match( '/^(?:0|[1-9][0-9]{0,8})(?:\.([0-9]+))?$/D', $cod, $match ) || strlen( rtrim( $match[1] ?? '', '0' ) ) > $decimals ) {
				throw new ApiException( 'Confirm the cash on delivery amount.' );
			}
			$cod = (float) $cod;
		} elseif ( is_int( $cod ) ) {
			$cod = (float) $cod;
		} elseif ( null === $cod || ! is_finite( $cod ) || ! self::isExact( $cod, $decimals ) ) {
			throw new ApiException( 'Confirm the cash on delivery amount.' );
		}

		if ( $cod <= 0 || $cod > 999999999 ) {
			throw new ApiException( 'Confirm the cash on delivery amount.' );
		}

		return $cod;
	}

	/**
	 * Whether the float has at most the given number of decimals exactly.
	 *
	 * @param float $amount   Amount to check.
	 * @param int   $decimals Allowed decimals.
	 * @return bool
	 */
	private static function isExact( float $amount, int $decimals ): bool {
		for ( $places = 0; $places <= $decimals; $places++ ) {
			if ( (float) sprintf( '%.' . $places . 'F', $amount ) === $amount ) {
				return true;
			}
		}

		return false;
	}
}
