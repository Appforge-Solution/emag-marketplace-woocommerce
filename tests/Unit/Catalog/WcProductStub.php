<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Catalog;

use WC_Product;

/**
 * Minimal WC_Product double for catalog unit tests.
 *
 * The real WooCommerce class is not loaded in unit tests; this stub
 * implements just the surface area used by PayloadBuilder,
 * CharacteristicResolver and the admin Product tab.
 */
final class WcProductStub extends WC_Product
{
    private int $id;

    private string $name = '';

    private string $description = '';

    private string $short_description = '';

    private string $sku = '';

    private string $regular_price = '0';

    private string $price = '0';

    /** @var array<string, string> */
    private array $attributes = [];

    private int $image_id = 0;

    /** @var list<int> */
    private array $gallery_ids = [];

    private string $weight = '';

    private string $length = '';

    private string $width = '';

    private string $height = '';

    private ?int $stock_quantity = null;

    private bool $manage_stock = false;

    private string $permalink = '';

    /** @var array<string, mixed> */
    private array $meta = [];

    /** @var list<int> */
    private array $category_ids = [];

    private string $type = 'simple';

    private int $parent_id = 0;

    public function __construct(int $id = 0)
    {
        $this->id = $id;
    }

    public function get_id(): int
    {
        return $this->id;
    }

    public function get_name(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function get_description(): string
    {
        return $this->description;
    }

    public function setDescription(string $value): void
    {
        $this->description = $value;
    }

    public function get_short_description(): string
    {
        return $this->short_description;
    }

    public function setShortDescription(string $value): void
    {
        $this->short_description = $value;
    }

    public function get_sku(): string
    {
        return $this->sku;
    }

    public function setSku(string $value): void
    {
        $this->sku = $value;
    }

    public function get_regular_price(string $context = 'view'): string
    {
        return $this->regular_price;
    }

    public function setRegularPrice(string $value): void
    {
        $this->regular_price = $value;
    }

    public function get_price(string $context = 'view'): string
    {
        return $this->price;
    }

    public function setPrice(string $value): void
    {
        $this->price = $value;
    }

    public function setAttributes(array $map): void
    {
        $this->attributes = $map;
    }

    public function get_attribute(string $slug): string
    {
        return (string) ($this->attributes[$slug] ?? '');
    }

    /**
     * @return array<string, string>
     */
    public function get_attributes($context = 'view'): array
    {
        return $this->attributes;
    }

    public function get_image_id($context = 'view'): int
    {
        return $this->image_id;
    }

    public function setImageId(int $id): void
    {
        $this->image_id = $id;
    }

    /**
     * @return list<int>
     */
    public function get_gallery_image_ids(string $context = 'view'): array
    {
        return $this->gallery_ids;
    }

    public function setGalleryImageIds(array $ids): void
    {
        $this->gallery_ids = array_values(array_map('intval', $ids));
    }

    public function get_weight(string $context = 'view'): string
    {
        return $this->weight;
    }

    public function setWeight(string $value): void
    {
        $this->weight = $value;
    }

    public function get_length(string $context = 'view'): string
    {
        return $this->length;
    }

    public function setLength(string $value): void
    {
        $this->length = $value;
    }

    public function get_width(string $context = 'view'): string
    {
        return $this->width;
    }

    public function setWidth(string $value): void
    {
        $this->width = $value;
    }

    public function get_height(string $context = 'view'): string
    {
        return $this->height;
    }

    public function setHeight(string $value): void
    {
        $this->height = $value;
    }

    public function get_stock_quantity(string $context = 'view'): ?int
    {
        return $this->stock_quantity;
    }

    public function setStockQuantity(?int $qty): void
    {
        $this->stock_quantity = $qty;
    }

    public function get_manage_stock(string $context = 'view'): bool
    {
        return $this->manage_stock;
    }

    public function setManageStock(bool $value): void
    {
        $this->manage_stock = $value;
    }

    public function get_permalink($context = 'view'): string
    {
        return $this->permalink;
    }

    public function setPermalink(string $value): void
    {
        $this->permalink = $value;
    }

    public function get_meta($key = '', $single = true, $context = 'view'): mixed
    {
        if ($key === '') {
            return $this->meta;
        }
        return $this->meta[$key] ?? '';
    }

    public function setMeta(string $key, mixed $value): void
    {
        $this->meta[$key] = $value;
    }

    /**
     * @return list<int>
     */
    public function get_category_ids(string $context = 'view'): array
    {
        return $this->category_ids;
    }

    public function setCategoryIds(array $ids): void
    {
        $this->category_ids = array_values(array_map('intval', $ids));
    }

    public function get_type(): string
    {
        return $this->type;
    }

    public function setType(string $value): void
    {
        $this->type = $value;
    }

    public function get_parent_id($context = 'view'): int
    {
        return $this->parent_id;
    }

    public function setParentId(int $id): void
    {
        $this->parent_id = $id;
    }
}
