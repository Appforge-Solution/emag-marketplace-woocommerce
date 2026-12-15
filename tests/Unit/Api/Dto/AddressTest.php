<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Api\Dto;

use AppForge\EmagWooCommerce\Api\Dto\Address;
use PHPUnit\Framework\TestCase;

final class AddressTest extends TestCase
{
    public function test_from_api_row_maps_fields(): void
    {
        $fixture = json_decode((string) file_get_contents(__DIR__ . '/../../../Fixtures/emag-api/addresses-read.json'), true);
        self::assertIsArray($fixture);

        $address = Address::fromApiRow($fixture['results'][0]);

        self::assertSame('501', $address->id);
        self::assertSame('pickup', $address->addressType);
        self::assertSame('Str. Exemplu 12', $address->street);
        self::assertSame('Bucuresti', $address->city);
        self::assertSame('010011', $address->zipcode);
        self::assertSame('RO', $address->countryCode);
        self::assertNull($address->contactName);
        self::assertNull($address->contactPhone);
    }

    public function test_from_api_row_tolerates_null_contact_fields(): void
    {
        $fixture = json_decode((string) file_get_contents(__DIR__ . '/../../../Fixtures/emag-api/addresses-read.json'), true);
        self::assertIsArray($fixture);

        $address = Address::fromApiRow($fixture['results'][1]);

        self::assertNull($address->contactName);
        self::assertNull($address->contactPhone);
        self::assertSame('return', $address->addressType);
    }
}
