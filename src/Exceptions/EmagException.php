<?php
/**
 * Root exception for the eMAG WooCommerce plugin.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Exceptions;

use RuntimeException;

/**
 * Base class for all plugin-specific exceptions.
 *
 * Extending a dedicated root lets callers catch every plugin error with
 * a single type without accidentally swallowing unrelated runtime errors.
 */
class EmagException extends RuntimeException {

}
