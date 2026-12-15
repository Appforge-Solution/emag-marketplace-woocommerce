<?php
/**
 * Action Scheduler callback that publishes a single listing.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Catalog\Jobs;

use AppForge\EmagWooCommerce\Catalog\Publisher;
use AppForge\EmagWooCommerce\Exceptions\ApiException;
use AppForge\EmagWooCommerce\Support\LoggerInterface;
use Throwable;

/**
 * Thin Action Scheduler callback that delegates to {@see Publisher}.
 *
 * Any exception thrown by the publisher is logged and swallowed so a
 * single bad listing does not stall the queue; Action Scheduler will
 * still mark the action as succeeded for our bookkeeping, and the
 * listing itself carries the failure state in `last_error`.
 */
class PublishListingJob {

	/**
	 * Construct the job.
	 *
	 * @param Publisher       $publisher Publisher service.
	 * @param LoggerInterface $logger    Logger.
	 */
	public function __construct(
		private readonly Publisher $publisher,
		private readonly LoggerInterface $logger,
	) {
	}

	/**
	 * Action Scheduler entry point.
	 *
	 * @param int $listing_id Listing id.
	 *
	 * @return void
	 */
	public function run( int $listing_id ): void {
		try {
			$this->publisher->publish( $listing_id );
		} catch ( \AppForge\EmagWooCommerce\Exceptions\RateLimitException $e ) {
			if ( function_exists( 'as_schedule_single_action' ) ) {
				as_schedule_single_action( time() + $e->retryAfterSeconds(), 'emag/sync/publish_listing', array( $listing_id ), 'emag-catalog' );
			}
		} catch ( ApiException $e ) {
			$this->logger->error(
				'eMAG API error during listing publish',
				array(
					'listing_id' => $listing_id,
					'error'      => $e->getMessage(),
				)
			);
		} catch ( Throwable $e ) {
			$this->logger->error(
				'Unexpected error during listing publish',
				array(
					'listing_id' => $listing_id,
					'error'      => $e->getMessage(),
				)
			);
		}
	}
}
