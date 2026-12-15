<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Support;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClient;
use AppForge\EmagWooCommerce\Api\RateLimiter\NullRateLimiter;
use AppForge\EmagWooCommerce\Enums\Platform;
use AppForge\EmagWooCommerce\Http\FakeHttpClient;
use AppForge\EmagWooCommerce\Http\HttpRequest;
use AppForge\EmagWooCommerce\Http\HttpResponse;
use AppForge\EmagWooCommerce\Support\Encryption;
use AppForge\EmagWooCommerce\Support\NullLogger;
use Brain\Monkey;
use Brain\Monkey\Functions;
use LogicException;
use PHPUnit\Framework\TestCase;

final class SecretRedactionTest extends TestCase
{
    private const PASSWORD = 'plaintext-password-must-not-leak';

    private const KEY = 'raw-32-byte-key-must-not-leak!!!';

    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        Functions\when('wp_json_encode')->alias(static fn (mixed $data): string|false => json_encode($data));
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    private static function account(): Account
    {
        return new Account(7, 'Primary', Platform::RO, 'seller-user', self::PASSWORD, true, 1, 1, null, 'UTC', null, null);
    }

    private static function basic(): string
    {
        return base64_encode('seller-user:' . self::PASSWORD);
    }

    /**
     * @return list<string>
     */
    private static function forbidden(): array
    {
        return [self::PASSWORD, self::KEY, self::basic(), base64_encode(self::KEY)];
    }

    private static function dump(object $subject): string
    {
        ob_start();
        var_dump($subject);
        $output = (string) ob_get_clean();

        return $output
            . print_r($subject, true)
            . var_export((array) $subject, true)
            . (string) json_encode($subject)
            . (string) json_encode((array) $subject);
    }

    public function test_account_password_never_leaks(): void
    {
        $account = self::account();

        $dump = self::dump($account);
        foreach (self::forbidden() as $secret) {
            self::assertStringNotContainsString($secret, $dump);
        }
        self::assertStringContainsString('[redacted]', print_r($account, true));
        self::assertSame(self::PASSWORD, $account->password, 'The password stays readable for the API client and repository');
        self::assertSame(self::PASSWORD, $account->withId(9)->password);
        self::assertSame(self::PASSWORD, $account->forConnectionTest()->password);

        $this->assertSerializeThrows($account);
    }

    public function test_encryption_key_never_leaks(): void
    {
        $encryption = new Encryption(self::KEY);

        $dump = self::dump($encryption);
        foreach (self::forbidden() as $secret) {
            self::assertStringNotContainsString($secret, $dump);
        }
        self::assertSame('{"cipher":"aes-256-gcm","key":"[redacted]"}', json_encode($encryption));
        self::assertSame('round-trip', $encryption->decrypt($encryption->encrypt('round-trip')));

        $this->assertSerializeThrows($encryption);
    }

    public function test_basic_auth_header_never_leaks_from_requests_or_clients(): void
    {
        $http = new FakeHttpClient();
        $http->queueResponse(new HttpResponse(200, [], (string) json_encode(['isError' => false, 'results' => []])));
        $client = new EmagApiClient($http, new NullLogger(), new NullRateLimiter(), self::account(), '0.1.0');
        $client->request('category', 'read');

        $request = $http->recordedRequests()[0];
        self::assertSame('Basic ' . self::basic(), $request->headers['Authorization'], 'The transport still sees the real header');

        foreach ([$request, $client] as $subject) {
            $dump = self::dump($subject);
            foreach (self::forbidden() as $secret) {
                self::assertStringNotContainsString($secret, $dump, $subject::class . ' leaked a credential');
            }
            $this->assertSerializeThrows($subject);
        }
        self::assertSame('[redacted]', $request->redactedHeaders()['Authorization']);
        self::assertSame('application/json', $request->redactedHeaders()['Accept']);
    }

    public function test_secret_holders_are_immutable(): void
    {
        $request = new HttpRequest('POST', 'https://example.test', ['Authorization' => 'Basic ' . self::basic()], '');

        $this->expectException(LogicException::class);
        $request->__set('headers', []);
    }

    private function assertSerializeThrows(object $subject): void
    {
        try {
            $serialized = serialize($subject);
            self::fail($subject::class . ' was serialized: ' . $serialized);
        } catch (LogicException $e) {
            foreach (self::forbidden() as $secret) {
                self::assertStringNotContainsString($secret, $e->getMessage());
            }
        }
    }
}
