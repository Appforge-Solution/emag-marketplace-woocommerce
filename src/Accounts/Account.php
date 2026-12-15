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
use JsonSerializable;
use LogicException;
use SensitiveParameter;
use WeakMap;

/**
 * Immutable snapshot of an eMAG / Fashion Days marketplace account.
 *
 * Persisted via {@see AccountRepository}. The plaintext password is
 * kept in a private WeakMap vault, never in an object property, so
 * var_dump(), print_r(), var_export(), Symfony VarDumper and
 * json_encode() cannot expose it and serialize() throws. It stays
 * readable as `$account->password`. The repository encrypts it before
 * writing to the database and decrypts it when hydrating.
 *
 * @property-read string $password Plaintext API password.
 */
final class Account implements JsonSerializable {

	/**
	 * Plaintext passwords keyed by their account object.
	 *
	 * @var WeakMap<self, string>|null
	 */
	private static ?WeakMap $vault = null;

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
		public readonly ?int $id,
		public readonly string $name,
		public readonly Platform $platform,
		public readonly string $username,
		#[SensitiveParameter]
		string $password,
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly property name is part of the public DTO contract.
		public readonly bool $isActive,
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly property name is part of the public DTO contract.
		public readonly ?int $defaultVatId,
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly property name is part of the public DTO contract.
		public readonly int $defaultHandlingTime,
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly property name is part of the public DTO contract.
		public readonly ?string $sourceLanguage,
		public readonly string $timezone,
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly property name is part of the public DTO contract.
		public readonly ?DateTimeImmutable $createdAt,
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Readonly property name is part of the public DTO contract.
		public readonly ?DateTimeImmutable $updatedAt,
	) {
		self::vault()[ $this ] = $password;
	}

	/**
	 * Read the vaulted password as `$account->password`.
	 *
	 * @param string $name Property name.
	 * @return string
	 *
	 * @throws LogicException For any other undefined property.
	 */
	public function __get( string $name ): string {
		if ( 'password' === $name ) {
			return self::vault()[ $this ] ?? throw new LogicException( 'The eMAG account lost its password.' );
		}

		throw new LogicException( 'Undefined account property: ' . $name ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Developer-facing message.
	}

	/**
	 * Report the vaulted password as set.
	 *
	 * @param string $name Property name.
	 * @return bool
	 */
	public function __isset( string $name ): bool {
		return 'password' === $name;
	}

	/**
	 * Accounts are immutable.
	 *
	 * @param string $name  Property name.
	 * @param mixed  $value Ignored value.
	 * @return never
	 *
	 * @throws LogicException Always.
	 */
	public function __set( string $name, mixed $value ): never {
		throw new LogicException( 'eMAG accounts are immutable.' );
	}

	/**
	 * Dump-safe representation with the password redacted.
	 *
	 * @return array<string, mixed>
	 */
	public function __debugInfo(): array {
		// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Immutable account properties.
		return array(
			'id'       => $this->id,
			'name'     => $this->name,
			'platform' => $this->platform->value,
			'username' => $this->username,
			'password' => '[redacted]',
			'isActive' => $this->isActive,
		);
		// phpcs:enable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
	}

	/**
	 * JSON representation with the password redacted.
	 *
	 * @return array<string, mixed>
	 */
	public function jsonSerialize(): array {
		return $this->__debugInfo();
	}

	/**
	 * Accounts hold a plaintext password and must never be serialized.
	 *
	 * @return never
	 *
	 * @throws LogicException Always.
	 */
	public function __serialize(): array {
		throw new LogicException( 'eMAG accounts hold credentials and cannot be serialized.' );
	}

	/**
	 * Accounts cannot be restored from serialized data.
	 *
	 * @param array<string, mixed> $data Ignored data.
	 * @return void
	 *
	 * @throws LogicException Always.
	 */
	public function __unserialize( array $data ): void {
		throw new LogicException( 'eMAG accounts cannot be unserialized.' );
	}

	/**
	 * A clone would lose its vaulted password; use withId() or forConnectionTest().
	 *
	 * @return void
	 *
	 * @throws LogicException Always.
	 */
	public function __clone(): void {
		throw new LogicException( 'eMAG accounts cannot be cloned.' );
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
			$this->__get( 'password' ),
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

	/**
	 * The password vault.
	 *
	 * @return WeakMap<self, string>
	 */
	private static function vault(): WeakMap {
		if ( null === self::$vault ) {
			// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline @var hint for the generic WeakMap instantiation.
			/** @var WeakMap<self, string> $vault */
			$vault       = new WeakMap();
			self::$vault = $vault;
		}

		return self::$vault;
	}
}
