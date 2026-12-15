<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Catalog\Admin;

use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Catalog\Admin\CategoryMappingPage;
use AppForge\EmagWooCommerce\Catalog\CategoryMapping;
use AppForge\EmagWooCommerce\Catalog\CategoryMappingRepository;
use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

final class CategoryMappingPageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        Functions\when('sanitize_textarea_field')->returnArg();
        Functions\when('current_user_can')->justReturn(true);
        Functions\when('check_admin_referer')->justReturn(true);
        Functions\when('admin_url')->alias(static fn(string $p = '') => 'https://site.test/' . $p);
        Functions\when('wp_safe_redirect')->alias(static fn(string $url): bool => throw new \RuntimeException('redirected'));
        Functions\when('add_query_arg')->alias(static function (array $args, string $base): string {
            return $base . '?' . http_build_query($args);
        });
        Functions\when('sanitize_text_field')->alias(static fn(string $v): string => trim($v));
        Functions\when('wp_unslash')->alias(static fn(mixed $v): mixed => $v);
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    public function test_handle_save_creates_new_mapping(): void
    {
        $_POST = [
            'id'                          => '0',
            'account_id'                  => '42',
            'wc_term_id'                  => '15',
            'emag_category_id'            => '506',
            'family_type_id'              => '0',
            'characteristic_mapping_json' => '{"1":{"type":"fixed","value":"X"}}',
        ];

        $repo = $this->createMock(CategoryMappingRepository::class);
        $repo->expects(self::once())
            ->method('save')
            ->with(self::callback(static function (CategoryMapping $m): bool {
                return $m->id === null
                    && $m->accountId === 42
                    && $m->wcTermId === 15
                    && $m->emagCategoryId === 506
                    && $m->familyTypeId === null
                    && isset($m->characteristicMappingJson['1']);
            }))
            ->willReturn(1);

        $accounts = $this->createMock(AccountRepository::class);
        $page = new CategoryMappingPage($repo, $accounts);

        try {
            $page->handleSave();
        } catch (\Throwable) {
        }
    }

    public function test_handle_save_updates_existing_mapping(): void
    {
        $_POST = [
            'id'                          => '7',
            'account_id'                  => '42',
            'wc_term_id'                  => '15',
            'emag_category_id'            => '506',
            'family_type_id'              => '3',
            'characteristic_mapping_json' => '{}',
        ];

        $repo = $this->createMock(CategoryMappingRepository::class);
        $repo->expects(self::once())
            ->method('save')
            ->with(self::callback(static function (CategoryMapping $m): bool {
                return $m->id === 7 && $m->familyTypeId === 3;
            }))
            ->willReturn(7);

        $accounts = $this->createMock(AccountRepository::class);
        $page = new CategoryMappingPage($repo, $accounts);

        try {
            $page->handleSave();
        } catch (\Throwable) {
        }
    }

    public function test_handle_save_tolerates_bad_json(): void
    {
        $_POST = [
            'id'                          => '0',
            'account_id'                  => '42',
            'wc_term_id'                  => '15',
            'emag_category_id'            => '506',
            'family_type_id'              => '',
            'characteristic_mapping_json' => 'not-json',
        ];

        $repo = $this->createMock(CategoryMappingRepository::class);
        $repo->expects(self::once())
            ->method('save')
            ->with(self::callback(static function (CategoryMapping $m): bool {
                return $m->characteristicMappingJson === [];
            }))
            ->willReturn(1);

        $accounts = $this->createMock(AccountRepository::class);
        $page = new CategoryMappingPage($repo, $accounts);

        try {
            $page->handleSave();
        } catch (\Throwable) {
        }
    }

    public function test_handle_delete_calls_repository(): void
    {
        $_POST = [];
        $_GET  = ['id' => '3'];

        $repo = $this->createMock(CategoryMappingRepository::class);
        $repo->expects(self::once())->method('delete')->with(3);
        $accounts = $this->createMock(AccountRepository::class);
        $page = new CategoryMappingPage($repo, $accounts);

        try {
            $page->handleDelete();
        } catch (\Throwable) {
        }
    }
}
