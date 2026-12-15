<?php
/**
 * CRUD gateway for marketplace account rows with encrypted credentials.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Accounts;

use AppForge\EmagWooCommerce\Enums\Platform;
use AppForge\EmagWooCommerce\Support\Encryption;
use DateTimeImmutable;
use Exception;
use wpdb;

/**
 * Repository for the `emag_accounts` table.
 *
 * All writes run account passwords through {@see Encryption::encrypt()}
 * so plaintext credentials never hit the database. Reads hydrate a
 * fully-decrypted {@see Account}; callers treat the `password` field
 * as ephemeral and pass it straight to the outbound eMAG HTTP client.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties that are part of the public Account contract.
 * phpcs:disable WordPress.DB.DirectDatabaseQuery -- Custom table requires direct wpdb access; no WP cache applies.
 * phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is composed from $wpdb->prefix, not user input.
 */
class AccountRepository {

	/**
	 * Database handle.
	 *
	 * @var wpdb
	 */
	private wpdb $wpdb;

	/**
	 * Encryption helper used to round-trip credentials.
	 *
	 * @var Encryption
	 */
	private Encryption $encryption;

	/**
	 * Construct the repository.
	 *
	 * @param wpdb       $wpdb       Database handle.
	 * @param Encryption $encryption Encryption helper.
	 */
	public function __construct( wpdb $wpdb, Encryption $encryption ) {
		$this->wpdb       = $wpdb;
		$this->encryption = $encryption;
	}

	/**
	 * Insert a new account row and return the new id.
	 *
	 * @param Account $account Account to persist.
	 *
	 * @return int Newly-assigned primary key.
	 */
	public function create( Account $account ): int {
		$now = $this->nowString();

		$data = array(
			'name'                  => $account->name,
			'platform'              => $account->platform->value,
			'username'              => $account->username,
			'password_encrypted'    => $this->encryption->encrypt( $account->password ),
			'is_active'             => $account->isActive ? 1 : 0,
			'default_vat_id'        => $account->defaultVatId,
			'default_handling_time' => $account->defaultHandlingTime,
			'source_language'       => $account->sourceLanguage,
			'timezone'              => $account->timezone,
			'created_at'            => $now,
			'updated_at'            => $now,
		);

		$this->wpdb->insert( $this->tableName(), $data );
		return (int) $this->wpdb->insert_id;
	}

	/**
	 * Update an existing account row, replacing the stored password.
	 *
	 * @param Account $account Account to update; must carry an id.
	 *
	 * @return void
	 */
	public function update( Account $account ): void {
		$id = $account->id;
		if ( null === $id ) {
			return;
		}

		$data = array(
			'name'                  => $account->name,
			'platform'              => $account->platform->value,
			'username'              => $account->username,
			'password_encrypted'    => $this->encryption->encrypt( $account->password ),
			'is_active'             => $account->isActive ? 1 : 0,
			'default_vat_id'        => $account->defaultVatId,
			'default_handling_time' => $account->defaultHandlingTime,
			'source_language'       => $account->sourceLanguage,
			'timezone'              => $account->timezone,
			'updated_at'            => $this->nowString(),
		);

		$this->wpdb->update( $this->tableName(), $data, array( 'id' => $id ) );
	}

	/**
	 * Update an existing account row without touching the stored password.
	 *
	 * Used by the edit-account admin form when the operator leaves the
	 * password field blank and expects the previously-stored credential
	 * to be retained.
	 *
	 * @param Account $account Account to update; must carry an id.
	 *
	 * @return void
	 */
	public function updateWithoutPassword( Account $account ): void {
		$id = $account->id;
		if ( null === $id ) {
			return;
		}

		$data = array(
			'name'                  => $account->name,
			'platform'              => $account->platform->value,
			'username'              => $account->username,
			'is_active'             => $account->isActive ? 1 : 0,
			'default_vat_id'        => $account->defaultVatId,
			'default_handling_time' => $account->defaultHandlingTime,
			'source_language'       => $account->sourceLanguage,
			'timezone'              => $account->timezone,
			'updated_at'            => $this->nowString(),
		);

		$this->wpdb->update( $this->tableName(), $data, array( 'id' => $id ) );
	}

	/**
	 * Delete an account row by id.
	 *
	 * @param int $id Primary key.
	 *
	 * @return void
	 */
	public function delete( int $id ): void {
		$this->wpdb->delete( $this->tableName(), array( 'id' => $id ) );
	}

	/**
	 * Load an account by primary key.
	 *
	 * @param int $id Primary key.
	 *
	 * @return Account|null
	 */
	public function find( int $id ): ?Account {
		$sql = $this->wpdb->prepare( 'SELECT * FROM %i WHERE id = %d LIMIT 1', $this->tableName(), $id );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql was just produced by $wpdb->prepare().
		$row = $this->wpdb->get_row( $sql, ARRAY_A );

		if ( ! is_array( $row ) ) {
			return null;
		}

		return $this->hydrate( $row );
	}

	/**
	 * Load an account by its unique (platform, username) pair.
	 *
	 * @param Platform $platform Platform identifier.
	 * @param string   $username Account login.
	 *
	 * @return Account|null
	 */
	public function findByPlatformAndUsername( Platform $platform, string $username ): ?Account {
		$sql = $this->wpdb->prepare( 'SELECT * FROM %i WHERE platform = %s AND username = %s LIMIT 1', $this->tableName(), $platform->value, $username );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql was just produced by $wpdb->prepare().
		$row = $this->wpdb->get_row( $sql, ARRAY_A );

		if ( ! is_array( $row ) ) {
			return null;
		}

		return $this->hydrate( $row );
	}

	/**
	 * Load every active account.
	 *
	 * @return list<Account>
	 */
	public function allActive(): array {
		$sql = $this->wpdb->prepare( 'SELECT * FROM %i WHERE is_active = 1 ORDER BY id ASC', $this->tableName() );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Query is a literal SELECT with no user input.
		$rows = $this->wpdb->get_results( $sql, ARRAY_A );

		return $this->hydrateAll( is_array( $rows ) ? $rows : array() );
	}

	/**
	 * Load every account, active or not.
	 *
	 * @return list<Account>
	 */
	public function all(): array {
		$sql = $this->wpdb->prepare( 'SELECT * FROM %i ORDER BY id ASC', $this->tableName() );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Query is a literal SELECT with no user input.
		$rows = $this->wpdb->get_results( $sql, ARRAY_A );

		return $this->hydrateAll( is_array( $rows ) ? $rows : array() );
	}

	/**
	 * Hydrate a list of DB rows into Account instances.
	 *
	 * @param array<int, mixed> $rows Raw rows returned by wpdb.
	 *
	 * @return list<Account>
	 */
	private function hydrateAll( array $rows ): array {
		$accounts = array();
		foreach ( $rows as $row ) {
			if ( is_array( $row ) ) {
				$accounts[] = $this->hydrate( $row );
			}
		}
		return $accounts;
	}

	/**
	 * Convert a DB row into an {@see Account}, decrypting the password.
	 *
	 * @param array<string, mixed> $row Row fetched from the accounts table.
	 *
	 * @return Account
	 */
	private function hydrate( array $row ): Account {
		$password_raw = $row['password_encrypted'] ?? null;
		$password     = is_string( $password_raw ) && '' !== $password_raw
			? $this->encryption->decrypt( $password_raw )
			: '';

		$platform    = Platform::from( $this->scalarString( $row['platform'] ?? null ) );
		$id_raw      = $row['id'] ?? null;
		$vat_raw     = $row['default_vat_id'] ?? null;
		$source_lang = $row['source_language'] ?? null;
		$tz          = $this->scalarString( $row['timezone'] ?? null );

		return new Account(
			is_scalar( $id_raw ) ? (int) $id_raw : null,
			$this->scalarString( $row['name'] ?? null ),
			$platform,
			$this->scalarString( $row['username'] ?? null ),
			$password,
			1 === $this->scalarInt( $row['is_active'] ?? null ),
			is_scalar( $vat_raw ) ? (int) $vat_raw : null,
			$this->scalarInt( $row['default_handling_time'] ?? null, 1 ),
			is_string( $source_lang ) && '' !== $source_lang ? $source_lang : null,
			'' !== $tz ? $tz : 'UTC',
			$this->parseDateTime( $row['created_at'] ?? null ),
			$this->parseDateTime( $row['updated_at'] ?? null ),
		);
	}

	/**
	 * Coerce a mixed value into a string, defaulting to empty.
	 *
	 * @param mixed $raw Value from a row column.
	 *
	 * @return string
	 */
	private function scalarString( mixed $raw ): string {
		return is_scalar( $raw ) ? (string) $raw : '';
	}

	/**
	 * Coerce a mixed value into an int, with a caller-supplied fallback.
	 *
	 * @param mixed $raw      Value from a row column.
	 * @param int   $fallback Value returned when the input is not scalar.
	 *
	 * @return int
	 */
	private function scalarInt( mixed $raw, int $fallback = 0 ): int {
		return is_scalar( $raw ) ? (int) $raw : $fallback;
	}

	/**
	 * Parse a MySQL DATETIME string into a DateTimeImmutable, defensively.
	 *
	 * @param mixed $raw Raw value from a row column.
	 *
	 * @return DateTimeImmutable|null
	 */
	private function parseDateTime( mixed $raw ): ?DateTimeImmutable {
		if ( ! is_string( $raw ) || '' === $raw ) {
			return null;
		}
		try {
			return new DateTimeImmutable( $raw );
		} catch ( Exception $e ) {
			unset( $e );
			return null;
		}
	}

	/**
	 * Return the current UTC timestamp formatted for MySQL DATETIME.
	 *
	 * @return string
	 */
	private function nowString(): string {
		return gmdate( 'Y-m-d H:i:s' );
	}

	/**
	 * Fully-qualified name of the accounts table.
	 *
	 * @return string
	 */
	private function tableName(): string {
		return $this->wpdb->prefix . 'emag_accounts';
	}
}
