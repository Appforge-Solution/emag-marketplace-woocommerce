<?php
/**
 * AES-256-GCM encryption helper for credentials at rest.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Support;

use AppForge\EmagWooCommerce\Exceptions\ConfigurationException;
use JsonSerializable;
use LogicException;
use SensitiveParameter;
use WeakMap;

/**
 * Symmetric encryption helper using AES-256-GCM.
 *
 * Used to encrypt eMAG account credentials before they are persisted.
 * Produces an authenticated, self-contained base64 envelope of the form
 * `IV || TAG || CIPHERTEXT`, so tampering is detected on decrypt.
 *
 * The raw key lives in a private WeakMap vault, never in a property:
 * dumps and json_encode() show it redacted and serialize() throws.
 */
final class Encryption implements JsonSerializable {

	/**
	 * Raw keys keyed by their helper object.
	 *
	 * @var WeakMap<self, string>|null
	 */
	private static ?WeakMap $vault = null;

	/**
	 * OpenSSL cipher identifier.
	 *
	 * @var string
	 */
	private const CIPHER = 'aes-256-gcm';

	/**
	 * Initialization vector length in bytes (standard for GCM).
	 *
	 * @var int
	 */
	private const IV_LENGTH = 12;

	/**
	 * Authentication tag length in bytes.
	 *
	 * @var int
	 */
	private const TAG_LENGTH = 16;

	/**
	 * Construct with a 32-byte (AES-256) key.
	 *
	 * @param string $key Raw 32-byte key material.
	 *
	 * @throws ConfigurationException When the key is not exactly 32 bytes.
	 */
	public function __construct( #[SensitiveParameter] string $key ) {
		if ( strlen( $key ) !== 32 ) {
			throw new ConfigurationException( 'Encryption key must be exactly 32 bytes.' );
		}
		self::vault()[ $this ] = $key;
	}

	/**
	 * Dump-safe representation with the key redacted.
	 *
	 * @return array<string, string>
	 */
	public function __debugInfo(): array {
		return array(
			'cipher' => self::CIPHER,
			'key'    => '[redacted]',
		);
	}

	/**
	 * JSON representation with the key redacted.
	 *
	 * @return array<string, string>
	 */
	public function jsonSerialize(): array {
		return $this->__debugInfo();
	}

	/**
	 * The key must never be serialized.
	 *
	 * @return never
	 *
	 * @throws LogicException Always.
	 */
	public function __serialize(): array {
		throw new LogicException( 'The encryption helper holds the raw key and cannot be serialized.' );
	}

	/**
	 * The helper cannot be restored from serialized data.
	 *
	 * @param array<string, mixed> $data Ignored data.
	 * @return void
	 *
	 * @throws LogicException Always.
	 */
	public function __unserialize( array $data ): void {
		throw new LogicException( 'The encryption helper cannot be unserialized.' );
	}

	/**
	 * A clone would lose its vaulted key.
	 *
	 * @return void
	 *
	 * @throws LogicException Always.
	 */
	public function __clone(): void {
		throw new LogicException( 'The encryption helper cannot be cloned.' );
	}

	/**
	 * Encrypt plaintext and return a base64-encoded envelope.
	 *
	 * @param string $plaintext Value to encrypt.
	 * @return string Base64-encoded `IV || TAG || CIPHERTEXT` envelope.
	 *
	 * @throws ConfigurationException When the underlying OpenSSL call fails.
	 */
	public function encrypt( string $plaintext ): string {
		$iv         = random_bytes( self::IV_LENGTH );
		$tag        = '';
		$ciphertext = openssl_encrypt(
			$plaintext,
			self::CIPHER,
			$this->key(),
			OPENSSL_RAW_DATA,
			$iv,
			$tag,
			'',
			self::TAG_LENGTH
		);

		if ( false === $ciphertext ) {
			throw new ConfigurationException( 'Encryption failed.' );
		}

		// Envelope-encoding ciphertext for storage, not obfuscation.
		return base64_encode( $iv . $tag . $ciphertext ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}

	/**
	 * Decrypt a base64-encoded envelope produced by {@see self::encrypt()}.
	 *
	 * @param string $payload Base64-encoded `IV || TAG || CIPHERTEXT` envelope.
	 * @return string Original plaintext.
	 *
	 * @throws ConfigurationException When the payload is malformed, the key
	 *                                does not match, or the ciphertext has
	 *                                been tampered with.
	 */
	public function decrypt( string $payload ): string {
		// Envelope-decoding ciphertext for storage, not obfuscation.
		$raw = base64_decode( $payload, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		if ( false === $raw || strlen( $raw ) < self::IV_LENGTH + self::TAG_LENGTH ) {
			throw new ConfigurationException( 'Ciphertext is malformed.' );
		}

		$iv         = substr( $raw, 0, self::IV_LENGTH );
		$tag        = substr( $raw, self::IV_LENGTH, self::TAG_LENGTH );
		$ciphertext = substr( $raw, self::IV_LENGTH + self::TAG_LENGTH );

		$plaintext = openssl_decrypt(
			$ciphertext,
			self::CIPHER,
			$this->key(),
			OPENSSL_RAW_DATA,
			$iv,
			$tag
		);

		if ( false === $plaintext ) {
			throw new ConfigurationException( 'Decryption failed (key mismatch or tampered ciphertext).' );
		}

		return $plaintext;
	}

	/**
	 * The vaulted raw key.
	 *
	 * @return string
	 *
	 * @throws LogicException When the key is missing.
	 */
	private function key(): string {
		return self::vault()[ $this ] ?? throw new LogicException( 'The encryption helper lost its key.' );
	}

	/**
	 * The key vault.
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
