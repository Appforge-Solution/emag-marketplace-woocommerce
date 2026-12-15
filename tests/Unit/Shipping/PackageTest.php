<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Shipping;

use AppForge\EmagWooCommerce\Shipping\Package;
use PHPUnit\Framework\TestCase;

final class PackageTest extends TestCase
{
    public function test_from_api_row_hydrates_numeric_fields(): void
    {
        $pkg = Package::fromApiRow([
            'id' => 42,
            'type' => 'parcel',
            'weight' => 1.2,
            'length' => 30,
            'width' => 20,
            'height' => 10,
            'contents' => 'shoes',
        ]);

        self::assertSame(42, $pkg->id);
        self::assertSame(Package::TYPE_PARCEL, $pkg->type);
        self::assertSame(1.2, $pkg->weight);
        self::assertSame(30.0, $pkg->length);
        self::assertSame('shoes', $pkg->contents);
    }

    public function test_to_api_row_only_contains_dimensions_and_weight(): void
    {
        $without = new Package(null, 'parcel', 1.0, 20.0, 15.0, 10.0, 'x');
        self::assertArrayNotHasKey('id', $without->toApiRow());

        $withId = new Package(77, 'envelope', 0.1, 30.0, 20.0, 1.0, 'doc');
        $row = $withId->toApiRow();
        self::assertArrayNotHasKey('id', $row);
        self::assertSame(['weight','length','width','height'], array_keys($row));
    }
}
