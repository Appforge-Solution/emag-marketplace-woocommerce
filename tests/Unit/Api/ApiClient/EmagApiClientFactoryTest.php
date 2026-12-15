<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Api\ApiClient;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClient;
use AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClientFactory;
use AppForge\EmagWooCommerce\Api\RateLimiter\NullRateLimiter;
use AppForge\EmagWooCommerce\Enums\Platform;
use AppForge\EmagWooCommerce\Http\FakeHttpClient;
use AppForge\EmagWooCommerce\Http\HttpResponse;
use AppForge\EmagWooCommerce\Support\FrozenClock;
use AppForge\EmagWooCommerce\Support\NullLogger;
use Brain\Monkey;
use Brain\Monkey\Functions;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class EmagApiClientFactoryTest extends TestCase
{
    private FakeHttpClient $http;
    private NullLogger $logger;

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
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    public function test_for_account_returns_emag_api_client(): void
    {
        $factory = $this->makeFactory();
        $client = $factory->forAccount($this->makeAccount(1, Platform::RO, 'u', 'p'));

        self::assertInstanceOf(EmagApiClient::class, $client);
    }

    public function test_each_call_returns_a_fresh_instance(): void
    {
        $factory = $this->makeFactory();
        $account = $this->makeAccount(1, Platform::RO, 'u', 'p');

        $a = $factory->forAccount($account);
        $b = $factory->forAccount($account);

        self::assertNotSame($a, $b);
    }

    public function test_different_accounts_produce_distinct_clients_with_correct_basic_auth(): void
    {
        $factory = $this->makeFactory();

        $ro = $factory->forAccount($this->makeAccount(1, Platform::RO, 'ro-user', 'ro-pass'));
        $bg = $factory->forAccount($this->makeAccount(2, Platform::BG, 'bg-user', 'bg-pass'));

        $this->http->queueResponse(new HttpResponse(200, [], (string) json_encode([
            'isError' => false,
            'results' => [],
        ])));
        $this->http->queueResponse(new HttpResponse(200, [], (string) json_encode([
            'isError' => false,
            'results' => [],
        ])));

        $ro->request('category', 'read');
        $bg->request('vat', 'read');

        $requests = $this->http->recordedRequests();
        self::assertCount(2, $requests);

        self::assertStringStartsWith('https://marketplace-api.emag.ro/api-3/', $requests[0]->url);
        self::assertSame('Basic ' . base64_encode('ro-user:ro-pass'), $requests[0]->headers['Authorization']);

        self::assertStringStartsWith('https://marketplace-api.emag.bg/api-3/', $requests[1]->url);
        self::assertSame('Basic ' . base64_encode('bg-user:bg-pass'), $requests[1]->headers['Authorization']);
    }

    private function makeFactory(): EmagApiClientFactory
    {
        return new EmagApiClientFactory(
            $this->http,
            $this->logger,
            new NullRateLimiter(),
            '0.1.0',
        );
    }

    private function makeAccount(int $id, Platform $platform, string $username, string $password): Account
    {
        return new Account(
            id: $id,
            name: 'acc-' . $id,
            platform: $platform,
            username: $username,
            password: $password,
            isActive: true,
            defaultVatId: 1,
            defaultHandlingTime: 1,
            sourceLanguage: null,
            timezone: 'UTC',
            createdAt: null,
            updatedAt: null,
        );
    }

}
