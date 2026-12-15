<?php
/**
 * Exception type thrown for HTTP transport failures.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Http;

use AppForge\EmagWooCommerce\Exceptions\EmagException;

/**
 * Raised by HttpClient implementations when a request cannot be completed.
 */
class HttpException extends EmagException {

}
