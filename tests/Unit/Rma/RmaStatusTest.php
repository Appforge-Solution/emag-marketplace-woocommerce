<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Rma;

use AppForge\EmagWooCommerce\Rma\RmaStatus;
use PHPUnit\Framework\TestCase;

final class RmaStatusTest extends TestCase
{
    public function test_labels_cover_all_statuses(): void
    {
        foreach (RmaStatus::cases() as $status) {
            self::assertNotSame('', $status->label());
        }
    }

    public function test_from_int_returns_known_cases(): void
    {
        self::assertSame(RmaStatus::Finalised, RmaStatus::from(7));
        self::assertSame(RmaStatus::New, RmaStatus::from(2));
    }
}
