<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Api\Dto;

use AppForge\EmagWooCommerce\Api\Dto\HandlingTime;
use PHPUnit\Framework\TestCase;

final class HandlingTimeTest extends TestCase
{
    public function test_from_api_row_maps_fields(): void
    {
        $fixture = json_decode((string) file_get_contents(__DIR__ . '/../../../Fixtures/emag-api/handling-time-read.json'), true);
        self::assertIsArray($fixture);

        $row = $fixture['results'][1];
        $handling = HandlingTime::fromApiRow($row);

        self::assertSame(2, $handling->id);
        self::assertSame(2, $handling->value);
        self::assertSame('Two days', $handling->name);
    }
}
