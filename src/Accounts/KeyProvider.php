<?php
/**
 * Resolves the AES-256 key used to encrypt account credentials at rest.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Accounts;

use AppForge\EmagWooCommerce\Exceptions\ConfigurationException;
use Closure;

/**
 * Provides the 32-byte symmetric key used by {@see \AppForge\EmagWooCommerce\Support\Encryption}.
 *
 * Resolution order:
 *  1. The `EMAG_WC_ENCRYPTION_KEY` PHP constant (if defined via
 *     `wp-config.php`). Accepts either 64 hex characters (decoded
 *     to 32 bytes) or raw 32 bytes.
 *  2. The `emag_wc_encryption_key` wp_options row. Missing on first
 *     call: 32 bytes from `random_bytes()` are generated, base64-
 *     encoded, and stored with `autoload=no`.
 *
 * A constant-reader closure is injected for testability: production
 * code falls back to `defined()` / `constant()`.
 */
final class KeyProvider {

	/**
	 * Option name under which the generated key is persisted.
	 *
	 * @var string
	 */
	public const OPTION_KEY = 'emag_wc_encryption_key';

	/**
	 * Name of the wp-config constant consulted first.
	 *
	 * @var string
	 */
	public const CONSTANT_NAME = 'EMAG_WC_ENCRYPTION_KEY';

	/**
	 * Constant-reader closure. Returns the constant value when defined, null otherwise.
	 *
	 * @var Closure(string): ?string
	 */
	private Closure $constant_reader;

	/**
	 * Cached 32-byte key material after the first successful resolution.
	 *
	 * @var string|null
	 */
	private ?string $cached = null;

	/**
	 * Construct the key provider.
	 *
	 * @param Closure(string): ?string|null $constant_reader Optional reader used to look up PHP constants.
	 *                                                       Defaults to a `defined()`/`constant()` pair.
	 */
	public function __construct( ?Closure $constant_reader = null ) {
		$this->constant_reader = $constant_reader ?? static function ( string $name ): ?string {
			if ( ! defined( $name ) ) {
				return null;
			}
			$value = constant( $name );
			return is_string( $value ) ? $value : null;
		};
	}

	/**
	 * Return the 32-byte encryption key, resolving and caching on first call.
	 *
	 * @return string Raw 32-byte key material.
	 *
	 * @throws ConfigurationException When the configured constant is the wrong size.
	 */
	public function getKey(): string {
		if ( null !== $this->cached ) {
			return $this->cached;
		}

		$constant_value = ( $this->constant_reader )( self::CONSTANT_NAME );
		if ( is_string( $constant_value ) ) {
			$this->cached = $this->decodeConstant( $constant_value );
			return $this->cached;
		}

		$this->cached = $this->resolveFromOption();
		return $this->cached;
	}

	/**
	 * Decode a wp-config constant value into raw 32 bytes.
	 *
	 * @param string $value Constant value as supplied by the reader.
	 *
	 * @return string
	 *
	 * @throws ConfigurationException When the value cannot be interpreted as 32 bytes of key material.
	 */
	private function decodeConstant( string $value ): string {
		if ( 64 === strlen( $value ) && 1 === preg_match( '/^[0-9a-fA-F]{64}$/', $value ) ) {
			$decoded = hex2bin( $value );
			if ( false === $decoded || 32 !== strlen( $decoded ) ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception message is a developer-facing log string, not HTML output.
				throw new ConfigurationException( 'EMAG_WC_ENCRYPTION_KEY could not be hex-decoded to 32 bytes.' );
			}
			return $decoded;
		}

		if ( 32 === strlen( $value ) ) {
			return $value;
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception message is a developer-facing log string, not HTML output.
		throw new ConfigurationException( 'EMAG_WC_ENCRYPTION_KEY must be 64 hex characters or exactly 32 bytes.' );
	}

	/**
	 * Load the key from wp_options, generating and persisting one if absent.
	 *
	 * @return string
	 *
	 * @throws ConfigurationException When a stored option value is malformed.
	 */
	private function resolveFromOption(): string {
		$stored = get_option( self::OPTION_KEY, '' );
		if ( is_string( $stored ) && '' !== $stored ) {
			// Option stores the key base64-encoded for DB safety.
			$decoded = base64_decode( $stored, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
			if ( false === $decoded || 32 !== strlen( $decoded ) ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception message is a developer-facing log string, not HTML output.
				throw new ConfigurationException( 'Stored encryption key is malformed.' );
			}
			return $decoded;
		}

		$generated = random_bytes( 32 );
		// Stored base64-encoded, autoload=no because only background jobs / admin read it.
		update_option( self::OPTION_KEY, base64_encode( $generated ), false ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		return $generated;
	}
}
