<?php
/**
 * Contract tests for Action Scheduler job callback signatures.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Sync;

use AppForge\EmagWooCommerce\Invoicing\Jobs\InvoiceSyncJob;
use AppForge\EmagWooCommerce\Orders\Jobs\OrderSyncJob;
use AppForge\EmagWooCommerce\Rma\Jobs\RmaSyncJob;
use AppForge\EmagWooCommerce\Stock\StockPusher;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use ReflectionNamedType;

/**
 * Guards the hook-facing `run()` signatures of every Action Scheduler
 * job class. A refactor that silently changes the parameter name, type,
 * or arity will trip this test at unit time instead of at runtime when
 * Action Scheduler tries to dispatch.
 */
final class ActionSchedulerContractTest extends TestCase {

	/**
	 * @return array<string, array{class-string, string, string, bool}>
	 */
	public static function jobProvider(): array {
		return array(
			'OrderSyncJob accepts account id'       => array( OrderSyncJob::class, 'account_id', 'int', false ),
			'RmaSyncJob accepts account id'         => array( RmaSyncJob::class, 'account_id', 'int', false ),
			'InvoiceSyncJob accepts account id'     => array( InvoiceSyncJob::class, 'account_id', 'int', false ),
			'StockPusher accepts listing id'        => array( StockPusher::class, 'listing_id', 'int', false ),
		);
	}

	/**
	 * @dataProvider jobProvider
	 *
	 * @param class-string $class_name  Job class name.
	 * @param string       $param_name  Expected first parameter name.
	 * @param string       $param_type  Expected parameter type name.
	 * @param bool         $allows_null Whether the parameter allows null.
	 */
	public function test_job_run_signature( string $class_name, string $param_name, string $param_type, bool $allows_null ): void {
		$this->assertTrue( class_exists( $class_name ), sprintf( 'Job class %s does not exist.', $class_name ) );
		$this->assertTrue( method_exists( $class_name, 'run' ), sprintf( '%s::run() is missing.', $class_name ) );

		$reflection = new ReflectionMethod( $class_name, 'run' );
		$params     = $reflection->getParameters();
		$this->assertNotEmpty( $params, sprintf( '%s::run() takes no parameters.', $class_name ) );

		$first = $params[0];
		$this->assertSame( $param_name, $first->getName() );

		$type = $first->getType();
		$this->assertInstanceOf( ReflectionNamedType::class, $type );
		$this->assertSame( $param_type, $type->getName() );
		$this->assertSame( $allows_null, $type->allowsNull() );
	}
}
