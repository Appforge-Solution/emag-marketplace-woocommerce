<?php
/**
 * Exception raised when an eMAG account is not active.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Exceptions;

/**
 * Signals that a targeted eMAG account is disabled or otherwise unusable.
 */
final class AccountInactiveException extends EmagException {

}
