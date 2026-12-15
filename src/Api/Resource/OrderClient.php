<?php
/**
 * Resource client for the `order` endpoints.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\Resource;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClientFactory;

/**
 * Thin wrapper around the `order/{action}` endpoints used by the
 * Orders module: read / save / count / acknowledge / unlockCourier.
 *
 * Like other non-reference resource clients, each call dispatches
 * through the per-account {@see \AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClient}
 * without caching.
 */
class OrderClient {

	/**
	 * Construct the client.
	 *
	 * @param EmagApiClientFactory $factory Factory producing per-account API clients.
	 */
	public function __construct(
		private readonly EmagApiClientFactory $factory,
	) {
	}

	/**
	 * Read a page of orders.
	 *
	 * @param Account              $account  Account whose credentials sign the call.
	 * @param array<string, mixed> $filters  Extra filters merged into the payload.
	 * @param int                  $page     1-based pagination page.
	 * @param int                  $per_page Page size (eMAG caps at 100).
	 *
	 * @return list<array<string, mixed>>
	 */
	public function read( Account $account, array $filters = array(), int $page = 1, int $per_page = 100 ): array {
		$payload = array_merge(
			$filters,
			array(
				'currentPage'  => $page,
				'itemsPerPage' => $per_page,
			)
		);
		return $this->factory->forAccount( $account )->request( 'order', 'read', $payload );
	}

	/**
	 * Fetch `order/count` total.
	 *
	 * @param Account              $account Account whose credentials sign the call.
	 * @param array<string, mixed> $filters Extra filters merged into the payload.
	 *
	 * @return int
	 */
	public function count( Account $account, array $filters = array() ): int {
		$results = $this->factory->forAccount( $account )->request( 'order', 'count', $filters );
		$row     = $results[0] ?? array();
		$count   = $row['noOfItems'] ?? ( $row['count'] ?? 0 );
		return is_scalar( $count ) ? (int) $count : 0;
	}

	/**
	 * Send an `order/save` call.
	 *
	 * @param Account              $account Account whose credentials sign the call.
	 * @param array<string, mixed> $payload Order fields.
	 *
	 * @throws \AppForge\EmagWooCommerce\Exceptions\ApiException On invalid input.
	 * @return array<string, mixed> First result row or an empty array.
	 */
	public function save( Account $account, array $payload ): array {
		if ( 3 !== ( $payload['type'] ?? null ) || ! isset( $payload['id'], $payload['payment_mode_id'] ) || ! in_array( $payload['status'] ?? null, array( 0, 3, 4, 5 ), true ) || ! is_array( $payload['products'] ?? null ) || empty( $payload['products'] ) ) {
			throw new \AppForge\EmagWooCommerce\Exceptions\ApiException( 'Provide the complete seller order. Use acknowledgement for new orders.' );
		}
		foreach ( $payload['products'] as $index => $line ) {
			if ( ! is_array( $line ) || ! isset( $line['quantity'], $line['sale_price'], $line['status'] ) || ! is_numeric( $line['quantity'] ) || $line['quantity'] < 0 ) {
				throw new \AppForge\EmagWooCommerce\Exceptions\ApiException( 'Invalid order product line.' );
			}
			$payload['products'][ $index ]['currency'] ??= $account->platform->defaultCurrency()->value;
		}
		$results = $this->factory->forAccount( $account )->request( 'order', 'save', $payload );
		return $results[0] ?? array();
	}

	/**
	 * Read attachments on either seller or marketplace fulfilled orders.
	 *
	 * @param Account $account Seller.
	 * @param int     $order_id Marketplace order number.
	 * @param int     $order_type Fulfilment type.
	 * @return list<array<string,mixed>>
	 * @throws \InvalidArgumentException On invalid identifiers.
	 */
	public function attachments( Account $account, int $order_id, int $order_type ): array {
		if ( $order_id < 1 || $order_id > 4294967295 || ! in_array( $order_type, array( 2, 3 ), true ) ) {
			throw new \InvalidArgumentException( 'Invalid order or fulfilment type.' );
		}
		return $this->factory->forAccount( $account )->request(
			'order/attachments',
			'read',
			array(
				'order_id'   => $order_id,
				'order_type' => $order_type,
			)
		);
	}

	/**
	 * Supply an invoice or warranty by URL.
	 *
	 * @param Account             $account Seller.
	 * @param array<string,mixed> $document Attachment metadata.
	 * @return list<array<string,mixed>>
	 * @throws \InvalidArgumentException On invalid metadata.
	 */
	public function saveAttachment( Account $account, array $document ): array {
		$type = $document['type'] ?? 1;
		$url  = $document['url'] ?? '';
		if ( ! is_string( $url ) || strlen( $url ) > 1024 || ! filter_var( $url, FILTER_VALIDATE_URL ) || ! preg_match( '~^https?://~i', $url )
			|| ! in_array( $document['order_type'] ?? null, array( 2, 3 ), true ) || ! in_array( $type, array( 1, 3, 4, 8, 10, 11 ), true )
			|| empty( $document['order_id'] ) || ( 3 === $type && empty( $document['order_product_id'] ) ) ) {
			throw new \InvalidArgumentException( 'Check the document URL, fulfilment type and required order identifiers.' );
		}
		return $this->factory->forAccount( $account )->request( 'order/attachments', 'save', array( $document ) );
	}

	/**
	 * Acknowledge an order via `order/acknowledge/{id}`.
	 *
	 * @param Account $account        Account whose credentials sign the call.
	 * @param int     $emag_order_id  eMAG order id to acknowledge.
	 *
	 * @return void
	 */
	public function acknowledge( Account $account, int $emag_order_id ): void {
		$this->factory->forAccount( $account )->request( 'order', 'acknowledge/' . $emag_order_id );
	}

	/**
	 * Unlock the courier on an order via `order/{id}/unlock-courier`.
	 *
	 * @param Account $account        Account whose credentials sign the call.
	 * @param int     $emag_order_id  eMAG order id whose courier lock should be removed.
	 *
	 * @return void
	 */
	public function unlockCourier( Account $account, int $emag_order_id ): void {
		$this->factory->forAccount( $account )->request( 'order', $emag_order_id . '/unlock-courier' );
	}
}
