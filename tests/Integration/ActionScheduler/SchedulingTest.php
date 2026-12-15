<?php
/**
 * Integration test: Action Scheduler schedule → run cycle.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Integration\ActionScheduler;

use PHPUnit\Framework\TestCase;

/**
 * End-to-end smoke that proves Action Scheduler is wired: we enqueue a
 * single async action, drain the queue, and assert the callback fired.
 * Skips cleanly when Action Scheduler isn't loaded in the WP test env.
 */
final class SchedulingTest extends TestCase {

	/**
	 * Skip when the Action Scheduler library is not available.
	 */
	protected function setUp(): void {
		parent::setUp();
		if ( ! class_exists( \ActionScheduler::class ) ) {
			$this->markTestSkipped( 'Action Scheduler not available' );
		}
	}

	/**
	 * Enqueue a hook, drain the queue, confirm the callback fired with
	 * the expected argument payload.
	 */
	public function test_async_action_runs_callback(): void {
		$fired = array();
		add_action(
			'emag/test/ping',
			static function ( array $args ) use ( &$fired ): void {
				$fired[] = $args;
			}
		);

		$this->assertTrue( function_exists( 'as_enqueue_async_action' ) );
		\as_enqueue_async_action( 'emag/test/ping', array( array( 'marker' => 'hello' ) ), 'emag-test' );

		// Drain the queue (runner exists in AS 3.x).
		\ActionScheduler::runner()->run();

		$this->assertNotEmpty( $fired, 'Scheduled action callback did not fire.' );
		$this->assertSame( 'hello', $fired[0]['marker'] );
	}
}
