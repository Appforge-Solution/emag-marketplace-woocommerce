<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Api\Resource;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClientFactory;
use AppForge\EmagWooCommerce\Api\RateLimiter\NullRateLimiter;
use AppForge\EmagWooCommerce\Cache\ReferenceCache;
use AppForge\EmagWooCommerce\Enums\Platform;
use AppForge\EmagWooCommerce\Http\FakeHttpClient;
use AppForge\EmagWooCommerce\Http\HttpResponse;
use AppForge\EmagWooCommerce\Support\FrozenClock;
use AppForge\EmagWooCommerce\Support\NullLogger;
use Brain\Monkey;
use Brain\Monkey\Functions;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

abstract class ResourceClientTestCase extends TestCase
{
    protected FakeHttpClient $http;

    protected FrozenClock $clock;

    protected InMemoryWpdb $wpdb;

    protected ReferenceCache $cache;

    protected EmagApiClientFactory $factory;

    protected Account $account;

    /** @var array<string, mixed> */
    private array $options = [];

    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();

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
        Functions\when('wp_json_encode')->alias(static fn(mixed $v): string|false => json_encode($v));

        $this->http = new FakeHttpClient();
        $this->clock = new FrozenClock(new DateTimeImmutable('2026-04-23T12:00:00+00:00'));
        $this->wpdb = new InMemoryWpdb();
        $this->cache = new ReferenceCache($this->wpdb, $this->clock);

        $this->factory = new EmagApiClientFactory(
            $this->http,
            new NullLogger(),
            new NullRateLimiter(),
            '0.1.0',
        );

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

    protected function queueFixture(string $filename): void
    {
        $payload = (string) file_get_contents(__DIR__ . '/../../../Fixtures/emag-api/' . $filename);
        $this->http->queueResponse(new HttpResponse(200, [], $payload));
    }

    /**
     * Advance the frozen clock by the given number of seconds.
     */
    protected function advance(int $seconds): void
    {
        $new = $this->clock->now()->modify('+' . $seconds . ' seconds');
        if ($new === false) {
            return;
        }
        $this->clock = new FrozenClock($new);
        $this->cache = new ReferenceCache($this->wpdb, $this->clock);
    }

}
