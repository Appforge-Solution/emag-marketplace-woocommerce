<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Catalog;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\Resource\ProductOfferClient;
use AppForge\EmagWooCommerce\Catalog\Listing;
use AppForge\EmagWooCommerce\Catalog\ListingRepository;
use AppForge\EmagWooCommerce\Catalog\ValidationStatusReader;
use AppForge\EmagWooCommerce\Enums\Platform;
use AppForge\EmagWooCommerce\Enums\SyncStatus;
use AppForge\EmagWooCommerce\Enums\ValidationStatus;
use AppForge\EmagWooCommerce\Exceptions\ApiException;
use AppForge\EmagWooCommerce\Support\FrozenClock;
use AppForge\EmagWooCommerce\Support\NullLogger;
use Brain\Monkey;
use Brain\Monkey\Functions;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class ValidationStatusReaderTest extends TestCase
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

    private function listing(int $id, string $emag): Listing
    {
        return new Listing(
            $id,
            42,
            100,
            null,
            $emag,
            null,
            null,
            SyncStatus::Synced,
            null,
            null,
            null,
            null,
            null,
            null,
        );
    }

    public function test_refresh_updates_validation_status_for_each_row(): void
    {
        $client = $this->createMock(ProductOfferClient::class);
        $client->method('read')->willReturn([
            ['id' => 'DABC', 'validation_status' => [['value' => 9]]],
            ['id' => 'DBBB', 'validation_status' => ['value' => 4], 'offer_validation_status' => ['value' => 2]],
            ['id' => 'UNKNOWN', 'validation_status' => [['value' => 9]]],
        ]);
        $listings = $this->createMock(ListingRepository::class);
        $listings->method('findByEmagProductId')->willReturnMap([
            [42, 'DABC', $this->listing(1, 'DABC')],
            [42, 'DBBB', $this->listing(2, 'DBBB')],
            [42, 'UNKNOWN', null],
        ]);
        $matcher = self::exactly(2);
        $listings->expects($matcher)->method('updateValidationStatus')
            ->willReturnCallback(function (int $id, ValidationStatus $status) use ($matcher): void {
                if ($matcher->numberOfInvocations() === 1) {
                    self::assertSame(1, $id);
                    self::assertSame(ValidationStatus::Approved, $status);
                } else {
                    self::assertSame(2, $id);
                    self::assertSame(ValidationStatus::InHumanValidation, $status);
                }
            });

        $reader = new ValidationStatusReader($client, $listings, new NullLogger());
        $processed = $reader->refresh($this->account(), 1, 100);

        self::assertSame(2, $processed);
    }

    public function test_refresh_returns_zero_on_api_exception(): void
    {
        $client = $this->createMock(ProductOfferClient::class);
        $client->method('read')->willThrowException(
            new ApiException('boom', 500, [], 'product_offer/read'),
        );
        $listings = $this->createMock(ListingRepository::class);
        $listings->expects(self::never())->method('updateValidationStatus');

        $reader = new ValidationStatusReader($client, $listings, new NullLogger());

        self::assertSame(0, $reader->refresh($this->account()));
    }
}
