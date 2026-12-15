<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Api\Dto;

use AppForge\EmagWooCommerce\Api\Dto\FamilyType;
use PHPUnit\Framework\TestCase;

final class FamilyTypeTest extends TestCase
{
    public function test_from_api_row_maps_fields(): void
    {
        $fixture = json_decode((string) file_get_contents(__DIR__ . '/../../../Fixtures/emag-api/category-read.json'), true);
        self::assertIsArray($fixture);

        $row = $fixture['results'][0]['family_types'][0];
        $family = FamilyType::fromApiRow($row);

        self::assertSame(95, $family->id);
        self::assertSame('Laptop Family', $family->name);
        self::assertSame([38], $family->characteristics);
    }
}
