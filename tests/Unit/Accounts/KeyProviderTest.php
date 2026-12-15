<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Accounts;

use AppForge\EmagWooCommerce\Accounts\KeyProvider;
use AppForge\EmagWooCommerce\Exceptions\ConfigurationException;
use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

final class KeyProviderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    public function test_constant_hex_64_chars_is_decoded_to_32_bytes(): void
    {
        $raw = random_bytes(32);
        $hex = bin2hex($raw);

        $provider = new KeyProvider(
            static fn(string $name): ?string => 'EMAG_WC_ENCRYPTION_KEY' === $name ? $hex : null
        );

        self::assertSame($raw, $provider->getKey());
        self::assertSame(32, strlen($provider->getKey()));
    }

    public function test_constant_raw_32_bytes_is_used_as_is(): void
    {
        $raw = random_bytes(32);

        $provider = new KeyProvider(
            static fn(string $name): ?string => 'EMAG_WC_ENCRYPTION_KEY' === $name ? $raw : null
        );

        self::assertSame($raw, $provider->getKey());
    }

    public function test_constant_wrong_size_throws(): void
    {
        $this->expectException(ConfigurationException::class);

        $provider = new KeyProvider(
            static fn(string $name): ?string => 'EMAG_WC_ENCRYPTION_KEY' === $name ? 'too-short' : null
        );

        $provider->getKey();
    }

    public function test_no_constant_no_option_generates_and_stores(): void
    {
        $stored = [];
        Functions\when('get_option')->alias(
            static function (string $name, mixed $default = false) use (&$stored): mixed {
                return $stored[$name] ?? $default;
            }
        );
        Functions\when('update_option')->alias(
            static function (string $name, mixed $value, string|bool $autoload = 'yes') use (&$stored): bool {
                $stored[$name] = $value;
                return true;
            }
        );

        $provider = new KeyProvider(static fn(string $name): ?string => null);
        $key      = $provider->getKey();

        self::assertSame(32, strlen($key));
        self::assertArrayHasKey('emag_wc_encryption_key', $stored);
        // Stored value is base64-encoded and decodes back to the same 32 bytes.
        $decoded = base64_decode((string) $stored['emag_wc_encryption_key'], true);
        self::assertSame($key, $decoded);
    }

    public function test_no_constant_option_present_is_decoded(): void
    {
        $raw    = random_bytes(32);
        $stored = ['emag_wc_encryption_key' => base64_encode($raw)];

        Functions\when('get_option')->alias(
            static function (string $name, mixed $default = false) use (&$stored): mixed {
                return $stored[$name] ?? $default;
            }
        );
        Functions\when('update_option')->alias(
            static fn(): bool => true
        );

        $provider = new KeyProvider(static fn(string $name): ?string => null);

        self::assertSame($raw, $provider->getKey());
    }

    public function test_memoises_result(): void
    {
        $raw = random_bytes(32);
        $hex = bin2hex($raw);

        $calls = 0;
        $provider = new KeyProvider(
            static function (string $name) use ($hex, &$calls): ?string {
                if ('EMAG_WC_ENCRYPTION_KEY' === $name) {
                    $calls++;
                    return $hex;
                }
                return null;
            }
        );

        $provider->getKey();
        $provider->getKey();

        self::assertSame(1, $calls);
    }
}
