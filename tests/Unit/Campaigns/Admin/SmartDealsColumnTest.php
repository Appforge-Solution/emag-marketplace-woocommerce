<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Campaigns\Admin;

use AppForge\EmagWooCommerce\Campaigns\Admin\SmartDealsColumn;
use AppForge\EmagWooCommerce\Campaigns\SmartDealsService;
use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

final class SmartDealsColumnTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        Functions\when('__')->alias(static fn(string $s): string => $s);
        Functions\when('esc_html__')->alias(static fn(string $s): string => $s);
        Functions\when('esc_html')->alias(static fn(string $s): string => $s);
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    public function test_append_column_adds_smart_deals_key(): void
    {
        $service = new class extends SmartDealsService {
            public function __construct()
            {
            }
        };
        $column = new SmartDealsColumn($service);
        $cols = $column->appendColumn(['name' => 'Product']);
        self::assertArrayHasKey('emag_smart_deals', $cols);
    }

    public function test_render_column_returns_badge_for_eligible_listing(): void
    {
        $service = new class extends SmartDealsService {
            public function __construct()
            {
            }
            public function forListing(int $id): ?array
            {
                return ['eligible' => true, 'target_price' => '49.99'];
            }
        };
        $column = new SmartDealsColumn($service);
        $out = $column->renderColumn('', SmartDealsColumn::COLUMN_ID, ['id' => 5]);
        self::assertStringContainsString('Eligible', $out);
        self::assertStringContainsString('49.99', $out);
    }

    public function test_render_column_returns_dash_when_no_row(): void
    {
        $service = new class extends SmartDealsService {
            public function __construct()
            {
            }
            public function forListing(int $id): ?array
            {
                return null;
            }
        };
        $column = new SmartDealsColumn($service);
        $out = $column->renderColumn('', SmartDealsColumn::COLUMN_ID, ['id' => 5]);
        self::assertSame('—', $out);
    }

    public function test_render_column_noop_for_other_columns(): void
    {
        $service = new class extends SmartDealsService {
            public function __construct()
            {
            }
        };
        $column = new SmartDealsColumn($service);
        $out = $column->renderColumn('original', 'some_other_col', ['id' => 5]);
        self::assertSame('original', $out);
    }
}
