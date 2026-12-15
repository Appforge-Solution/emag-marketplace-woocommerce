<?php
/**
 * Invoicing section rendered inside the eMAG order meta box.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Invoicing\Admin;

use AppForge\EmagWooCommerce\Admin\Capabilities;
use AppForge\EmagWooCommerce\Invoicing\InvoiceMap;
use AppForge\EmagWooCommerce\Invoicing\InvoiceMapRepository;
use WC_Order;

/**
 * Renders the "Invoices" section of the eMAG order meta box .
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties.
 */
final class OrderMetaBoxSection {


	/**
	 * Construct the section.
	 *
	 * @param InvoiceMapRepository $maps   Invoice map repository.
	 */
	public function __construct(
		private readonly InvoiceMapRepository $maps,
	) {
	}

	/**
	 * Render the section.
	 *
	 * @param mixed $order WC_Order instance.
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

		$invoices = $this->maps->findByWcOrderId( $order->get_id() );
		if ( array() === $invoices ) {
			return;
		}

		echo '<hr /><h4>' . esc_html__( 'Invoices', 'emag-marketplace-woocommerce' ) . '</h4>';
		echo '<ul>';
		foreach ( $invoices as $invoice ) {
			$label = InvoiceMap::TYPE_CUSTOMER_INVOICE === $invoice->type
				? esc_html__( 'Customer invoice', 'emag-marketplace-woocommerce' )
				: esc_html__( 'Invoice', 'emag-marketplace-woocommerce' );

			printf( '<li>%s #%s</li>', esc_html( $label ), esc_html( $invoice->emagInvoiceId ) );
		}
		echo '</ul>';
	}
}
