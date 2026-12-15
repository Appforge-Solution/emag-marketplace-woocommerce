<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class SanityTest extends TestCase
{
    public function test_autoloader_resolves_plugin_class(): void
    {
        self::assertTrue(class_exists(\AppForge\EmagWooCommerce\Plugin::class));
    }

    public function test_php_version_is_at_least_82(): void
    {
        self::assertTrue(version_compare(PHP_VERSION, '8.2.0', '>='));
    }
}
