<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Catalog;

use AppForge\EmagWooCommerce\Catalog\CharacteristicResolver;
use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

final class CharacteristicResolverTest extends TestCase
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

    public function test_fixed_rule_returns_value(): void
    {
        $resolver = new CharacteristicResolver();
        $product = new WcProductStub(10);

        self::assertSame('X', $resolver->resolve(['type' => 'fixed', 'value' => 'X'], $product));
    }

    public function test_attribute_rule_reads_from_product(): void
    {
        $resolver = new CharacteristicResolver();
        $product = new WcProductStub(10);
        $product->setAttributes(['color' => 'red']);

        self::assertSame('red', $resolver->resolve(['type' => 'attribute', 'key' => 'color'], $product));
    }

    public function test_attribute_rule_prefers_variation_when_set(): void
    {
        $resolver = new CharacteristicResolver();
        $product = new WcProductStub(10);
        $product->setAttributes(['color' => 'red']);
        $variation = new WcProductStub(11);
        $variation->setAttributes(['color' => 'blue']);

        self::assertSame('blue', $resolver->resolve(['type' => 'attribute', 'key' => 'color'], $product, $variation));
    }

    public function test_attribute_rule_falls_back_when_variation_empty(): void
    {
        $resolver = new CharacteristicResolver();
        $product = new WcProductStub(10);
        $product->setAttributes(['size' => 'M']);
        $variation = new WcProductStub(11);

        self::assertSame('M', $resolver->resolve(['type' => 'attribute', 'key' => 'size'], $product, $variation));
    }

    public function test_meta_rule_reads_post_meta(): void
    {
        Functions\when('get_post_meta')->alias(static function (int $id, string $key, bool $single): string {
            return 'brand-X';
        });
        $resolver = new CharacteristicResolver();
        $product = new WcProductStub(10);

        self::assertSame('brand-X', $resolver->resolve(['type' => 'meta', 'key' => '_brand'], $product));
    }

    public function test_taxonomy_rule_returns_first_term_name(): void
    {
        Functions\when('get_the_terms')->alias(static function (int $id, string $tax): array {
            return [(object) ['name' => 'Brand']];
        });
        $resolver = new CharacteristicResolver();
        $product = new WcProductStub(10);

        self::assertSame('Brand', $resolver->resolve(['type' => 'taxonomy', 'taxonomy' => 'product_brand'], $product));
    }

    public function test_taxonomy_rule_returns_null_when_no_terms(): void
    {
        Functions\when('get_the_terms')->alias(static fn(): bool => false);
        $resolver = new CharacteristicResolver();
        $product = new WcProductStub(10);

        self::assertNull($resolver->resolve(['type' => 'taxonomy', 'taxonomy' => 'product_brand'], $product));
    }

    public function test_unknown_rule_type_returns_null(): void
    {
        $resolver = new CharacteristicResolver();
        $product = new WcProductStub(10);

        self::assertNull($resolver->resolve(['type' => 'garbage'], $product));
    }

    public function test_attribute_rule_requires_key(): void
    {
        $resolver = new CharacteristicResolver();
        $product = new WcProductStub(10);

        self::assertNull($resolver->resolve(['type' => 'attribute'], $product));
    }
}
