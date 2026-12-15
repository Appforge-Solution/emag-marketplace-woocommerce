<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Api\Dto;

use AppForge\EmagWooCommerce\Api\Dto\CourierAccount;
use PHPUnit\Framework\TestCase;

final class CourierAccountTest extends TestCase
{
    public function test_from_api_row_maps_fields(): void
    {
        $fixture = json_decode((string) file_get_contents(__DIR__ . '/../../../Fixtures/emag-api/courier-accounts-read.json'), true);
        self::assertIsArray($fixture);

        $courier = CourierAccount::fromApiRow($fixture['results'][0]);

        self::assertSame(11, $courier->id);
        self::assertSame('FAN Courier', $courier->name);
        self::assertSame('2', $courier->type);
        self::assertSame([0, 2], $courier->properties);
    }
}
