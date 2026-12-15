<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Orders;

use AppForge\EmagWooCommerce\Orders\Customer;
use PHPUnit\Framework\TestCase;

final class CustomerTest extends TestCase
{
    public function test_from_api_row_maps_billing_and_shipping_fields(): void
    {
        $customer = Customer::fromApiRow([
            'id' => 7,
            'name' => 'Ana',
            'email' => 'ana@example.com',
            'phone_1' => '+40700000000',
            'phone_2' => null,
            'company' => 'Acme',
            'legal_entity' => '1',
            'code' => 'RO1234',
            'registration_number' => 'J40/100/2026',
            'bank' => 'Bank',
            'iban' => 'RO49AAAA',
            'billing_name' => 'Bill Name',
            'billing_phone' => '+40700111222',
            'billing_country' => 'Romania',
            'billing_locality' => 'Bucuresti',
            'billing_street' => 'Strada 1',
            'billing_postal_code' => '012345',
            'billing_suburb' => 'S1',
            'shipping_contact' => 'Ship Name',
            'shipping_phone' => '+40700333444',
            'shipping_country' => 'Romania',
            'shipping_locality' => 'Cluj',
            'shipping_street' => 'Strada 2',
            'shipping_postal_code' => '400000',
            'shipping_suburb' => 'C1',
        ]);

        self::assertSame(7, $customer->id);
        self::assertSame('ana@example.com', $customer->email);
        self::assertSame('+40700000000', $customer->phone1);
        self::assertNull($customer->phone2);
        self::assertSame('Bucuresti', $customer->billingCity);
        self::assertSame('Cluj', $customer->shippingCity);
        self::assertSame('J40/100/2026', $customer->regCom);
    }

    public function test_from_api_row_tolerates_empty_input(): void
    {
        $customer = Customer::fromApiRow([]);

        self::assertNull($customer->id);
        self::assertNull($customer->email);
        self::assertNull($customer->billingCity);
    }
}
