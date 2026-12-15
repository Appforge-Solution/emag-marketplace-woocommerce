<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Api\Dto;

use AppForge\EmagWooCommerce\Api\Dto\VatRate;
use PHPUnit\Framework\TestCase;

final class VatRateTest extends TestCase
{
    public function test_from_api_row_maps_fields(): void
    {
        $fixture = json_decode((string) file_get_contents(__DIR__ . '/../../../Fixtures/emag-api/vat-read.json'), true);
        self::assertIsArray($fixture);

        $row = $fixture['results'][0];
        $vat = VatRate::fromApiRow($row);

        self::assertSame(1, $vat->id);
        self::assertSame('Standard', $vat->name);
        self::assertSame(19.0, $vat->value);
    }
}
