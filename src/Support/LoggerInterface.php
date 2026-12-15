<?php
/**
 * PSR-3-inspired logger interface.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Support;

/**
 * Minimal logger contract used throughout the plugin.
 *
 * Implementations may forward to WooCommerce's logger, a null adapter, or
 * any other backend. Message strings are developer-facing and must remain
 * untranslated.
 */
interface LoggerInterface {

	/**
	 * Log a debug-level message.
	 *
	 * @param string               $message Developer-facing message (not translated).
	 * @param array<string, mixed> $context Structured context data.
	 * @return void
	 */
	public function debug( string $message, array $context = array() ): void;

	/**
	 * Log an info-level message.
	 *
	 * @param string               $message Developer-facing message (not translated).
	 * @param array<string, mixed> $context Structured context data.
	 * @return void
	 */
	public function info( string $message, array $context = array() ): void;

	/**
	 * Log a warning-level message.
	 *
	 * @param string               $message Developer-facing message (not translated).
	 * @param array<string, mixed> $context Structured context data.
	 * @return void
	 */
	public function warning( string $message, array $context = array() ): void;

	/**
	 * Log an error-level message.
	 *
	 * @param string               $message Developer-facing message (not translated).
	 * @param array<string, mixed> $context Structured context data.
	 * @return void
	 */
	public function error( string $message, array $context = array() ): void;

	/**
	 * Log a critical-level message.
	 *
	 * @param string               $message Developer-facing message (not translated).
	 * @param array<string, mixed> $context Structured context data.
	 * @return void
	 */
	public function critical( string $message, array $context = array() ): void;
}
