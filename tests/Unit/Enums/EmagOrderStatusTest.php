<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Enums;

use AppForge\EmagWooCommerce\Enums\EmagOrderStatus;
use PHPUnit\Framework\TestCase;

final class EmagOrderStatusTest extends TestCase
{
    public function test_codes_match_emag_docs(): void
    {
        self::assertSame(0, EmagOrderStatus::Canceled->value);
        self::assertSame(1, EmagOrderStatus::New->value);
        self::assertSame(2, EmagOrderStatus::InProgress->value);
        self::assertSame(3, EmagOrderStatus::Prepared->value);
        self::assertSame(4, EmagOrderStatus::Finalized->value);
        self::assertSame(5, EmagOrderStatus::Returned->value);
    }

    public function test_is_terminal(): void
    {
        self::assertFalse(EmagOrderStatus::Canceled->isTerminal());
        self::assertFalse(EmagOrderStatus::Finalized->isTerminal());
        self::assertTrue(EmagOrderStatus::Returned->isTerminal());
        self::assertFalse(EmagOrderStatus::New->isTerminal());
        self::assertFalse(EmagOrderStatus::InProgress->isTerminal());
        self::assertFalse(EmagOrderStatus::Prepared->isTerminal());
    }
}
