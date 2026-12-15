<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Support;

use AppForge\EmagWooCommerce\Support\FrozenClock;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class FrozenClockTest extends TestCase
{
    public function test_returns_seeded_time(): void
    {
        $t = new DateTimeImmutable('2026-04-23T12:00:00+00:00');
        $clock = new FrozenClock($t);
        self::assertEquals($t, $clock->now());
    }

    public function test_set_replaces_time(): void
    {
        $clock = new FrozenClock(new DateTimeImmutable('2026-01-01T00:00:00+00:00'));
        $target = new DateTimeImmutable('2030-01-01T00:00:00+00:00');
        $clock->set($target);
        self::assertEquals($target, $clock->now());
    }

    public function test_advance_moves_time_forward(): void
    {
        $clock = new FrozenClock(new DateTimeImmutable('2026-04-23T00:00:00+00:00'));
        $clock->advance(3600);
        self::assertEquals(new DateTimeImmutable('2026-04-23T01:00:00+00:00'), $clock->now());
    }
}
