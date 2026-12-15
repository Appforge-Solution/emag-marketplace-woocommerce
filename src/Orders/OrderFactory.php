<?php
/**
 * Builds HPOS-native WC orders from eMAG payloads.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Orders;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Support\Clock;
use AppForge\EmagWooCommerce\Support\LoggerInterface;
use RuntimeException;
use WC_Order;
use WC_Order_Item_Product;
use WC_Order_Item_Shipping;

/**
 * Materialises an {@see EmagOrder} as a WooCommerce order on the HPOS
 * storage backend.
 *
 * Idempotency: when a prior {@see OrderMap} row exists, the factory
 * short-circuits if the current payload hash matches the previously
 * stored `_emag_raw_payload_hash`. Otherwise it rebuilds the order
 * by clearing existing line items and re-adding them from the new
 * payload.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties that are part of the public contract.
 */
class OrderFactory {

	/**
	 * Construct the factory.
	 *
	 * @param StatusMapper    $mapper Status mapper.
	 * @param LoggerInterface $logger Logger.
	 * @param Clock           $clock  Clock (currently used for logging + audit trail).
	 */
	public function __construct(
		private readonly StatusMapper $mapper,
		private readonly LoggerInterface $logger,
		private readonly Clock $clock,
	) {
	}

	/**
	 * Create or update a WC order from the given eMAG payload.
	 *
	 * @param Account       $account     Owning account.
	 * @param EmagOrder     $emag_order  Parsed eMAG order.
	 * @param OrderMap|null $map         Existing map row, or null for new orders.
	 *
	 * @return WC_Order The persisted WC order.
	 *
	 * @throws RuntimeException When the WC order cannot be resolved.
	 */
	public function createOrUpdateWcOrder( Account $account, EmagOrder $emag_order, ?OrderMap $map ): WC_Order {
		if ( null !== $map ) {
			$order = wc_get_order( $map->wcOrderId );
			if ( ! $order instanceof WC_Order ) {
				throw new RuntimeException( 'Unable to load existing WC order for eMAG order map.' );
			}
		} else {
			$created = wc_create_order();
			if ( ! $created instanceof WC_Order ) {
				throw new RuntimeException( 'wc_create_order() did not return a WC_Order.' );
			}
			$order = $created;
		}

		$payload_hash = $this->hashPayload( $emag_order->raw );
		$existing_raw = $order->get_meta( '_emag_raw_payload_hash' );
		$existing     = is_scalar( $existing_raw ) ? (string) $existing_raw : '';
		if ( null !== $map && '' !== $existing && $existing === $payload_hash ) {
			$this->logger->debug(
				'Skip WC order rebuild — payload unchanged',
				array(
					'account_id'    => $account->id,
					'emag_order_id' => $emag_order->id,
				)
			);
			return $order;
		}

		// Rebuild line items when updating.
		if ( null !== $map ) {
			$this->clearLineItems( $order );
		}

		$order->set_currency( $emag_order->currency ?? $account->platform->defaultCurrency()->value );
		$this->applyCustomer( $order, $emag_order->customer );
		$this->applyProducts( $order, $emag_order->products );
		$this->applyShipping( $order, $emag_order );
		$this->applyAdjustments( $order, $emag_order );
		$order->calculate_totals( false );
		$this->applyStatus( $order, $emag_order );
		$this->applyMeta( $order, $account, $emag_order, $payload_hash );

		$order->save();

		$this->logger->info(
			'eMAG order materialised',
			array(
				'account_id'    => $account->id,
				'emag_order_id' => $emag_order->id,
				'wc_order_id'   => $order->get_id(),
				'at'            => $this->clock->now()->format( DATE_ATOM ),
			)
		);

		return $order;
	}

	/**
	 * Clear existing line items (products + shipping) from an order.
	 *
	 * @param WC_Order $order Order to clear.
	 *
	 * @return void
	 */
	private function clearLineItems( WC_Order $order ): void {
		foreach ( array( 'line_item', 'shipping', 'fee' ) as $type ) {
			$items = $order->get_items( $type );
			if ( ! is_iterable( $items ) ) {
				continue;
			}
			foreach ( $items as $item_id => $_item ) {
				unset( $_item );
				if ( is_scalar( $item_id ) ) {
					$order->remove_item( (int) $item_id );
				}
			}
		}
	}

	/**
	 * Copy customer block onto WC billing + shipping setters.
	 *
	 * @param WC_Order      $order    Order to mutate.
	 * @param Customer|null $customer Customer block (may be null).
	 *
	 * @return void
	 */
	private function applyCustomer( WC_Order $order, ?Customer $customer ): void {
		if ( null === $customer ) {
			return;
		}

		list( $billing_first, $billing_last ) = $this->splitName( $customer->billingName ?? $customer->name );
		$order->set_billing_first_name( $billing_first );
		$order->set_billing_last_name( $billing_last );
		if ( null !== $customer->email ) {
			$order->set_billing_email( $customer->email );
		}
		if ( null !== $customer->billingPhone || null !== $customer->phone1 ) {
			$order->set_billing_phone( $customer->billingPhone ?? $customer->phone1 ?? '' );
		}
		if ( null !== $customer->billingCountry ) {
			$order->set_billing_country( $customer->billingCountry );
		}
		if ( null !== $customer->billingCity ) {
			$order->set_billing_city( $customer->billingCity );
		}
		if ( null !== $customer->billingStreet ) {
			$order->set_billing_address_1( $customer->billingStreet );
		}
		if ( null !== $customer->billingPostalCode ) {
			$order->set_billing_postcode( $customer->billingPostalCode );
		}
		if ( null !== $customer->company ) {
			$order->set_billing_company( $customer->company );
		}

		list( $ship_first, $ship_last ) = $this->splitName( $customer->shippingContact ?? $customer->name );
		$order->set_shipping_first_name( $ship_first );
		$order->set_shipping_last_name( $ship_last );
		if ( null !== $customer->shippingCountry ) {
			$order->set_shipping_country( $customer->shippingCountry );
		}
		if ( null !== $customer->shippingCity ) {
			$order->set_shipping_city( $customer->shippingCity );
		}
		if ( null !== $customer->shippingStreet ) {
			$order->set_shipping_address_1( $customer->shippingStreet );
		}
		if ( null !== $customer->shippingPostalCode ) {
			$order->set_shipping_postcode( $customer->shippingPostalCode );
		}
		if ( null !== $customer->shippingPhone ) {
			$order->set_shipping_phone( $customer->shippingPhone );
		}
	}

	/**
	 * Split a full name into (first, last).
	 *
	 * @param string|null $name Full name, or null.
	 *
	 * @return array{0: string, 1: string}
	 */
	private function splitName( ?string $name ): array {
		if ( null === $name || '' === $name ) {
			return array( '', '' );
		}
		$parts = explode( ' ', $name, 2 );
		return array( $parts[0], $parts[1] ?? '' );
	}

	/**
	 * Add product lines to the order, resolving WC products by SKU.
	 *
	 * @param WC_Order          $order    Order to mutate.
	 * @param array<int, mixed> $products List of {@see OrderProduct}.
	 *
	 * @return void
	 */
	private function applyProducts( WC_Order $order, array $products ): void {
		foreach ( $products as $product ) {
			if ( ! $product instanceof OrderProduct || 0 === $product->status || $product->quantity <= 0 ) {
				continue;
			}
			$wc_product = $this->resolveWcProduct( $product );
			$total      = $product->salePrice * (float) $product->quantity;
			if ( null !== $wc_product ) {
				$order->add_product(
					$wc_product,
					$product->quantity,
					array(
						'total'    => $total,
						'subtotal' => $total,
					)
				);
				continue;
			}

			// Fallback: generic line item referencing name only.
			if ( class_exists( WC_Order_Item_Product::class ) ) {
				$item = new WC_Order_Item_Product();
				$item->set_name( $product->name ?? 'eMAG product' );
				$item->set_quantity( $product->quantity );
				$item->set_total( (string) $total );
				$item->set_subtotal( (string) $total );
				$order->add_item( $item );
			}
		}
	}

	/**
	 * Resolve a WC product id from an OrderProduct via SKU lookup.
	 *
	 * Prefer the seller part number, then other SKU candidates.
	 *
	 * @param OrderProduct $product Order product DTO.
	 *
	 * @return \WC_Product|null WC product instance or null when unresolved.
	 */
	private function resolveWcProduct( OrderProduct $product ): ?\WC_Product {
		if ( null !== $product->productId && ctype_digit( $product->productId ) && (int) $product->productId > 0 ) {
			$wc_product = wc_get_product( (int) $product->productId );
			if ( $wc_product instanceof \WC_Product && ( null === $product->extPartNumber || $product->extPartNumber === $wc_product->get_sku() ) ) {
				return $wc_product;
			}
		}
		$candidates = array_filter(
			array( $product->extPartNumber, $product->partNumber, $product->mktId ),
			static fn( ?string $s ): bool => null !== $s && '' !== $s
		);
		foreach ( $candidates as $sku ) {
			$product_id = wc_get_product_id_by_sku( (string) $sku );
			if ( 0 === (int) $product_id ) {
				continue;
			}
			$wc_product = wc_get_product( (int) $product_id );
			if ( $wc_product instanceof \WC_Product ) {
				return $wc_product;
			}
		}
		return null;
	}

	/**
	 * Preserve marketplace VAT and discounts without reapplying local tax rates.
	 *
	 * @param WC_Order  $order Destination order.
	 * @param EmagOrder $source Marketplace order.
	 * @return void
	 */
	private function applyAdjustments( WC_Order $order, EmagOrder $source ): void {
		$vat = 0.0;
		foreach ( $source->products as $line ) {
			if ( 1 !== $line->status || $line->quantity <= 0 ) {
				continue;
			}
			$vat += $line->quantity * $line->salePrice * ( $line->vat ?? 0 );
			foreach ( $line->recycleWarranties as $deposit ) {
				if ( ! is_array( $deposit ) || ! is_numeric( $deposit['quantity'] ?? null ) || ! is_numeric( $deposit['sale_price'] ?? null ) ) {
					continue;
				}
				$value = (float) $deposit['quantity'] * (float) $deposit['sale_price'];
				$vat  += $value * ( is_numeric( $deposit['vat_rate'] ?? null ) ? (float) $deposit['vat_rate'] : 0 );
				$this->addFee( $order, is_string( $deposit['product_name'] ?? null ) ? $deposit['product_name'] : 'Deposit', $value );
			}
		}
		foreach ( $source->vouchers as $voucher ) {
			if ( 1 === $voucher->status ) {
				$vat += $voucher->salePriceVat;
				$this->addFee( $order, $voucher->voucherName ?? 'Voucher', $voucher->salePrice );
			}
		}
		$order->set_cart_tax( (string) max( 0, $vat ) );
	}

	/**
	 * Add an amount already calculated by the marketplace.
	 *
	 * @param WC_Order $order Destination order.
	 * @param string   $name Description.
	 * @param float    $amount Net amount.
	 * @return void
	 */
	private function addFee( WC_Order $order, string $name, float $amount ): void {
		$fee = new \WC_Order_Item_Fee();
		$fee->set_name( $name );
		$fee->set_amount( (string) $amount );
		$fee->set_total( (string) $amount );
		$order->add_item( $fee );
	}

	/**
	 * Add a shipping line item reflecting the eMAG shipping tax.
	 *
	 * @param WC_Order  $order      Order to mutate.
	 * @param EmagOrder $emag_order eMAG order.
	 *
	 * @return void
	 */
	private function applyShipping( WC_Order $order, EmagOrder $emag_order ): void {
		if ( null === $emag_order->shippingTax || 0.0 === (float) $emag_order->shippingTax ) {
			return;
		}
		if ( ! class_exists( WC_Order_Item_Shipping::class ) ) {
			return;
		}
		$shipping = new WC_Order_Item_Shipping();
		$shipping->set_method_title( 'eMAG shipping' );
		$shipping->set_total( (string) $emag_order->shippingTax );
		$order->add_item( $shipping );
	}

	/**
	 * Apply the mapped status to the WC order.
	 *
	 * @param WC_Order  $order      Order to mutate.
	 * @param EmagOrder $emag_order eMAG order.
	 *
	 * @return void
	 */
	private function applyStatus( WC_Order $order, EmagOrder $emag_order ): void {
		$order->set_status( $this->mapper->emagToWc( $emag_order->status ) );
	}

	/**
	 * Write eMAG-specific meta onto the order via HPOS-native APIs.
	 *
	 * @param WC_Order  $order        Order to mutate.
	 * @param Account   $account      Owning account.
	 * @param EmagOrder $emag_order   eMAG order.
	 * @param string    $payload_hash SHA-256 of the current raw payload.
	 *
	 * @return void
	 */
	private function applyMeta( WC_Order $order, Account $account, EmagOrder $emag_order, string $payload_hash ): void {
		$order->update_meta_data( '_emag_account_id', (string) ( $account->id ?? 0 ) );
		$order->update_meta_data( '_emag_order_id', (string) $emag_order->id );
		$order->update_meta_data( '_emag_status_code', (string) $emag_order->status->value );
		$order->update_meta_data( '_emag_payment_mode_detailed', $emag_order->detailedPaymentMethod ?? $emag_order->paymentMode ?? '' );
		$order->update_meta_data( '_emag_vouchers', $this->vouchersMeta( $emag_order->vouchers ) );
		$order->update_meta_data( '_emag_courier_accounts_properties', $emag_order->courierAccountsProperties );
		$order->update_meta_data( '_emag_cancellation_reason', $emag_order->cancellationReason ?? '' );
		$customer = $emag_order->raw['customer'] ?? array();
		$details  = $emag_order->raw['details'] ?? array();
		$allowed  = $emag_order->raw['enforced_vendor_courier_accounts'] ?? null;
		$locker   = is_array( $details ) ? ( $details['locker_id'] ?? '' ) : '';
		$order->update_meta_data( '_emag_order_type', (string) $emag_order->type );
		$order->update_meta_data( '_emag_payment_mode_id', (string) $emag_order->paymentModeId );
		$order->update_meta_data( '_emag_payment_status', (string) (int) filter_var( $emag_order->raw['payment_status'] ?? 0, FILTER_VALIDATE_INT ) );
		$order->update_meta_data( '_emag_shipping_locality_id', is_array( $customer ) ? (string) (int) filter_var( $customer['shipping_locality_id'] ?? 0, FILTER_VALIDATE_INT ) : '' );
		$order->update_meta_data( '_emag_locker_id', is_string( $locker ) ? $locker : '' );
		$order->update_meta_data( '_emag_enforced_couriers', is_array( $allowed ) ? $allowed : '' );
		$order->update_meta_data( '_emag_raw_payload_hash', $payload_hash );
	}

	/**
	 * Serialise voucher DTOs into a meta-friendly array.
	 *
	 * @param array<int, mixed> $vouchers List of {@see Voucher}.
	 *
	 * @return list<array<string, mixed>>
	 */
	private function vouchersMeta( array $vouchers ): array {
		$out = array();
		foreach ( $vouchers as $voucher ) {
			if ( ! $voucher instanceof Voucher ) {
				continue;
			}
			$out[] = array(
				'id'             => $voucher->id,
				'voucher_name'   => $voucher->voucherName,
				'sale_price'     => $voucher->salePrice,
				'sale_price_vat' => $voucher->salePriceVat,
				'offered_by'     => $voucher->offeredBy,
				'status'         => $voucher->status,
			);
		}
		return $out;
	}

	/**
	 * SHA-256 of the raw order payload (sorted for stability).
	 *
	 * @param array<string, mixed> $raw Raw payload.
	 *
	 * @return string
	 */
	private function hashPayload( array $raw ): string {
		ksort( $raw );
		$json = wp_json_encode( $raw );
		if ( ! is_string( $json ) ) {
			$json = '';
		}
		return hash( 'sha256', $json );
	}
}
