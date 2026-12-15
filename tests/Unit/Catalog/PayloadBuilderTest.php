<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Catalog;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Catalog\CategoryMapping;
use AppForge\EmagWooCommerce\Catalog\Listing;
use AppForge\EmagWooCommerce\Catalog\PayloadBuilder;
use AppForge\EmagWooCommerce\Enums\Platform;
use AppForge\EmagWooCommerce\Enums\SyncStatus;
use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

final class PayloadBuilderTest extends TestCase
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
        return new Account(42, 'Primary', Platform::RO, 'u', 'p', true, 1, 1, null, 'UTC', null, null);
    }

    private function listing(?int $variationId, ?string $ean = null): Listing
    {
        return new Listing(
            1,
            42,
            100,
            $variationId,
            null,
            506,
            $ean,
            SyncStatus::Pending,
            null,
            null,
            null,
            null,
            null,
            null,
        );
    }

    private function mapping(?int $familyTypeId = null): CategoryMapping
    {
        return new CategoryMapping(1, 42, 15, 506, [], $familyTypeId, null, null);
    }

    /**
     * @return array<string, int>
     */
    private function urlMap(): array
    {
        return [
            1 => 'https://shop.test/img/1.jpg',
            2 => 'https://shop.test/img/variation.jpg',
        ];
    }

    public function test_full_payload_matches_simple_fixture(): void
    {
        $map = $this->urlMap();
        Functions\when('wp_get_attachment_url')->alias(static function (int $id) use ($map): string|false {
            return $map[$id] ?? false;
        });

        $product = new WcProductStub(100);
        $product->setName('Widget');
        $product->setDescription('A lovely widget.');
        $product->setSku('SKU-1');
        $product->setRegularPrice('99.99');
        $product->setManageStock(true);
        $product->setStockQuantity(5);
        $product->setImageId(1);
        $product->setPermalink('https://shop.test/widget');
        $product->setMeta('_emag_brand', 'Acme');
        $product->setMeta('_emag_ean', '5941234567890');
        $product->setMeta('_emag_warranty', '24');

        $builder = new PayloadBuilder();
        $payload = $builder->buildFullOfferPayload(
            $this->listing(null),
            $this->account(),
            $this->mapping(),
            $product,
            null,
            [['id' => 1, 'value' => 'Acme']],
        );

        $expected = json_decode(
            (string) file_get_contents(__DIR__ . '/../../Fixtures/catalog/full-offer-simple.json'),
            true,
        );
        self::assertSame($expected, $payload);
    }

    public function test_full_payload_matches_variation_fixture(): void
    {
        $map = $this->urlMap();
        Functions\when('wp_get_attachment_url')->alias(static function (int $id) use ($map): string|false {
            return $map[$id] ?? false;
        });

        $product = new WcProductStub(100);
        $product->setName('Widget');
        $product->setDescription('A lovely widget.');
        $product->setSku('SKU-1');
        $product->setRegularPrice('99.99');
        $product->setImageId(1);
        $product->setPermalink('https://shop.test/widget');
        $product->setMeta('_emag_brand', 'Acme');

        $variation = new WcProductStub(101);
        $variation->setSku('SKU-1-RED');
        $variation->setRegularPrice('109.99');
        $variation->setImageId(2);
        $variation->setPermalink('https://shop.test/widget-red');
        $variation->setManageStock(true);
        $variation->setStockQuantity(3);
        $variation->setMeta('_emag_ean', '5941234567891');

        $builder = new PayloadBuilder();
        $payload = $builder->buildFullOfferPayload(
            $this->listing(101),
            $this->account(),
            $this->mapping(3),
            $product,
            $variation,
            [['id' => 1, 'value' => 'red']],
        );

        $expected = json_decode(
            (string) file_get_contents(__DIR__ . '/../../Fixtures/catalog/full-offer-variation.json'),
            true,
        );
        self::assertSame($expected, $payload);
    }

    public function test_full_payload_includes_optional_price_fields_from_meta(): void
    {
        Functions\when('wp_get_attachment_url')->alias(static fn(): bool => false);
        $product = new WcProductStub(100);
        $product->setSku('SKU-OPT');
        $product->setRegularPrice('10');
        $product->setMeta('_emag_min_sale_price', '5.0');
        $product->setMeta('_emag_max_sale_price', '50.0');
        $product->setMeta('_emag_recommended_price', '12.0');

        $payload = (new PayloadBuilder())->buildFullOfferPayload(
            $this->listing(null),
            $this->account(),
            $this->mapping(),
            $product,
            null,
            [],
        );

        self::assertSame(5.0, $payload['min_sale_price']);
        self::assertSame(50.0, $payload['max_sale_price']);
        self::assertSame(12.0, $payload['recommended_price']);
    }

    public function test_light_payload_contains_only_offer_fields(): void
    {
        $product = new WcProductStub(100);
        $product->setSku('SKU-1');
        $product->setRegularPrice('99.99');
        $product->setManageStock(true);
        $product->setStockQuantity(5);

        $payload = (new PayloadBuilder())->buildLightOfferPayload(
            $this->listing(null),
            $product,
            null,
        );

        self::assertSame(100, $payload['id']);
        self::assertSame(99.99, $payload['sale_price']);
        self::assertSame([['warehouse_id' => 1, 'value' => 5]], $payload['stock']);
        self::assertSame(1, $payload['status']);
        self::assertArrayNotHasKey('images', $payload);
        self::assertArrayNotHasKey('characteristics', $payload);
    }

    public function test_light_payload_uses_variation_id_when_present(): void
    {
        $product = new WcProductStub(100);
        $product->setSku('PARENT-SKU');
        $product->setRegularPrice('10');

        $variation = new WcProductStub(101);
        $variation->setSku('VAR-SKU');
        $variation->setRegularPrice('12');
        $variation->setManageStock(true);
        $variation->setStockQuantity(7);

        $payload = (new PayloadBuilder())->buildLightOfferPayload(
            $this->listing(101),
            $product,
            $variation,
        );

        self::assertSame(101, $payload['id']);
        self::assertSame(12.0, $payload['sale_price']);
        self::assertSame(7, $payload['stock'][0]['value']);
    }
}
