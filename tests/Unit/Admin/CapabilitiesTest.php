<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Admin;

use AppForge\EmagWooCommerce\Admin\Capabilities;
use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

final class CapabilitiesTest extends TestCase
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

    public function test_cap_constant_has_expected_slug(): void
    {
        self::assertSame('manage_woocommerce', Capabilities::CAP);
    }
}
