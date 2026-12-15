<?php
/**
 * Readonly value object aggregating a full eMAG order row.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Orders;

use AppForge\EmagWooCommerce\Enums\EmagOrderStatus;

/**
 * Full order aggregate parsed from one `order/read` row.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly property names are part of the DTO public contract.
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
 */
final readonly class EmagOrder {

	/**
	 * Construct an EmagOrder DTO.
	 *
	 * @param int                  $id                         eMAG order id.
	 * @param EmagOrderStatus      $status                     Order status code.
	 * @param int|null             $paymentModeId              Payment-mode id.
	 * @param string|null          $paymentMode                Payment mode label.
	 * @param string|null          $detailedPaymentMethod      Payment sub-method.
	 * @param string|null          $currency                   ISO currency code.
	 * @param string|null          $date                       Order date (Y-m-d H:i:s).
	 * @param int|null             $type                       Type (FBE=2, etc).
	 * @param int|null             $isComplete                 1 if complete.
	 * @param int|null             $isStorno                   1 if cancelled.
	 * @param string|null          $cancellationReason         Free-text reason.
	 * @param int|null             $cancellationReasonCode     Reason code.
	 * @param float|null           $shippingTax                Shipping tax amount.
	 * @param array<int, mixed>    $shippingTaxVoucherSplit    Shipping tax voucher breakdown.
	 * @param Customer|null        $customer                   Customer block.
	 * @param array<int, mixed>    $products                   Product lines (list of {@see OrderProduct}).
	 * @param array<int, mixed>    $vouchers                   Vouchers applied (list of {@see Voucher}).
	 * @param array<int, mixed>    $attachments                Raw attachments list.
	 * @param array<int, mixed>    $courierAccountsProperties  Courier account properties.
	 * @param array<string, mixed> $raw                        Raw API row for hashing/debugging.
	 *
	 * @phpstan-param list<OrderProduct> $products
	 * @phpstan-param list<Voucher>      $vouchers
	 */
	public function __construct(
		public int $id,
		public EmagOrderStatus $status,
		public ?int $paymentModeId,
		public ?string $paymentMode,
		public ?string $detailedPaymentMethod,
		public ?string $currency,
		public ?string $date,
		public ?int $type,
		public ?int $isComplete,
		public ?int $isStorno,
		public ?string $cancellationReason,
		public ?int $cancellationReasonCode,
		public ?float $shippingTax,
		public array $shippingTaxVoucherSplit,
		public ?Customer $customer,
		public array $products,
		public array $vouchers,
		public array $attachments,
		public array $courierAccountsProperties,
		public array $raw,
	) {
	}

	/**
	 * Hydrate an EmagOrder from an `order/read` row.
	 *
	 * @param array<string, mixed> $row API row.
	 *
	 * @return self
	 */
	public static function fromApiRow( array $row ): self {
		$status_raw = $row['status'] ?? 1;
		$status     = EmagOrderStatus::tryFrom(
			is_scalar( $status_raw ) ? (int) $status_raw : 1
		) ?? EmagOrderStatus::New;

		$products_raw = $row['products'] ?? array();
		$products     = array();
		if ( is_array( $products_raw ) ) {
			foreach ( $products_raw as $item ) {
				if ( is_array( $item ) ) {
					// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint.
					/** @var array<string, mixed> $item */
					$products[] = OrderProduct::fromApiRow( $item );
				}
			}
		}

		$vouchers_raw = $row['vouchers'] ?? array();
		$vouchers     = array();
		if ( is_array( $vouchers_raw ) ) {
			foreach ( $vouchers_raw as $item ) {
				if ( is_array( $item ) ) {
					// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint.
					/** @var array<string, mixed> $item */
					$vouchers[] = Voucher::fromApiRow( $item );
				}
			}
		}

		$customer_raw = $row['customer'] ?? null;
		$customer     = null;
		if ( is_array( $customer_raw ) ) {
			// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline type hint.
			/** @var array<string, mixed> $customer_raw */
			$customer = Customer::fromApiRow( $customer_raw );
		}

		$attachments = $row['attachments'] ?? array();
		$courier     = $row['enforced_vendor_courier_accounts'] ?? $row['courier_accounts'] ?? $row['courier_accounts_properties'] ?? array();
		$split       = $row['shipping_tax_voucher_split'] ?? array();

		return new self(
			self::scalarInt( $row['id'] ?? 0 ),
			$status,
			self::intOrNull( $row['payment_mode_id'] ?? null ),
			self::stringOrNull( $row['payment_mode'] ?? null ),
			self::stringOrNull( $row['detailed_payment_method'] ?? null ),
			self::stringOrNull( $row['currency'] ?? $products[0]->currency ?? null ),
			self::stringOrNull( $row['date'] ?? null ),
			self::intOrNull( $row['type'] ?? null ),
			self::intOrNull( $row['is_complete'] ?? null ),
			self::intOrNull( $row['is_storno'] ?? null ),
			self::stringOrNull( $row['reason_cancellation'] ?? $row['cancellation_reason'] ?? null ),
			self::intOrNull( $row['reason_cancellation'] ?? $row['cancellation_reason_code'] ?? null ),
			self::floatOrNull( $row['shipping_tax'] ?? null ),
			is_array( $split ) ? array_values( $split ) : array(),
			$customer,
			$products,
			$vouchers,
			is_array( $attachments ) ? array_values( $attachments ) : array(),
			is_array( $courier ) ? array_values( $courier ) : array(),
			$row,
		);
	}

	/**
	 * Coerce scalar/null to int or null.
	 *
	 * @param mixed $raw Value.
	 *
	 * @return int|null
	 */
	private static function intOrNull( mixed $raw ): ?int {
		if ( null === $raw || '' === $raw ) {
			return null;
		}
		return is_scalar( $raw ) ? (int) $raw : null;
	}

	/**
	 * Coerce scalar/null to int, defaulting to 0.
	 *
	 * @param mixed $raw Value.
	 *
	 * @return int
	 */
	private static function scalarInt( mixed $raw ): int {
		return is_scalar( $raw ) ? (int) $raw : 0;
	}

	/**
	 * Coerce scalar/null to string or null.
	 *
	 * @param mixed $raw Value.
	 *
	 * @return string|null
	 */
	private static function stringOrNull( mixed $raw ): ?string {
		if ( null === $raw ) {
			return null;
		}
		$s = is_scalar( $raw ) ? (string) $raw : '';
		return '' === $s ? null : $s;
	}

	/**
	 * Coerce scalar/null to float or null.
	 *
	 * @param mixed $raw Value.
	 *
	 * @return float|null
	 */
	private static function floatOrNull( mixed $raw ): ?float {
		if ( null === $raw || '' === $raw ) {
			return null;
		}
		return is_scalar( $raw ) ? (float) $raw : null;
	}
}
