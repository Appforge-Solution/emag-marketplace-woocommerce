<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Cache;

use AppForge\EmagWooCommerce\Cache\CachedEntry;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class CachedEntryTest extends TestCase
{
    public function test_is_fresh_when_now_before_expiry(): void
    {
        $entry = new CachedEntry(
            payload: ['results' => [['id' => 1]]],
            fetchedAt: new DateTimeImmutable('2026-04-23T00:00:00+00:00'),
            expiresAt: new DateTimeImmutable('2026-04-24T00:00:00+00:00'),
        );

        self::assertTrue($entry->isFresh(new DateTimeImmutable('2026-04-23T12:00:00+00:00')));
    }

    public function test_is_stale_when_now_at_or_after_expiry(): void
    {
        $entry = new CachedEntry(
            payload: [],
            fetchedAt: new DateTimeImmutable('2026-04-23T00:00:00+00:00'),
            expiresAt: new DateTimeImmutable('2026-04-24T00:00:00+00:00'),
        );

        self::assertFalse($entry->isFresh(new DateTimeImmutable('2026-04-24T00:00:00+00:00')));
        self::assertFalse($entry->isFresh(new DateTimeImmutable('2026-04-25T00:00:00+00:00')));
    }

    public function test_payload_is_accessible(): void
    {
        $entry = new CachedEntry(
            payload: ['foo' => 'bar'],
            fetchedAt: new DateTimeImmutable('2026-04-23'),
            expiresAt: new DateTimeImmutable('2026-04-24'),
        );

        self::assertSame(['foo' => 'bar'], $entry->payload);
    }
}
