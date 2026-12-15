<?php
/**
 * Wraps the documentation/find_by_eans endpoint.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Catalog;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\Resource\DocumentationClient;

/**
 * Lookup via
 * {@see DocumentationClient::findByEans()}.
 */
class EanMatcher {

	/**
	 * Construct the matcher.
	 *
	 * @param DocumentationClient $documentation Documentation client.
	 */
	public function __construct(
		private readonly DocumentationClient $documentation,
	) {
	}

	/**
	 * Look up eMAG product docs for a batch of EANs.
	 *
	 * @param Account $account Account whose credentials sign the call.
	 * @param array   $eans    EAN codes to search.
	 * @phpstan-param list<string> $eans
	 *
	 * @return list<array<string, mixed>>
	 */
	public function matchByEans( Account $account, array $eans ): array {
		return $this->documentation->findByEans( $account, $eans );
	}
}
