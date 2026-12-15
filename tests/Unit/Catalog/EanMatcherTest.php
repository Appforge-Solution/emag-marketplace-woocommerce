<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Catalog;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\Resource\DocumentationClient;
use AppForge\EmagWooCommerce\Catalog\EanMatcher;
use AppForge\EmagWooCommerce\Enums\Platform;
use AppForge\EmagWooCommerce\Support\FrozenClock;
use Brain\Monkey;
use Brain\Monkey\Functions;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class EanMatcherTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $options = [];

    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        $store = &$this->options;
        Functions\when('get_option')->alias(static function (string $name, mixed $default = false) use (&$store): mixed {
            return $store[$name] ?? $default;
        });
        Functions\when('update_option')->alias(static function (string $name, mixed $value) use (&$store): bool {
            $store[$name] = $value;
            return true;
        });
        Functions\when('delete_option')->alias(static function (string $name) use (&$store): bool {
            unset($store[$name]);
            return true;
        });
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    private function account(): Account
    {
        return new Account(42, 'A', Platform::RO, 'u', 'p', true, 1, 1, null, 'UTC', null, null);
    }

    public function test_match_by_eans_delegates_to_client(): void
    {
        $docs = $this->createMock(DocumentationClient::class);
        $docs->expects(self::once())
            ->method('findByEans')
            ->with($this->isInstanceOf(Account::class), ['5941234567890'])
            ->willReturn([['part_number_key' => 'DABC']]);

        $matcher = new EanMatcher($docs);
        $result = $matcher->matchByEans($this->account(), ['5941234567890']);

        self::assertSame([['part_number_key' => 'DABC']], $result);
    }

}
