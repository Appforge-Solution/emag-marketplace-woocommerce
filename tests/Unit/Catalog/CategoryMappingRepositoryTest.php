<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Catalog;

use AppForge\EmagWooCommerce\Catalog\CategoryMapping;
use AppForge\EmagWooCommerce\Catalog\CategoryMappingRepository;
use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

final class CategoryMappingRepositoryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        Functions\when('wp_json_encode')->alias(static fn(mixed $v): string|false => json_encode($v));
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    public function test_save_inserts_when_id_null(): void
    {
        $wpdb = new RecordingWpdb();
        $wpdb->insert_id = 7;
        $repo = new CategoryMappingRepository($wpdb);

        $id = $repo->save(new CategoryMapping(
            null,
            42,
            15,
            506,
            ['1' => ['type' => 'attribute', 'key' => 'color']],
            null,
            null,
            null,
        ));

        self::assertSame(7, $id);
        self::assertCount(1, $wpdb->insertCalls);
        $data = $wpdb->insertCalls[0]['data'];
        self::assertSame(42, $data['account_id']);
        self::assertSame(506, $data['emag_category_id']);
        self::assertStringContainsString('attribute', (string) $data['characteristic_mapping_json']);
        self::assertArrayHasKey('created_at', $data);
    }

    public function test_save_updates_when_id_present(): void
    {
        $wpdb = new RecordingWpdb();
        $repo = new CategoryMappingRepository($wpdb);

        $id = $repo->save(new CategoryMapping(
            9,
            42,
            15,
            506,
            [],
            3,
            null,
            null,
        ));

        self::assertSame(9, $id);
        self::assertCount(1, $wpdb->updateCalls);
        self::assertSame(['id' => 9], $wpdb->updateCalls[0]['where']);
        self::assertArrayNotHasKey('created_at', $wpdb->updateCalls[0]['data']);
    }

    public function test_find_for_term_returns_null_when_missing(): void
    {
        $wpdb = new RecordingWpdb();
        $wpdb->nextRow = null;
        $repo = new CategoryMappingRepository($wpdb);

        self::assertNull($repo->findForTerm(42, 15));
    }

    public function test_find_for_term_returns_mapping(): void
    {
        $wpdb = new RecordingWpdb();
        $wpdb->nextRow = [
            'id' => 1,
            'account_id' => 42,
            'wc_term_id' => 15,
            'emag_category_id' => 506,
            'characteristic_mapping_json' => '{"1":{"type":"fixed","value":"X"}}',
            'family_type_id' => null,
        ];
        $repo = new CategoryMappingRepository($wpdb);

        $mapping = $repo->findForTerm(42, 15);

        self::assertNotNull($mapping);
        self::assertSame(506, $mapping->emagCategoryId);
    }

    public function test_all_by_account_returns_list(): void
    {
        $wpdb = new RecordingWpdb();
        $wpdb->nextResults = [
            ['id' => 1, 'account_id' => 42, 'wc_term_id' => 10, 'emag_category_id' => 1, 'characteristic_mapping_json' => '{}'],
            ['id' => 2, 'account_id' => 42, 'wc_term_id' => 11, 'emag_category_id' => 2, 'characteristic_mapping_json' => '{}'],
        ];
        $repo = new CategoryMappingRepository($wpdb);

        self::assertCount(2, $repo->allByAccount(42));
    }

    public function test_delete_invokes_wpdb_delete(): void
    {
        $wpdb = new RecordingWpdb();
        $repo = new CategoryMappingRepository($wpdb);

        $repo->delete(3);

        self::assertSame([['table' => 'wp_emag_category_map', 'where' => ['id' => 3]]], $wpdb->deleteCalls);
    }
}
