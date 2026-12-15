<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Enums;

use AppForge\EmagWooCommerce\Enums\Currency;
use AppForge\EmagWooCommerce\Enums\Platform;
use PHPUnit\Framework\TestCase;

final class PlatformTest extends TestCase
{
    public function test_platform_has_api_url_for_each_case(): void
    {
        self::assertSame('https://marketplace-api.emag.ro/api-3', Platform::RO->apiUrl());
        self::assertSame('https://marketplace-api.emag.bg/api-3', Platform::BG->apiUrl());
        self::assertSame('https://marketplace-api.emag.hu/api-3', Platform::HU->apiUrl());
        self::assertSame('https://marketplace-ro-api.fashiondays.com/api-3', Platform::FD_RO->apiUrl());
        self::assertSame('https://marketplace-bg-api.fashiondays.com/api-3', Platform::FD_BG->apiUrl());
    }

    public function test_platform_locale(): void
    {
        self::assertSame('ro_RO', Platform::RO->locale());
        self::assertSame('hu_HU', Platform::HU->locale());
    }

    public function test_platform_default_currency(): void
    {
        self::assertSame(Currency::RON, Platform::RO->defaultCurrency());
        self::assertSame(Currency::HUF, Platform::HU->defaultCurrency());
        self::assertSame(Currency::EUR, Platform::BG->defaultCurrency());
    }
}
