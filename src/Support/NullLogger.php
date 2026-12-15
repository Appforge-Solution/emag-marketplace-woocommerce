<?php
/**
 * Null-object logger implementation.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Support;

/**
 * Logger that discards every message.
 *
 * Used as a safe default when no logging backend is wired up, and in tests
 * where log output would be noise.
 */
final class NullLogger implements LoggerInterface {

	/**
	 * Discard a debug-level message.
	 *
	 * @param string               $message Developer-facing message.
	 * @param array<string, mixed> $context Structured context data.
	 * @return void
	 */
	public function debug( string $message, array $context = array() ): void {
	}

	/**
	 * Discard an info-level message.
	 *
	 * @param string               $message Developer-facing message.
	 * @param array<string, mixed> $context Structured context data.
	 * @return void
	 */
	public function info( string $message, array $context = array() ): void {
	}

	/**
	 * Discard a warning-level message.
	 *
	 * @param string               $message Developer-facing message.
	 * @param array<string, mixed> $context Structured context data.
	 * @return void
	 */
	public function warning( string $message, array $context = array() ): void {
	}

	/**
	 * Discard an error-level message.
	 *
	 * @param string               $message Developer-facing message.
	 * @param array<string, mixed> $context Structured context data.
	 * @return void
	 */
	public function error( string $message, array $context = array() ): void {
	}

	/**
	 * Discard a critical-level message.
	 *
	 * @param string               $message Developer-facing message.
	 * @param array<string, mixed> $context Structured context data.
	 * @return void
	 */
	public function critical( string $message, array $context = array() ): void {
	}
}
