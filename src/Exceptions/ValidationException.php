<?php
/**
 * Exception raised when domain input fails validation.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Exceptions;

/**
 * Aggregates per-field validation errors for a single failing operation.
 */
final class ValidationException extends EmagException {

	/**
	 * Construct a validation exception.
	 *
	 * @param array<string, list<string>> $errors Map of field name to list of error messages.
	 */
	public function __construct( private readonly array $errors ) {
		parent::__construct( 'Validation failed: ' . implode( ', ', array_keys( $errors ) ) );
	}

	/**
	 * Map of field name to list of error messages.
	 *
	 * @return array<string, list<string>>
	 */
	public function errors(): array {
		return $this->errors;
	}
}
