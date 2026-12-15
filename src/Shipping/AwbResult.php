<?php
/**
 * Readonly DTO representing the result of a successful AWB creation.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Shipping;

/**
 * Captures the eMAG-assigned id, barcode, tracking URL, label URL, and
 * initial status of a newly-created AWB.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly property names are part of the DTO public contract.
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
 */
final readonly class AwbResult {

	/**
	 * Construct the DTO.
	 *
	 * @param int         $emagAwbId  eMAG AWB id.
	 * @param string      $barcode    Barcode / AWB number.
	 * @param string|null $url        Public tracking URL.
	 * @param string|null $labelUrl   Direct label URL (when the courier returns one).
	 * @param string      $status     Status label.
	 */
	public function __construct(
		public int $emagAwbId,
		public string $barcode,
		public ?string $url,
		public ?string $labelUrl,
		public string $status,
	) {
	}
}
