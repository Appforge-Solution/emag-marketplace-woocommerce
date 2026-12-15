<?php
/**
 * WP_List_Table implementation for the Accounts admin screen.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Accounts\Admin;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Accounts\AccountRepository;

// WP_List_Table lives in wp-admin and is not autoloaded.
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Renders the list of marketplace accounts on the Accounts admin page.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly Account DTO properties.
 */
final class AccountsListTable extends \WP_List_Table {

	/**
	 * Accounts repository used to fetch rows.
	 *
	 * @var AccountRepository
	 */
	private AccountRepository $repository;

	/**
	 * Construct the list table.
	 *
	 * @param AccountRepository $repository Accounts repository.
	 */
	public function __construct( AccountRepository $repository ) {
		parent::__construct(
			array(
				'singular' => 'emag-account',
				'plural'   => 'emag-accounts',
				'ajax'     => false,
			)
		);
		$this->repository = $repository;
	}

	/**
	 * Declare the columns rendered by the list table.
	 *
	 * @return array<string, string>
	 */
	public function get_columns(): array {
		return array(
			'name'       => __( 'Name', 'emag-marketplace-woocommerce' ),
			'platform'   => __( 'Platform', 'emag-marketplace-woocommerce' ),
			'username'   => __( 'Username', 'emag-marketplace-woocommerce' ),
			'is_active'  => __( 'Active', 'emag-marketplace-woocommerce' ),
			'created_at' => __( 'Created', 'emag-marketplace-woocommerce' ),
		);
	}

	/**
	 * Load accounts from the repository into the list table.
	 *
	 * @return void
	 */
	public function prepare_items(): void {
		$this->_column_headers = array( $this->get_columns(), array(), array() );
		$accounts              = $this->repository->all();

		$items = array();
		foreach ( $accounts as $account ) {
			$items[] = array(
				'id'         => $account->id,
				'name'       => $account->name,
				'platform'   => $account->platform->label(),
				'username'   => $account->username,
				'is_active'  => $account->isActive,
				'created_at' => null !== $account->createdAt ? $account->createdAt->format( 'Y-m-d H:i' ) : '—',
			);
		}

		$this->items = $items;
	}

	/**
	 * Default column renderer.
	 *
	 * @param array<string, mixed> $item        Row data.
	 * @param string               $column_name Column identifier.
	 *
	 * @return string
	 */
	public function column_default( $item, $column_name ): string { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.MethodNameInvalid
		if ( ! is_array( $item ) ) {
			return '';
		}
		$value = $item[ $column_name ] ?? '';
		if ( is_bool( $value ) ) {
			return $value ? esc_html__( 'Yes', 'emag-marketplace-woocommerce' ) : esc_html__( 'No', 'emag-marketplace-woocommerce' );
		}
		return esc_html( is_scalar( $value ) ? (string) $value : '' );
	}

	/**
	 * Renderer for the "name" column, including row actions.
	 *
	 * @param array<string, mixed> $item Row data.
	 *
	 * @return string
	 */
	public function column_name( array $item ): string { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.MethodNameInvalid
		$id_raw   = $item['id'] ?? 0;
		$id       = is_scalar( $id_raw ) ? (int) $id_raw : 0;
		$base_url = admin_url( 'admin.php' );

		$edit_url = add_query_arg(
			array(
				'page'   => AccountsPage::SLUG,
				'action' => 'edit',
				'id'     => $id,
			),
			$base_url
		);

		$delete_url = wp_nonce_url(
			add_query_arg(
				array(
					'action' => AccountsPage::ACTION_DELETE,
					'id'     => $id,
				),
				admin_url( 'admin-post.php' )
			),
			AccountsPage::ACTION_DELETE
		);

		$test_url = wp_nonce_url(
			add_query_arg(
				array(
					'action' => AccountsPage::ACTION_TEST_CONNECTION,
					'id'     => $id,
				),
				admin_url( 'admin-post.php' )
			),
			AccountsPage::ACTION_TEST_CONNECTION
		);

		$actions = array(
			'edit'   => sprintf( '<a href="%s">%s</a>', esc_url( $edit_url ), esc_html__( 'Edit', 'emag-marketplace-woocommerce' ) ),
			'delete' => sprintf( '<a href="%s" onclick="return confirm(\'%s\');">%s</a>', esc_url( $delete_url ), esc_js( __( 'Delete this account?', 'emag-marketplace-woocommerce' ) ), esc_html__( 'Delete', 'emag-marketplace-woocommerce' ) ),
			'test'   => sprintf( '<a href="%s">%s</a>', esc_url( $test_url ), esc_html__( 'Test connection', 'emag-marketplace-woocommerce' ) ),
		);

		$name = isset( $item['name'] ) && is_scalar( $item['name'] ) ? (string) $item['name'] : '';

		return sprintf(
			'<strong><a href="%s">%s</a></strong>%s',
			esc_url( $edit_url ),
			esc_html( $name ),
			$this->row_actions( $actions )
		);
	}
}
