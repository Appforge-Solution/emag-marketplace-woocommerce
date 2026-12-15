<?php
/**
 * In-memory HTTP client double used in unit tests.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Http;

/**
 * Records outgoing requests and replays queued responses or exceptions.
 */
final class FakeHttpClient implements HttpClient {

	/**
	 * Queued responses and exceptions returned in FIFO order.
	 *
	 * @var list<HttpResponse|HttpException>
	 */
	private array $queue = array();

	/**
	 * Requests captured during the test run.
	 *
	 * @var list<HttpRequest>
	 */
	private array $requests = array();

	/**
	 * Queue a successful response for the next send() call.
	 *
	 * @param HttpResponse $response Response to enqueue.
	 *
	 * @return void
	 */
	public function queueResponse( HttpResponse $response ): void {
		$this->queue[] = $response;
	}

	/**
	 * Queue an exception to be thrown from the next send() call.
	 *
	 * @param HttpException $exception Exception to enqueue.
	 *
	 * @return void
	 */
	public function queueException( HttpException $exception ): void {
		$this->queue[] = $exception;
	}

	/**
	 * Record the request and replay the next queued outcome.
	 *
	 * @param HttpRequest $request Request being sent.
	 *
	 * @return HttpResponse
	 *
	 * @throws HttpException When the queue is empty or a queued exception is replayed.
	 */
	public function send( HttpRequest $request ): HttpResponse {
		$this->requests[] = $request;

		if ( array() === $this->queue ) {
			$message = 'FakeHttpClient queue is empty; no response queued for ' . $request->url;
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Message is not rendered as HTML; $request->url is developer-controlled test data.
			throw new HttpException( $message );
		}

		$next = array_shift( $this->queue );

		if ( $next instanceof HttpException ) {
			throw $next;
		}

		return $next;
	}

	/**
	 * Requests captured so far, in the order they were sent.
	 *
	 * @return list<HttpRequest>
	 */
	public function recordedRequests(): array {
		return $this->requests;
	}

	/**
	 * Clear both the queued outcomes and recorded requests.
	 *
	 * @return void
	 */
	public function reset(): void {
		$this->queue    = array();
		$this->requests = array();
	}
}
