<?php
/**
 * Downloads and caches AWB PDFs under wp-content/uploads/.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Shipping;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\Resource\AwbClient;
/**
 * Return the authenticated label in memory. Never cache customer data in uploads.
 */
class PdfDownloader {

	/**
	 * Construct the downloader.
	 *
	 * @param AwbClient $awb Label client.
	 */
	public function __construct( private readonly AwbClient $awb ) {}

	/**
	 * Fetch verified PDF bytes.
	 *
	 * @param Account $account Marketplace account.
	 * @param int     $awb_id Barcode id.
	 * @return string
	 */
	public function download( Account $account, int $awb_id ): string {
		return $this->awb->readPdf( $account, $awb_id );
	}
}
