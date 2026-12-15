<?php
/**
 * Readonly value object for an eMAG / Fashion Days marketplace account.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Accounts;

use AppForge\EmagWooCommerce\Enums\Platform;
use DateTimeImmutable;

/**
 * Immutable snapshot of an eMAG / Fashion Days marketplace account.
 *
 * Persisted via {@see AccountRepository}. The `password` property
 * carries the plaintext credential in memory; the repository is
 * responsible for encrypting it before writing to the database and
 * decrypting it when hydrating.
 */
final readonly class Account {

	/**
	 * Construct an Account value object.
	 *
	 * @param int|null               $id                  Primary key, or null for unsaved rows.
	 * @param string                 $name                Human-readable label for the admin UI.
	 * @param Platform               $platform            Marketplace identifier.
	 * @param string                 $username            API username (account login).
	 * @param string                 $password            Plaintext API password (encrypted at rest).
	 * @param bool                   $isActive            Whether the account is enabled for syncing.
	 * @param int|null               $defaultVatId        Default VAT id applied to synced products.
	 * @param int                    $defaultHandlingTime Default handling time in days.
	 * @param string|null            $sourceLanguage      Optional source language for translations.
	 * @param string                 $timezone            IANA timezone identifier used for timestamps.
	 * @param DateTimeImmutable|null $createdAt           Creation timestamp, or null for unsaved rows.
	 * @param DateTimeImmutable|null $updatedAt           Last-modified timestamp, or null for unsaved rows.
	 */
	public function __construct(
		public ?int $id,
		public string $name,
		public Platform $platform,
		public string $username,
		public string $password,
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly property name is part of the public DTO contract.
		public bool $isActive,
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly property name is part of the public DTO contract.
		public ?int $defaultVatId,
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly property name is part of the public DTO contract.
		public int $defaultHandlingTime,
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly property name is part of the public DTO contract.
		public ?string $sourceLanguage,
		public string $timezone,
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly property name is part of the public DTO contract.
		public ?DateTimeImmutable $createdAt,
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly property name is part of the public DTO contract.
		public ?DateTimeImmutable $updatedAt,
	) {
	}

	/**
	 * Return a copy of this account with the supplied id populated.
	 *
	 * Used after `AccountRepository::create()` to produce a row that
	 * carries the newly-assigned primary key.
	 *
	 * @param int $id Newly-assigned primary key.
	 *
	 * @return self
	 */
	public function withId( int $id ): self {
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Immutable account property.
		return $this->copy( $id, $this->isActive );
	}

	/**
	 * Allow an explicit connection test before enabling scheduled sync.
	 *
	 * @return self
	 */
	public function forConnectionTest(): self {
		return $this->copy( $this->id, true );
	}

	/**
	 * Copy account settings into a new immutable instance.
	 *
	 * @param int|null $id Account id.
	 * @param bool     $active Synchronization flag.
	 * @return self
	 */
	private function copy( ?int $id, bool $active ): self {
		// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Immutable account properties.
		return new self(
			$id,
			$this->name,
			$this->platform,
			$this->username,
			$this->password,
			$active,
			$this->defaultVatId,
			$this->defaultHandlingTime,
			$this->sourceLanguage,
			$this->timezone,
			$this->createdAt,
			$this->updatedAt
		);
		// phpcs:enable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
	}
}
