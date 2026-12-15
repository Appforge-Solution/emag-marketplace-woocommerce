<?php

declare(strict_types=1);

defined( 'ABSPATH' ) || define( 'ABSPATH', __DIR__ . '/' );

require_once __DIR__ . '/../vendor/autoload.php';

// WordPress-style row output constants normally defined by wp-db.
if ( ! defined( 'ARRAY_A' ) ) {
	define( 'ARRAY_A', 'ARRAY_A' );
}
if ( ! defined( 'OBJECT' ) ) {
	define( 'OBJECT', 'OBJECT' );
}

// Minimal stub for WP_List_Table so admin unit tests can instantiate
// pages that depend on the admin list table class. The real class is
// loaded from wp-admin/includes in production.
if ( ! class_exists( 'WP_List_Table' ) ) {
	class WP_List_Table {
		/** @var array<int, mixed> */
		public array $items = array();

		/** @var array<int, mixed> */
		public array $_column_headers = array();

		/**
		 * @param array<string, mixed> $args
		 */
		public function __construct( array $args = array() ) {
		}

		/**
		 * @return array<string, string>
		 */
		public function get_columns(): array {
			return array();
		}

		public function prepare_items(): void {
		}

		public function display(): void {
			echo '<table class="wp-list-table">';
			foreach ( $this->items as $item ) {
				echo '<tr>';
				if ( is_array( $item ) ) {
					foreach ( $item as $value ) {
						if ( is_bool( $value ) ) {
							echo '<td>' . ( $value ? '1' : '0' ) . '</td>';
						} else {
							echo '<td>' . htmlspecialchars( (string) $value, ENT_QUOTES ) . '</td>';
						}
					}
				}
				echo '</tr>';
			}
			echo '</table>';
		}

		/**
		 * @param array<string, string> $actions
		 */
		public function row_actions( array $actions, bool $always_visible = false ): string {
			return '<div class="row-actions">' . implode( ' | ', $actions ) . '</div>';
		}
	}
}

// Minimal stub for WooCommerce's WC_Product so catalog unit tests can
// instantiate product doubles without booting WooCommerce. The real
// class is provided by WooCommerce at runtime; PHPStan sees it through
// woocommerce-stubs.
if ( ! class_exists( 'WC_Product' ) ) {
	class WC_Product {
		public function get_id(): int {
			return 0;
		}
	}
}

// Minimal stub for WC_Order so Orders unit tests can type-hint against
// it without booting WooCommerce. Tests typically interact with
// WcOrderStub (extends this stub) via Brain Monkey function aliases.
if ( ! class_exists( 'WC_Order' ) ) {
	class WC_Order {
		public int $stub_id = 0;

		public function get_id(): int {
			return $this->stub_id;
		}

		public function get_meta( string $key, bool $single = true, string $context = 'view' ): mixed {
			return '';
		}

		public function update_meta_data( string $key, mixed $value ): void {
		}

		public function delete_meta_data( string $key ): void {
		}

		public function save(): int {
			return $this->stub_id;
		}

		public function set_status( string $status ): void {
		}

		public function get_items( string $type = 'line_item' ): array {
			return array();
		}

		public function remove_item( int $item_id ): void {
		}

		/**
		 * @param array<string, mixed> $args
		 */
		public function add_product( mixed $product, int $qty = 1, array $args = array() ): int {
			return 0;
		}

		public function add_item( mixed $item ): void {
		}

		public function set_billing_first_name( string $v ): void {
		}

		public function set_billing_last_name( string $v ): void {
		}

		public function set_billing_email( string $v ): void {
		}

		public function set_billing_phone( string $v ): void {
		}

		public function set_billing_country( string $v ): void {
		}

		public function set_billing_city( string $v ): void {
		}

		public function set_billing_address_1( string $v ): void {
		}

		public function set_billing_postcode( string $v ): void {
		}

		public function set_billing_company( string $v ): void {
		}

		public function set_shipping_first_name( string $v ): void {
		}

		public function set_shipping_last_name( string $v ): void {
		}

		public function set_shipping_country( string $v ): void {
		}

		public function set_shipping_city( string $v ): void {
		}

		public function set_shipping_address_1( string $v ): void {
		}

		public function set_shipping_postcode( string $v ): void {
		}

		public function set_shipping_phone( string $v ): void {
		}
	}
}

if ( ! class_exists( 'WC_Order_Item_Product' ) ) {
	class WC_Order_Item_Product {
		public string $stub_name = '';

		public int $stub_quantity = 0;

		public string $stub_total = '0';

		public string $stub_subtotal = '0';

		public function set_name( string $v ): void {
			$this->stub_name = $v;
		}

		public function set_quantity( int $v ): void {
			$this->stub_quantity = $v;
		}

		public function set_total( string $v ): void {
			$this->stub_total = $v;
		}

		public function set_subtotal( string $v ): void {
			$this->stub_subtotal = $v;
		}

		public function get_name(): string {
			return $this->stub_name;
		}

		public function get_total(): string {
			return $this->stub_total;
		}
	}
}

if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		public string $code = '';

		public string $message = '';

		/** @var array<string, mixed> */
		public array $data = array();

		/**
		 * @param array<string, mixed> $data
		 */
		public function __construct( string $code = '', string $message = '', array $data = array() ) {
			$this->code    = $code;
			$this->message = $message;
			$this->data    = $data;
		}

		public function get_error_message(): string {
			return $this->message;
		}
	}
}

if ( ! class_exists( 'WP_REST_Request' ) ) {
	class WP_REST_Request {
		/** @var array<string, string> */
		public array $headers = array();

		/** @var array<string, mixed> */
		public array $params = array();

		/** @var array<string, mixed> */
		public array $json = array();

		public function get_header( string $name ): ?string {
			return $this->headers[ $name ] ?? null;
		}

		public function get_param( string $name ): mixed {
			return $this->params[ $name ] ?? null;
		}

		/**
		 * @return array<string, mixed>
		 */
		public function get_json_params(): array {
			return $this->json;
		}
	}
}

if ( ! class_exists( 'WP_REST_Response' ) ) {
	class WP_REST_Response {
		public mixed $data;

		public int $status;

		public function __construct( mixed $data = null, int $status = 200 ) {
			$this->data   = $data;
			$this->status = $status;
		}

		public function get_data(): mixed {
			return $this->data;
		}

		public function get_status(): int {
			return $this->status;
		}
	}
}

if ( ! class_exists( 'WP_Post' ) ) {
	class WP_Post {
		public int $ID = 0;
	}
}

if ( ! class_exists( 'WC_Order_Item_Shipping' ) ) {
	class WC_Order_Item_Shipping {
		public string $stub_method_title = '';

		public string $stub_total = '0';

		public function set_method_title( string $v ): void {
			$this->stub_method_title = $v;
		}

		public function set_total( string $v ): void {
			$this->stub_total = $v;
		}

		public function get_name(): string {
			return $this->stub_method_title;
		}

		public function get_total(): string {
			return $this->stub_total;
		}
	}
}

// Minimal stub for WordPress's wpdb class so unit tests can mock it
// without booting a full WP environment. The real class is provided by
// WordPress at runtime; PHPStan sees it through wordpress-stubs.
if ( ! class_exists( 'wpdb' ) ) {
	class wpdb {
		public string $prefix = 'wp_';

		public ?int $insert_id = null;

		public function get_charset_collate(): string {
			return '';
		}

		/**
		 * @param array<int|string, mixed> $args
		 */
		public function query( string $query, array $args = array() ): int|bool {
			return 0;
		}

		/**
		 * @param array<string, mixed>     $data
		 * @param array<int, string>|string $format
		 */
		public function insert( string $table, array $data, array|string $format = array() ): int|false {
			return 1;
		}

		/**
		 * @param array<string, mixed>     $data
		 * @param array<string, mixed>     $where
		 * @param array<int, string>|string $format
		 * @param array<int, string>|string $where_format
		 */
		public function update( string $table, array $data, array $where, array|string $format = array(), array|string $where_format = array() ): int|false {
			return 1;
		}

		/**
		 * @param array<string, mixed>     $data
		 * @param array<int, string>|string $format
		 */
		public function replace( string $table, array $data, array|string $format = array() ): int|false {
			return 1;
		}

		/**
		 * @param array<string, mixed>     $where
		 * @param array<int, string>|string $where_format
		 */
		public function delete( string $table, array $where, array|string $where_format = array() ): int|false {
			return 1;
		}

		/**
		 * @param array<int|string, mixed> $args
		 */
		public function prepare( string $query, ...$args ): string {
			return $query;
		}

		/**
		 * @return array<string, mixed>|null
		 */
		public function get_row( string $query, string $output = 'OBJECT', int $y = 0 ): mixed {
			return null;
		}

		/**
		 * @return array<int, array<string, mixed>>
		 */
		public function get_results( string $query, string $output = 'OBJECT' ): array {
			return array();
		}
	}
}
