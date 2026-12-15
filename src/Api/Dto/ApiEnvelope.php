<?php
/**
 * EMag API response envelope DTO.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\Dto;

/**
 * Immutable representation of the standard eMAG response envelope.
 *
 * EMag always returns a JSON object of the shape
 * `{ "isError": bool, "messages": [...], "errors": [...], "results": [...] }`.
 * This DTO normalises the payload and tolerates partial/unknown shapes.
 */
final readonly class ApiEnvelope {

	/**
	 * Construct an envelope DTO.
	 *
	 * @param bool  $isError  Whether the envelope carries an error.
	 * @param array $messages Messages accompanying the response.
	 * @phpstan-param list<string> $messages
	 * @param array $errors   Arbitrary error payload returned by the API.
	 * @phpstan-param list<mixed> $errors
	 * @param array $results  List of result rows.
	 * @phpstan-param list<array<string, mixed>> $results
	 */
	public function __construct(
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly DTO property name is part of the public contract.
		public bool $isError,
		public array $messages,
		public array $errors,
		public array $results,
	) {
	}

	/**
	 * Build an ApiEnvelope from a loosely-typed decoded JSON array.
	 *
	 * Only explicit boolean false indicates success; non-array rows inside
	 * `results` are discarded so callers always see a `list<array>`.
	 *
	 * @param array<string, mixed> $payload Decoded JSON body.
	 *
	 * @return self
	 */
	public static function fromArray( array $payload ): self {
		$is_error_raw = $payload['isError'] ?? true;
		$is_error     = false !== $is_error_raw;

		$messages_raw = $payload['messages'] ?? array( $payload['message'] ?? null );
		$messages     = array();
		if ( is_array( $messages_raw ) ) {
			foreach ( $messages_raw as $message ) {
				if ( is_scalar( $message ) ) {
					$messages[] = (string) $message;
				}
			}
		}

		$errors_raw = $payload['errors'] ?? array();
		$errors     = is_array( $errors_raw ) ? array_values( $errors_raw ) : array();

		$results_raw = $payload['results'] ?? $payload['invoices'] ?? array();
		$results     = array();
		if ( is_array( $results_raw ) ) {
			$results_raw = $results_raw['invoices'] ?? $results_raw;
			if ( ! is_array( $results_raw ) ) {
				$results_raw = array();
			} elseif ( ! array_is_list( $results_raw ) ) {
				$results_raw = array( $results_raw );
			}
			foreach ( $results_raw as $row ) {
				if ( is_array( $row ) ) {
					// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline @var hint narrowing the row shape for PHPStan.
					/** @var array<string, mixed> $row */
					$results[] = $row;
				}
			}
		}

		return new self( $is_error, $messages, $errors, $results );
	}
}
