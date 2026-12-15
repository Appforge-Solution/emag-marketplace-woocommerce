<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Shipping;

use AppForge\EmagWooCommerce\Shipping\AwbResult;
use PHPUnit\Framework\TestCase;

final class AwbResultTest extends TestCase
{
    public function test_readonly_dto_carries_awb_coordinates(): void
    {
        $result = new AwbResult(900001, 'EMG900001', 'https://track.example.com/900001', null, 'Pending');

        self::assertSame(900001, $result->emagAwbId);
        self::assertSame('EMG900001', $result->barcode);
        self::assertSame('Pending', $result->status);
        self::assertNull($result->labelUrl);
    }
}
