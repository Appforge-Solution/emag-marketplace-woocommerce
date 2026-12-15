<?php
/**
 * Dependency injection container.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Container;

use Closure;

/**
 * Minimal dependency injection container.
 *
 * Supports three binding modes:
 *  - {@see self::bind()} registers a factory invoked on every resolution.
 *  - {@see self::singleton()} registers a factory whose result is memoised.
 *  - {@see self::instance()} stores a pre-built value as-is.
 */
final class Container {

	/**
	 * Factory closures invoked on every {@see self::get()} call.
	 *
	 * @var array<string, Closure>
	 */
	private array $factories = array();

	/**
	 * Factory closures whose resolved value is cached into $instances.
	 *
	 * @var array<string, Closure>
	 */
	private array $singletons = array();

	/**
	 * Concrete values stored against their identifier.
	 *
	 * @var array<string, mixed>
	 */
	private array $instances = array();

	/**
	 * Register a factory that runs on every resolution.
	 *
	 * Overrides any prior singleton or instance registered for the same id.
	 *
	 * @param string  $id      Binding identifier.
	 * @param Closure $factory Factory that receives the container and returns the value.
	 * @return void
	 */
	public function bind( string $id, Closure $factory ): void {
		$this->factories[ $id ] = $factory;
		unset( $this->singletons[ $id ], $this->instances[ $id ] );
	}

	/**
	 * Register a factory whose resolved value is memoised.
	 *
	 * Overrides any prior factory or instance registered for the same id.
	 *
	 * @param string  $id      Binding identifier.
	 * @param Closure $factory Factory that receives the container and returns the value.
	 * @return void
	 */
	public function singleton( string $id, Closure $factory ): void {
		$this->singletons[ $id ] = $factory;
		unset( $this->factories[ $id ], $this->instances[ $id ] );
	}

	/**
	 * Store a pre-built value directly against an identifier.
	 *
	 * Overrides any prior factory or singleton registered for the same id.
	 *
	 * @param string $id    Binding identifier.
	 * @param mixed  $value Value to return on resolution.
	 * @return void
	 */
	public function instance( string $id, mixed $value ): void {
		$this->instances[ $id ] = $value;
		unset( $this->factories[ $id ], $this->singletons[ $id ] );
	}

	/**
	 * Determine whether an id has any registered binding.
	 *
	 * @param string $id Binding identifier.
	 * @return bool True when a factory, singleton, or instance is registered.
	 */
	public function has( string $id ): bool {
		return isset( $this->instances[ $id ] )
			|| isset( $this->singletons[ $id ] )
			|| isset( $this->factories[ $id ] );
	}

	/**
	 * Resolve a binding.
	 *
	 * @param string $id Binding identifier.
	 * @return mixed The resolved value.
	 *
	 * @throws NotFoundException When no binding is registered for the id.
	 */
	public function get( string $id ): mixed {
		if ( array_key_exists( $id, $this->instances ) ) {
			return $this->instances[ $id ];
		}

		if ( isset( $this->singletons[ $id ] ) ) {
			$factory                = $this->singletons[ $id ];
			$this->instances[ $id ] = $factory( $this );

			return $this->instances[ $id ];
		}

		if ( isset( $this->factories[ $id ] ) ) {
			return ( $this->factories[ $id ] )( $this );
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Message is not rendered as HTML; $id is a developer-controlled binding identifier.
		throw NotFoundException::forId( $id );
	}
}
