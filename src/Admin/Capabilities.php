<?php
/**
 * Permission for the eMAG admin screens.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Admin;

/**
 * Shared WooCommerce admin capability.
 */
final class Capabilities {
	/** Access to marketplace settings and operations. */
	public const CAP = 'manage_woocommerce';
}
