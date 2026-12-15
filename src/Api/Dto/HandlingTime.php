<?php
/**
 * HandlingTime DTO for the `handling_time/read` reference resource.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Api\Dto;

/**
 * Immutable representation of an eMAG handling-time option.
 *
 * `$value` is the lead time in days; `$name` is the human-readable
 * label eMAG surfaces alongside it.
 */
final readonly class HandlingTime {

	/**
	 * Construct a HandlingTime DTO.
	 *
	 * @param int    $id    Handling-time id.
	 * @param int    $value Lead time in days.
	 * @param string $name  Display name.
	 */
	public function __construct(
		public int $id,
		public int $value,
		public string $name,
	) {
	}

	/**
	 * Build a HandlingTime from a loosely-typed API row.
	 *
	 * @param array<string, mixed> $row Row extracted from the envelope.
	 *
	 * @return self
	 */
	public static function fromApiRow( array $row ): self {
		$id_raw = $row['id'] ?? 0;
		$id     = is_scalar( $id_raw ) ? (int) $id_raw : 0;

		$value_raw = $row['value'] ?? 0;
		$value     = is_scalar( $value_raw ) ? (int) $value_raw : 0;

		$name_raw = $row['name'] ?? '';
		$name     = is_scalar( $name_raw ) ? (string) $name_raw : '';

		return new self( $id, $value, $name );
	}
}
