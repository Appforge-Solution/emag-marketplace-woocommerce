<?php
/**
 * Synchronisation status enum for outbound eMAG operations.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Enums;

/**
 * Lifecycle states of a queued sync job (product, offer, stock, etc.).
 */
enum SyncStatus: string {

	case Pending = 'pending';
	case Syncing = 'syncing';
	case Synced  = 'synced';
	case Failed  = 'failed';
	case Skipped = 'skipped';
}
