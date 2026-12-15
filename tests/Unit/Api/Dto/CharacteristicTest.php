<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Api\Dto;

use AppForge\EmagWooCommerce\Api\Dto\Characteristic;
use PHPUnit\Framework\TestCase;

final class CharacteristicTest extends TestCase
{
    public function test_from_api_row_maps_fields(): void
    {
        $fixture = json_decode((string) file_get_contents(__DIR__ . '/../../../Fixtures/emag-api/category-read.json'), true);
        self::assertIsArray($fixture);

        $row = $fixture['results'][0]['characteristics'][0];
        $char = Characteristic::fromApiRow($row);

        self::assertSame(38, $char->id);
        self::assertSame('Culoare', $char->name);
        self::assertTrue($char->isMandatory);
        self::assertFalse($char->allowNewValue);
        self::assertSame('1', $char->type);
        self::assertSame(['Negru', 'Argintiu'], $char->values);
        self::assertSame(['visual'], $char->tags);
    }
}
