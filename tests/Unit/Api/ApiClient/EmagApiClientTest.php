<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Api\ApiClient;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClient;
use AppForge\EmagWooCommerce\Api\RateLimiter\NullRateLimiter;
use AppForge\EmagWooCommerce\Api\RateLimiter\RateLimiter;
use AppForge\EmagWooCommerce\Enums\Platform;
use AppForge\EmagWooCommerce\Exceptions\ApiException;
use AppForge\EmagWooCommerce\Exceptions\RateLimitException;
use AppForge\EmagWooCommerce\Http\FakeHttpClient;
use AppForge\EmagWooCommerce\Http\HttpException;
use AppForge\EmagWooCommerce\Http\HttpResponse;
use AppForge\EmagWooCommerce\Support\FrozenClock;
use AppForge\EmagWooCommerce\Support\NullLogger;
use Brain\Monkey;
use Brain\Monkey\Functions;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class EmagApiClientTest extends TestCase
{
    private FakeHttpClient $http;
    private NullLogger $logger;
    private Account $account;

    /** @var array<string, mixed> */
    private array $options = [];

    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();

        $this->options = [];
        $store = &$this->options;

        Functions\when('home_url')->justReturn('https://site.test');
        Functions\when('wp_generate_uuid4')->justReturn('uuid');
        Functions\when('get_option')->alias(static function (string $name, mixed $default = false) use (&$store): mixed {
            return array_key_exists($name, $store) ? $store[$name] : $default;
        });
        Functions\when('update_option')->alias(static function (string $name, mixed $value) use (&$store): bool {
            $store[$name] = $value;
            return true;
        });
        Functions\when('delete_option')->alias(static function (string $name) use (&$store): bool {
            unset($store[$name]);
            return true;
        });

        $this->http = new FakeHttpClient();
        $this->logger = new NullLogger();
        $this->account = new Account(
            id: 42,
            name: 'Primary',
            platform: Platform::RO,
            username: 'api-user',
            password: 's3cret',
            isActive: true,
            defaultVatId: 1,
            defaultHandlingTime: 1,
            sourceLanguage: null,
            timezone: 'UTC',
            createdAt: null,
            updatedAt: null,
        );
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    public function test_success_envelope_returns_results(): void
    {
        $this->http->queueResponse(new HttpResponse(200, [], (string) json_encode([
            'isError' => false,
            'messages' => [],
            'errors' => [],
            'results' => [
                ['id' => 1, 'name' => 'Test'],
            ],
        ])));

        $client = $this->makeClient();
        $results = $client->request('category', 'read', ['currentPage' => 1]);

        self::assertSame([['id' => 1, 'name' => 'Test']], $results);
    }

    public function test_error_envelope_throws_api_exception(): void
    {
        $this->http->queueResponse(new HttpResponse(200, [], (string) json_encode([
            'isError' => true,
            'messages' => ['Bad input'],
            'errors' => [],
            'results' => [],
        ])));

        $client = $this->makeClient();

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('Bad input');

        $client->request('category', 'read');
    }

    public function test_http_500_throws_api_exception_with_status(): void
    {
        $this->http->queueResponse(new HttpResponse(500, [], ''));
        $client = $this->makeClient();

        try {
            $client->request('category', 'read');
            self::fail('expected ApiException');
        } catch (ApiException $e) {
            self::assertSame(500, $e->httpStatus());
            self::assertStringContainsString('HTTP 500', $e->getMessage());
        }
    }

    public function test_request_url_auth_header_and_body_are_correct(): void
    {
        $this->http->queueResponse(new HttpResponse(200, [], (string) json_encode([
            'isError' => false,
            'results' => [],
        ])));

        $client = $this->makeClient();
        $client->request('category', 'read', ['currentPage' => 1, 'itemsPerPage' => 1]);

        $requests = $this->http->recordedRequests();
        self::assertCount(1, $requests);

        $req = $requests[0];
        self::assertSame('POST', $req->method);
        self::assertSame('https://marketplace-api.emag.ro/api-3/category/read', $req->url);

        self::assertArrayHasKey('Authorization', $req->headers);
        $expectedAuth = 'Basic ' . base64_encode('api-user:s3cret');
        self::assertSame($expectedAuth, $req->headers['Authorization']);

        self::assertArrayHasKey('Accept', $req->headers);
        self::assertSame('application/json', $req->headers['Accept']);

        self::assertArrayHasKey('Content-Type', $req->headers);
        self::assertSame('application/x-www-form-urlencoded', $req->headers['Content-Type']);

        self::assertArrayHasKey('User-Agent', $req->headers);
        self::assertStringStartsWith('emag-marketplace-woocommerce/', $req->headers['User-Agent']);
        self::assertStringContainsString('0.1.0', $req->headers['User-Agent']);

        // Body form-encoded with a single `data` key carrying the JSON payload.
        $expectedBody = http_build_query([
            'data' => json_encode(['currentPage' => 1, 'itemsPerPage' => 1]),
        ]);
        self::assertSame($expectedBody, $req->body);
    }

    public function test_empty_payload_still_posts_data_key(): void
    {
        $this->http->queueResponse(new HttpResponse(200, [], (string) json_encode([
            'isError' => false,
            'results' => [],
        ])));

        $client = $this->makeClient();
        $client->request('vat', 'read');

        $body = $this->http->recordedRequests()[0]->body;
        self::assertSame(
            http_build_query(['data' => json_encode(new \stdClass())]),
            $body
        );
    }

    public function test_rate_limiter_is_invoked_and_can_block(): void
    {
        $limiter = new class() implements RateLimiter {
            public int $calls = 0;
            public function acquire(int $accountId, string $resource, string $action): void
            {
                $this->calls++;
                throw new RateLimitException('throttled', 3, $resource . '/' . $action);
            }
        };

        $client = new EmagApiClient(
            $this->http,
            $this->logger,
            $limiter,
            $this->account,
            '0.1.0',
        );

        try {
            $client->request('category', 'read');
            self::fail('expected RateLimitException');
        } catch (RateLimitException $e) {
            self::assertSame(1, $limiter->calls);
            self::assertCount(0, $this->http->recordedRequests());
        }
    }

    public function test_invalid_json_body_throws_api_exception(): void
    {
        $this->http->queueResponse(new HttpResponse(200, [], 'not-json'));
        $client = $this->makeClient();

        $this->expectException(ApiException::class);
        $client->request('category', 'read');
    }

    public function test_transport_exception_wrapped_as_api_exception(): void
    {
        $this->http->queueException(new HttpException('conn reset'));
        $client = $this->makeClient();

        try {
            $client->request('category', 'read');
            self::fail('expected ApiException');
        } catch (ApiException $e) {
            self::assertStringContainsString('conn reset', $e->getMessage());
            self::assertSame(0, $e->httpStatus());
        }
    }

    private function makeClient(): EmagApiClient
    {
        return new EmagApiClient(
            $this->http,
            $this->logger,
            new NullRateLimiter(),
            $this->account,
            '0.1.0',
        );
    }

}
