<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Catalog;

use AppForge\EmagWooCommerce\Catalog\CategoryMapping;
use PHPUnit\Framework\TestCase;

final class CategoryMappingTest extends TestCase
{
    public function test_from_row_decodes_json_mapping(): void
    {
        $mapping = CategoryMapping::fromRow([
            'id' => '3',
            'account_id' => '42',
            'wc_term_id' => '15',
            'emag_category_id' => '506',
            'characteristic_mapping_json' => '{"1":{"type":"attribute","key":"color"}}',
            'family_type_id' => '7',
            'created_at' => '2026-04-23 00:00:00',
            'updated_at' => '2026-04-23 00:00:00',
        ]);

        self::assertSame(3, $mapping->id);
        self::assertSame(42, $mapping->accountId);
        self::assertSame(15, $mapping->wcTermId);
        self::assertSame(506, $mapping->emagCategoryId);
        self::assertSame(7, $mapping->familyTypeId);
        self::assertArrayHasKey('1', $mapping->characteristicMappingJson);
        self::assertIsArray($mapping->characteristicMappingJson['1']);
        self::assertSame('attribute', $mapping->characteristicMappingJson['1']['type']);
    }

    public function test_from_row_tolerates_blank_json_and_missing_family(): void
    {
        $mapping = CategoryMapping::fromRow([
            'account_id' => 1,
            'wc_term_id' => 2,
            'emag_category_id' => 3,
            'characteristic_mapping_json' => '',
        ]);

        self::assertSame([], $mapping->characteristicMappingJson);
        self::assertNull($mapping->familyTypeId);
    }

    public function test_from_row_accepts_pre_decoded_array(): void
    {
        $mapping = CategoryMapping::fromRow([
            'account_id' => 1,
            'wc_term_id' => 2,
            'emag_category_id' => 3,
            'characteristic_mapping_json' => ['1' => ['type' => 'fixed', 'value' => 'X']],
        ]);

        self::assertSame('fixed', $mapping->characteristicMappingJson['1']['type']);
    }
}
