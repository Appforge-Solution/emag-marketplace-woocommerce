<?php
/**
 * Contract implemented by the plugin's HTTP clients.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Http;

/**
 * Abstraction over HTTP transport used by API resource clients.
 */
interface HttpClient {

	/**
	 * Dispatch a request and return the parsed response.
	 *
	 * @param HttpRequest $request Request to send.
	 *
	 * @return HttpResponse
	 *
	 * @throws HttpException On transport failure.
	 */
	public function send( HttpRequest $request ): HttpResponse;
}
