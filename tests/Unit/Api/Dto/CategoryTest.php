<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Api\Dto;

use AppForge\EmagWooCommerce\Api\Dto\Category;
use PHPUnit\Framework\TestCase;

final class CategoryTest extends TestCase
{
    public function test_from_api_row_maps_fields_including_nested_characteristics_and_family_types(): void
    {
        $fixture = json_decode((string) file_get_contents(__DIR__ . '/../../../Fixtures/emag-api/category-read.json'), true);
        self::assertIsArray($fixture);

        $row = $fixture['results'][0];
        $category = Category::fromApiRow($row);

        self::assertSame(506, $category->id);
        self::assertSame('Laptopuri', $category->name);
        self::assertSame(10, $category->parentId);
        self::assertTrue($category->isEanRequired);
        self::assertTrue($category->isWarrantyRequired);
        self::assertCount(1, $category->characteristics);
        self::assertSame('Culoare', $category->characteristics[0]->name);
        self::assertCount(1, $category->familyTypes);
        self::assertSame([38], $category->familyTypes[0]->characteristics);
    }

    public function test_from_api_row_tolerates_missing_optional_fields(): void
    {
        $category = Category::fromApiRow(['id' => 10, 'name' => 'Electronice']);

        self::assertSame(10, $category->id);
        self::assertNull($category->parentId);
        self::assertFalse($category->isEanRequired);
        self::assertFalse($category->isWarrantyRequired);
        self::assertSame([], $category->characteristics);
        self::assertSame([], $category->familyTypes);
    }
}
