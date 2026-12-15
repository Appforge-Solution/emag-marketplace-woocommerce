<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Api\Dto;

use AppForge\EmagWooCommerce\Api\Dto\Locality;
use PHPUnit\Framework\TestCase;

final class LocalityTest extends TestCase
{
    public function test_from_api_row_maps_fields_with_zipcode(): void
    {
        $fixture = json_decode((string) file_get_contents(__DIR__ . '/../../../Fixtures/emag-api/locality-read.json'), true);
        self::assertIsArray($fixture);

        $locality = Locality::fromApiRow($fixture['results'][0]);

        self::assertSame(100, $locality->id);
        self::assertSame('Bucuresti Sector 1', $locality->name);
        self::assertSame('RO', $locality->countryCode);
        self::assertSame('Bucuresti', $locality->region);
        self::assertSame('010011', $locality->zipcode);
    }

    public function test_from_api_row_tolerates_missing_zipcode(): void
    {
        $fixture = json_decode((string) file_get_contents(__DIR__ . '/../../../Fixtures/emag-api/locality-read.json'), true);
        self::assertIsArray($fixture);

        $locality = Locality::fromApiRow($fixture['results'][1]);
        self::assertNull($locality->zipcode);
    }
}
