<?php
/**
 * Exception raised when the DI container cannot resolve a binding.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Container;

use AppForge\EmagWooCommerce\Exceptions\ConfigurationException;

/**
 * Thrown by {@see Container::get()} when no binding is registered for an id.
 */
final class NotFoundException extends ConfigurationException {

	/**
	 * Build an exception describing a missing container binding.
	 *
	 * @param string $id Binding identifier that could not be resolved.
	 * @return self
	 */
	public static function forId( string $id ): self {
		return new self( sprintf( 'No binding registered for "%s".', $id ) );
	}
}
