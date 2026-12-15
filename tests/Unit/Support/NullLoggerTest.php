<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Support;

use AppForge\EmagWooCommerce\Support\LoggerInterface;
use AppForge\EmagWooCommerce\Support\NullLogger;
use PHPUnit\Framework\TestCase;

final class NullLoggerTest extends TestCase
{
    public function test_implements_interface(): void
    {
        self::assertInstanceOf(LoggerInterface::class, new NullLogger());
    }

    public function test_all_levels_are_noop(): void
    {
        $l = new NullLogger();
        $l->debug('d');
        $l->info('i');
        $l->warning('w');
        $l->error('e');
        $l->critical('c', ['k' => 'v']);
        self::assertTrue(true); // no exceptions, no side effects
    }
}
