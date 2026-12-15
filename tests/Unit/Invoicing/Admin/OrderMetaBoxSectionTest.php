<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Invoicing\Admin;

use AppForge\EmagWooCommerce\Invoicing\Admin\OrderMetaBoxSection;
use AppForge\EmagWooCommerce\Invoicing\InvoiceMap;
use AppForge\EmagWooCommerce\Invoicing\InvoiceMapRepository;
use AppForge\EmagWooCommerce\Support\NullLogger;
use AppForge\EmagWooCommerce\Tests\Unit\Orders\WcOrderStub;
use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

final class OrderMetaBoxSectionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        Functions\when('current_user_can')->justReturn(true);
        Functions\when('__')->alias(static fn(string $s): string => $s);
        Functions\when('esc_html__')->alias(static fn(string $s): string => $s);
        Functions\when('esc_html')->alias(static fn(string $s): string => $s);
        Functions\when('esc_attr')->alias(static fn(string $s): string => $s);
        Functions\when('esc_url')->alias(static fn(string $s): string => $s);
        Functions\when('admin_url')->alias(static fn(string $p = ''): string => 'https://site.test/wp-admin/' . $p);
        Functions\when('add_query_arg')->alias(static fn(array $a, string $u): string => $u . '?' . http_build_query($a));
        Functions\when('wp_nonce_url')->alias(static fn(string $u, string $a): string => $u . '&_wpnonce=x');
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    private function maps(array $rows): InvoiceMapRepository
    {
        return new class($rows) extends InvoiceMapRepository {
            /** @var array<int, InvoiceMap> */
            public array $rowsList;
            public function __construct(array $rows)
            {
                $this->rowsList = $rows;
            }
            public function findByWcOrderId(int $wc_order_id): array
            {
                return $this->rowsList;
            }
        };
    }


    public function test_render_lists_invoices_with_download_links(): void
    {
        $order = new WcOrderStub(100);
        $order->meta['_emag_account_id'] = '42';

        $invoice = new InvoiceMap(1, 42, '201', 100, InvoiceMap::TYPE_INVOICE, null, null, null);
        $section = new OrderMetaBoxSection($this->maps([$invoice]));

        ob_start();
        $section->render($order);
        $out = (string) ob_get_clean();

        self::assertStringContainsString('Invoices', $out);
        self::assertStringContainsString('201', $out);
        self::assertStringNotContainsString('Download PDF', $out);
    }

    public function test_render_skips_when_no_invoices(): void
    {
        $order = new WcOrderStub(100);
        $order->meta['_emag_account_id'] = '42';
        $section = new OrderMetaBoxSection($this->maps([]));
        ob_start();
        $section->render($order);
        self::assertSame('', (string) ob_get_clean());
    }
}
