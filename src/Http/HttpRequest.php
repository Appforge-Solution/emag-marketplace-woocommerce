<?php
/**
 * HTTP request value object used by the plugin's HTTP client.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Http;

use JsonSerializable;
use LogicException;
use SensitiveParameter;
use WeakMap;

/**
 * Immutable request descriptor passed to HttpClient::send().
 *
 * Headers carry the Basic `Authorization` credential, so they live in a
 * private WeakMap vault, never in an object property: dumps and
 * json_encode() show credential headers redacted and serialize() throws.
 * They stay readable as `$request->headers`.
 *
 * @property-read array<string, string> $headers Request headers (name => value).
 */
final class HttpRequest implements JsonSerializable {

	/**
	 * Headers that carry credentials and are redacted in dumps.
	 *
	 * @var list<string>
	 */
	private const SECRET_HEADERS = array( 'authorization', 'proxy-authorization', 'cookie', 'x-api-key' );

	/**
	 * Headers keyed by their request object.
	 *
	 * @var WeakMap<self, array<string, string>>|null
	 */
	private static ?WeakMap $vault = null;

	/**
	 * Construct a new immutable request descriptor.
	 *
	 * @param string                $method         HTTP verb (GET, POST, ...).
	 * @param string                $url            Fully-qualified target URL.
	 * @param array<string, string> $headers        Request headers (name => value).
	 * @param string                $body           Raw request body.
	 * @param int                   $timeoutSeconds Transport timeout in seconds.
	 */
	public function __construct(
		public readonly string $method,
		public readonly string $url,
		#[SensitiveParameter]
		array $headers,
		public readonly string $body,
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Public readonly property name is part of the HTTP client public API contract.
		public readonly int $timeoutSeconds = 30
	) {
		self::vault()[ $this ] = $headers;
	}

	/**
	 * Read the vaulted headers as `$request->headers`.
	 *
	 * @param string $name Property name.
	 * @return array<string, string>
	 *
	 * @throws LogicException For any other undefined property.
	 */
	public function __get( string $name ): array {
		if ( 'headers' === $name ) {
			return self::vault()[ $this ] ?? throw new LogicException( 'The HTTP request lost its headers.' );
		}

		throw new LogicException( 'Undefined request property: ' . $name ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Developer-facing message.
	}

	/**
	 * Report the vaulted headers as set.
	 *
	 * @param string $name Property name.
	 * @return bool
	 */
	public function __isset( string $name ): bool {
		return 'headers' === $name;
	}

	/**
	 * Requests are immutable.
	 *
	 * @param string $name  Property name.
	 * @param mixed  $value Ignored value.
	 * @return never
	 *
	 * @throws LogicException Always.
	 */
	public function __set( string $name, mixed $value ): never {
		throw new LogicException( 'HTTP requests are immutable.' );
	}

	/**
	 * The headers with credential values replaced by "[redacted]".
	 *
	 * @return array<string, string>
	 */
	public function redactedHeaders(): array {
		$headers = array();
		foreach ( $this->__get( 'headers' ) as $name => $value ) {
			$headers[ $name ] = in_array( strtolower( $name ), self::SECRET_HEADERS, true ) ? '[redacted]' : $value;
		}

		return $headers;
	}

	/**
	 * Dump-safe representation with credential headers redacted.
	 *
	 * @return array<string, mixed>
	 */
	public function __debugInfo(): array {
		return array(
			'method'         => $this->method,
			'url'            => $this->url,
			'headers'        => $this->redactedHeaders(),
			'body'           => $this->body,
			'timeoutSeconds' => $this->timeoutSeconds, // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Public API property.
		);
	}

	/**
	 * JSON representation with credential headers redacted.
	 *
	 * @return array<string, mixed>
	 */
	public function jsonSerialize(): array {
		return $this->__debugInfo();
	}

	/**
	 * Requests carry credentials and must never be serialized.
	 *
	 * @return never
	 *
	 * @throws LogicException Always.
	 */
	public function __serialize(): array {
		throw new LogicException( 'HTTP requests carry credentials and cannot be serialized.' );
	}

	/**
	 * Requests cannot be restored from serialized data.
	 *
	 * @param array<string, mixed> $data Ignored data.
	 * @return void
	 *
	 * @throws LogicException Always.
	 */
	public function __unserialize( array $data ): void {
		throw new LogicException( 'HTTP requests cannot be unserialized.' );
	}

	/**
	 * A clone would lose its vaulted headers.
	 *
	 * @return void
	 *
	 * @throws LogicException Always.
	 */
	public function __clone(): void {
		throw new LogicException( 'HTTP requests cannot be cloned.' );
	}

	/**
	 * The header vault.
	 *
	 * @return WeakMap<self, array<string, string>>
	 */
	private static function vault(): WeakMap {
		if ( null === self::$vault ) {
			// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline @var hint for the generic WeakMap instantiation.
			/** @var WeakMap<self, array<string, string>> $vault */
			$vault       = new WeakMap();
			self::$vault = $vault;
		}

		return self::$vault;
	}
}
