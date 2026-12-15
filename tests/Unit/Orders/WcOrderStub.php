<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Orders;

/**
 * Minimal stand-in for \WC_Order that records the mutations performed
 * by OrderFactory so the factory can be exercised without booting
 * WooCommerce.
 *
 * @internal
 */
final class WcOrderStub extends \WC_Order
{
    public int $id;

    /** @var array<string, mixed> */
    public array $billing = [];

    /** @var array<string, mixed> */
    public array $shipping = [];

    /** @var array<string, mixed> */
    public array $meta = [];

    public string $status = '';

    /** @var list<array{product:mixed, qty:int, args:array<string, mixed>}> */
    public array $addedProducts = [];

    /** @var list<array{name:string, total:float}> */
    public array $genericLines = [];

    /** @var list<array{total:float, taxes:array<string,mixed>}> */
    public array $shippingLines = [];

    public int $saveCalls = 0;

    public bool $removed = false;

    public function __construct(int $id = 0)
    {
        $this->id = $id;
    }

    public function get_id(): int
    {
        return $this->id;
    }

    public function set_billing_first_name(string $v): void
    {
        $this->billing['first_name'] = $v;
    }

    public function set_billing_last_name(string $v): void
    {
        $this->billing['last_name'] = $v;
    }

    public function set_billing_email(string $v): void
    {
        $this->billing['email'] = $v;
    }

    public function set_billing_phone(string $v): void
    {
        $this->billing['phone'] = $v;
    }

    public function set_billing_country(string $v): void
    {
        $this->billing['country'] = $v;
    }

    public function set_billing_city(string $v): void
    {
        $this->billing['city'] = $v;
    }

    public function set_billing_address_1(string $v): void
    {
        $this->billing['address_1'] = $v;
    }

    public function set_billing_postcode(string $v): void
    {
        $this->billing['postcode'] = $v;
    }

    public function set_billing_company(string $v): void
    {
        $this->billing['company'] = $v;
    }

    public function set_shipping_first_name(string $v): void
    {
        $this->shipping['first_name'] = $v;
    }

    public function set_shipping_last_name(string $v): void
    {
        $this->shipping['last_name'] = $v;
    }

    public function set_shipping_country(string $v): void
    {
        $this->shipping['country'] = $v;
    }

    public function set_shipping_city(string $v): void
    {
        $this->shipping['city'] = $v;
    }

    public function set_shipping_address_1(string $v): void
    {
        $this->shipping['address_1'] = $v;
    }

    public function set_shipping_postcode(string $v): void
    {
        $this->shipping['postcode'] = $v;
    }

    public function set_shipping_phone(string $v): void
    {
        $this->shipping['phone'] = $v;
    }

    /**
     * @param array<string, mixed> $args
     */
    public function add_product(mixed $product, int $qty = 1, array $args = []): int
    {
        $this->addedProducts[] = ['product' => $product, 'qty' => $qty, 'args' => $args];
        return count($this->addedProducts);
    }

    public function set_status(string $status): void
    {
        $this->status = $status;
    }

    public function update_meta_data(string $key, mixed $value): void
    {
        $this->meta[$key] = $value;
    }

    public function get_meta(string $key, bool $single = true, string $context = 'view'): mixed
    {
        return $this->meta[$key] ?? '';
    }

    public function delete_meta_data(string $key): void
    {
        unset($this->meta[$key]);
    }

    /**
     * @return list<object>
     */
    public function set_currency(string $currency): void { $this->meta['currency'] = $currency; }

    public function set_cart_tax(string $value): void { $this->meta['vat'] = $value; }

    public function calculate_totals(bool $tax): void {}

    public function get_refunds(): array { return []; }

    public function get_items(string $type = 'line_item'): array
    {
        return [];
    }

    public function remove_item(int $item_id): void
    {
        $this->removed = true;
    }

    public function save(): int
    {
        $this->saveCalls++;
        if (0 === $this->id) {
            $this->id = 9001;
        }
        return $this->id;
    }

    public function add_item(mixed $item): void
    {
        if (is_object($item) && method_exists($item, 'get_name')) {
            $this->genericLines[] = ['name' => (string) $item->get_name(), 'total' => (float) $item->get_total()];
        }
    }
}
