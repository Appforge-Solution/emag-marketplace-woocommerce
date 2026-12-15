<?php
/**
 * WP_List_Table implementation for the RMA admin screen.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Rma\Admin;

use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Rma\RmaMap;
use AppForge\EmagWooCommerce\Rma\RmaMapRepository;
use AppForge\EmagWooCommerce\Rma\RmaStatus;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Renders the RMA list table per account with per-row actions.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties.
 */
final class RmaListTable extends \WP_List_Table {

	/**
	 * Maps repository.
	 *
	 * @var RmaMapRepository
	 */
	private RmaMapRepository $maps;

	/**
	 * Accounts repository.
	 *
	 * @var AccountRepository
	 */
	private AccountRepository $accounts;

	/**
	 * Optional account filter.
	 *
	 * @var int|null
	 */
	private ?int $filter_account_id = null;

	/**
	 * Optional status filter.
	 *
	 * @var RmaStatus|null
	 */
	private ?RmaStatus $filter_status = null;

	/**
	 * Construct the table.
	 *
	 * @param RmaMapRepository  $maps     Map repository.
	 * @param AccountRepository $accounts Account repository.
	 */
	public function __construct( RmaMapRepository $maps, AccountRepository $accounts ) {
		parent::__construct(
			array(
				'singular' => 'emag-rma',
				'plural'   => 'emag-rmas',
				'ajax'     => false,
			)
		);
		$this->maps     = $maps;
		$this->accounts = $accounts;
	}

	/**
	 * Set filter criteria.
	 *
	 * @param int|null       $account_id Account filter.
	 * @param RmaStatus|null $status     Status filter.
	 *
	 * @return void
	 */
	public function setFilters( ?int $account_id, ?RmaStatus $status ): void {
		$this->filter_account_id = $account_id;
		$this->filter_status     = $status;
	}

	/**
	 * Column declarations.
	 *
	 * @return array<string, string>
	 */
	public function get_columns(): array {
		return array(
			'account'        => __( 'Account', 'emag-marketplace-woocommerce' ),
			'emag_rma_id'    => __( 'eMAG RMA id', 'emag-marketplace-woocommerce' ),
			'wc_order_id'    => __( 'WC order', 'emag-marketplace-woocommerce' ),
			'status'         => __( 'Status', 'emag-marketplace-woocommerce' ),
			'wc_refund_id'   => __( 'WC refund', 'emag-marketplace-woocommerce' ),
			'last_synced_at' => __( 'Last synced', 'emag-marketplace-woocommerce' ),
		);
	}

	/**
	 * Load rows from the repository.
	 *
	 * @return void
	 */
	public function prepare_items(): void {
		$this->_column_headers = array( $this->get_columns(), array(), array() );

		$items    = array();
		$accounts = $this->accounts->all();
		foreach ( $accounts as $account ) {
			$account_id = $account->id;
			if ( null === $account_id ) {
				continue;
			}
			if ( null !== $this->filter_account_id && $this->filter_account_id !== $account_id ) {
				continue;
			}
			foreach ( $this->maps->listByAccount( $account_id ) as $map ) {
				if ( null !== $this->filter_status && $this->filter_status->value !== $map->status ) {
					continue;
				}
				$status      = RmaStatus::tryFrom( $map->status );
				$status_text = null !== $status ? $status->label() : (string) $map->status;
				$items[]     = array(
					'id'             => $map->id,
					'account'        => $account->name,
					'emag_rma_id'    => $map->emagRmaId,
					'wc_order_id'    => $map->wcOrderId,
					'status'         => $status_text,
					'wc_refund_id'   => $map->wcRefundId ?? '—',
					'last_synced_at' => $map->lastSyncedAt->format( 'Y-m-d H:i' ),
				);
			}
		}

		$this->items = $items;
	}

	/**
	 * Default column renderer.
	 *
	 * @param array<string, mixed> $item        Row data.
	 * @param string               $column_name Column id.
	 *
	 * @return string
	 */
	public function column_default( $item, $column_name ): string { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.MethodNameInvalid
		if ( ! is_array( $item ) ) {
			return '';
		}
		$value = $item[ $column_name ] ?? '';
		return esc_html( is_scalar( $value ) ? (string) $value : '' );
	}

	/**
	 * Renderer for the "emag_rma_id" column with row actions.
	 *
	 * @param array<string, mixed> $item Row data.
	 *
	 * @return string
	 */
	public function column_emag_rma_id( array $item ): string { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.MethodNameInvalid
		$rma_id_raw = $item['emag_rma_id'] ?? 0;
		$rma_id     = is_scalar( $rma_id_raw ) ? (int) $rma_id_raw : 0;
		$id_raw     = $item['id'] ?? 0;
		$id         = is_scalar( $id_raw ) ? (int) $id_raw : 0;

		$refresh = wp_nonce_url(
			add_query_arg(
				array(
					'action'     => RmaPage::ACTION_FORCE_REFRESH,
					'rma_map_id' => $id,
				),
				admin_url( 'admin-post.php' )
			),
			RmaPage::ACTION_FORCE_REFRESH
		);

		$actions = array(
			'refresh' => sprintf(
				'<a href="%s">%s</a>',
				esc_url( $refresh ),
				esc_html__( 'Force refresh', 'emag-marketplace-woocommerce' )
			),
		);

		return sprintf( '<strong>%d</strong>%s', $rma_id, $this->row_actions( $actions ) );
	}
}
