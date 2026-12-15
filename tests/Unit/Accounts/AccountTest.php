<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Accounts;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Enums\Platform;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class AccountTest extends TestCase
{
    public function test_construction_with_required_fields(): void
    {
        $created = new DateTimeImmutable('2026-04-23T12:00:00+00:00');
        $updated = new DateTimeImmutable('2026-04-23T12:30:00+00:00');

        $account = new Account(
            null,
            'My RO shop',
            Platform::RO,
            'ro-seller',
            'secret-password',
            true,
            7,
            2,
            'ro_RO',
            'Europe/Bucharest',
            $created,
            $updated,
        );

        self::assertNull($account->id);
        self::assertSame('My RO shop', $account->name);
        self::assertSame(Platform::RO, $account->platform);
        self::assertSame('ro-seller', $account->username);
        self::assertSame('secret-password', $account->password);
        self::assertTrue($account->isActive);
        self::assertSame(7, $account->defaultVatId);
        self::assertSame(2, $account->defaultHandlingTime);
        self::assertSame('ro_RO', $account->sourceLanguage);
        self::assertSame('Europe/Bucharest', $account->timezone);
        self::assertSame($created, $account->createdAt);
        self::assertSame($updated, $account->updatedAt);
    }

    public function test_with_id_returns_new_instance_with_preserved_values(): void
    {
        $created = new DateTimeImmutable('2026-04-23T12:00:00+00:00');

        $original = new Account(
            null,
            'My BG shop',
            Platform::BG,
            'bg-seller',
            'bg-pass',
            false,
            null,
            3,
            null,
            'UTC',
            $created,
            null,
        );

        $with_id = $original->withId(42);

        self::assertNotSame($original, $with_id);
        self::assertNull($original->id);
        self::assertSame(42, $with_id->id);
        self::assertSame('My BG shop', $with_id->name);
        self::assertSame(Platform::BG, $with_id->platform);
        self::assertSame('bg-seller', $with_id->username);
        self::assertSame('bg-pass', $with_id->password);
        self::assertFalse($with_id->isActive);
        self::assertNull($with_id->defaultVatId);
        self::assertSame(3, $with_id->defaultHandlingTime);
        self::assertNull($with_id->sourceLanguage);
        self::assertSame('UTC', $with_id->timezone);
        self::assertSame($created, $with_id->createdAt);
        self::assertNull($with_id->updatedAt);
    }
}
