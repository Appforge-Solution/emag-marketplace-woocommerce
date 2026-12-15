<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Catalog;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\Resource\CategoryClient;
use AppForge\EmagWooCommerce\Catalog\CategoryMapper;
use AppForge\EmagWooCommerce\Catalog\CategoryMapping;
use AppForge\EmagWooCommerce\Catalog\CategoryMappingRepository;
use AppForge\EmagWooCommerce\Catalog\CharacteristicResolver;
use AppForge\EmagWooCommerce\Enums\Platform;
use Brain\Monkey;
use PHPUnit\Framework\TestCase;

final class CategoryMapperTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    private function account(): Account
    {
        return new Account(42, 'A', Platform::RO, 'u', 'p', true, 1, 1, null, 'UTC', null, null);
    }

    public function test_resolve_category_mapping_returns_null_without_account_id(): void
    {
        $repo = $this->createMock(CategoryMappingRepository::class);
        $categories = $this->createMock(CategoryClient::class);
        $mapper = new CategoryMapper($repo, $categories, new CharacteristicResolver());

        $account = new Account(null, 'A', Platform::RO, 'u', 'p', true, null, 1, null, 'UTC', null, null);

        self::assertNull($mapper->resolveCategoryMapping($account, 15));
    }

    public function test_resolve_category_mapping_delegates_to_repository(): void
    {
        $expected = new CategoryMapping(1, 42, 15, 500, [], null, null, null);
        $repo = $this->createMock(CategoryMappingRepository::class);
        $repo->method('findForTerm')->with(42, 15)->willReturn($expected);
        $categories = $this->createMock(CategoryClient::class);
        $mapper = new CategoryMapper($repo, $categories, new CharacteristicResolver());

        self::assertSame($expected, $mapper->resolveCategoryMapping($this->account(), 15));
    }

    public function test_build_characteristics_payload_emits_rows(): void
    {
        $repo = $this->createMock(CategoryMappingRepository::class);
        $categories = $this->createMock(CategoryClient::class);
        $mapper = new CategoryMapper($repo, $categories, new CharacteristicResolver());

        $mapping = new CategoryMapping(
            1,
            42,
            15,
            500,
            [
                '1' => ['type' => 'fixed', 'value' => 'Apple'],
                '2' => ['type' => 'attribute', 'key' => 'color', 'tag' => 'primary'],
                '3' => ['type' => 'fixed', 'value' => ''],
            ],
            null,
            null,
            null,
        );
        $product = new WcProductStub(10);
        $product->setAttributes(['color' => 'red']);

        $payload = $mapper->buildCharacteristicsPayload($this->account(), $mapping, $product, null);

        self::assertCount(2, $payload);
        self::assertSame(1, $payload[0]['id']);
        self::assertSame('Apple', $payload[0]['value']);
        self::assertArrayNotHasKey('tag', $payload[0]);
        self::assertSame(2, $payload[1]['id']);
        self::assertSame('red', $payload[1]['value']);
        self::assertSame('primary', $payload[1]['tag']);
    }

    public function test_build_characteristics_skips_non_array_and_zero_ids(): void
    {
        $repo = $this->createMock(CategoryMappingRepository::class);
        $categories = $this->createMock(CategoryClient::class);
        $mapper = new CategoryMapper($repo, $categories, new CharacteristicResolver());

        $mapping = new CategoryMapping(
            1,
            42,
            15,
            500,
            [
                '0' => ['type' => 'fixed', 'value' => 'X'],
                'bad' => 'not-an-array',
            ],
            null,
            null,
            null,
        );

        $payload = $mapper->buildCharacteristicsPayload(
            $this->account(),
            $mapping,
            new WcProductStub(10),
            null,
        );

        self::assertSame([], $payload);
    }
}
