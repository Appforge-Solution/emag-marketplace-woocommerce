<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Http;

use AppForge\EmagWooCommerce\Http\CurlHttpClient;
use AppForge\EmagWooCommerce\Http\HttpClient;
use PHPUnit\Framework\TestCase;

/**
 * Smoke-level guard: CurlHttpClient implements HttpClient so it can
 * be wired as a drop-in substitute for WpHttpClient in non-WP
 * execution contexts (bin/emag-sandbox-smoke.php). We do not make
 * live network calls in unit tests.
 */
final class CurlHttpClientTest extends TestCase
{
    public function test_implements_http_client_contract(): void
    {
        $this->assertContains( HttpClient::class, class_implements( CurlHttpClient::class ) ?: [] );
    }

    public function test_can_be_constructed_without_arguments(): void
    {
        $client = new CurlHttpClient();
        $this->assertInstanceOf( CurlHttpClient::class, $client );
    }
}
