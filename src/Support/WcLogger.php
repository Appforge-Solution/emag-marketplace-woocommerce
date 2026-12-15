<?php
/**
 * WooCommerce-backed logger adapter.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Support;

use WC_Logger_Interface;

/**
 * Adapter that forwards log messages to a WooCommerce {@see WC_Logger_Interface}.
 *
 * Every log entry is tagged with a configurable source so records land in a
 * predictable WooCommerce log file.
 */
final class WcLogger implements LoggerInterface {

	/**
	 * Construct the adapter.
	 *
	 * @param WC_Logger_Interface $inner  Underlying WooCommerce logger.
	 * @param string              $source Source tag attached to every entry.
	 */
	public function __construct(
		private readonly WC_Logger_Interface $inner,
		private readonly string $source = 'emag'
	) {
	}

	/**
	 * Log a debug-level message.
	 *
	 * @param string               $message Developer-facing message.
	 * @param array<string, mixed> $context Structured context data.
	 * @return void
	 */
	public function debug( string $message, array $context = array() ): void {
		$this->log( 'debug', $message, $context );
	}

	/**
	 * Log an info-level message.
	 *
	 * @param string               $message Developer-facing message.
	 * @param array<string, mixed> $context Structured context data.
	 * @return void
	 */
	public function info( string $message, array $context = array() ): void {
		$this->log( 'info', $message, $context );
	}

	/**
	 * Log a warning-level message.
	 *
	 * @param string               $message Developer-facing message.
	 * @param array<string, mixed> $context Structured context data.
	 * @return void
	 */
	public function warning( string $message, array $context = array() ): void {
		$this->log( 'warning', $message, $context );
	}

	/**
	 * Log an error-level message.
	 *
	 * @param string               $message Developer-facing message.
	 * @param array<string, mixed> $context Structured context data.
	 * @return void
	 */
	public function error( string $message, array $context = array() ): void {
		$this->log( 'error', $message, $context );
	}

	/**
	 * Log a critical-level message.
	 *
	 * @param string               $message Developer-facing message.
	 * @param array<string, mixed> $context Structured context data.
	 * @return void
	 */
	public function critical( string $message, array $context = array() ): void {
		$this->log( 'critical', $message, $context );
	}

	/**
	 * Forward a message to the WooCommerce logger with the source tag applied.
	 *
	 * @param string               $level   PSR-3 log level name.
	 * @param string               $message Developer-facing message.
	 * @param array<string, mixed> $context Structured context data.
	 * @return void
	 */
	private function log( string $level, string $message, array $context ): void {
		// Remote error text can echo order data. Keep identifiers and status only.
		unset( $context['error'], $context['messages'], $context['payload'], $context['password'], $context['authorization'] );
		$this->inner->log( $level, $message, array( 'source' => $this->source ) + $context );
	}
}
