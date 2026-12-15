<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Shipping\Admin;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Api\Dto\CourierAccount;
use AppForge\EmagWooCommerce\Api\Resource\CourierAccountsClient;
use AppForge\EmagWooCommerce\Enums\Platform;
use AppForge\EmagWooCommerce\Shipping\Admin\OrderMetaBoxSection;
use AppForge\EmagWooCommerce\Shipping\AwbMap;
use AppForge\EmagWooCommerce\Shipping\AwbMapRepository;
use AppForge\EmagWooCommerce\Shipping\AwbResult;
use AppForge\EmagWooCommerce\Shipping\AwbService;
use AppForge\EmagWooCommerce\Shipping\PdfDownloader;
use AppForge\EmagWooCommerce\Support\NullLogger;
use AppForge\EmagWooCommerce\Tests\Unit\Orders\WcOrderStub;
use Brain\Monkey;
use Brain\Monkey\Functions;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class OrderMetaBoxSectionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        Functions\when('wp_unslash')->returnArg();
        Functions\when('sanitize_text_field')->returnArg();
        Functions\when('__')->alias(static fn(string $s): string => $s);
        Functions\when('esc_html__')->alias(static fn(string $s): string => $s);
        Functions\when('esc_html')->alias(static fn(string $s): string => $s);
        Functions\when('esc_attr')->alias(static fn(string $s): string => $s);
        Functions\when('esc_url')->alias(static fn(string $s): string => $s);
        Functions\when('wp_nonce_field')->justReturn('');
        Functions\when('admin_url')->alias(static fn(string $p = ''): string => 'https://site.test/wp-admin/' . $p);
        Functions\when('add_query_arg')->alias(static function (array $args, string $url): string {
            return $url . '?' . http_build_query($args);
        });
        Functions\when('wp_nonce_url')->alias(static fn(string $url, string $action): string => $url . '&_wpnonce=x');
        Functions\when('current_user_can')->justReturn(true);
        Functions\when('check_admin_referer')->justReturn(true);
        Functions\when('wp_safe_redirect')->justReturn(true);
        Functions\when('wp_get_referer')->justReturn('https://site.test/wp-admin/');
        Functions\when('wp_die')->alias(static function (string $m = ''): void {
            throw new \RuntimeException('wp_die:' . $m);
        });
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    private function account(): Account
    {
        return new Account(
            id: 42,
            name: 'Primary',
            platform: Platform::RO,
            username: 'u',
            password: 'p',
            isActive: true,
            defaultVatId: 1,
            defaultHandlingTime: 1,
            sourceLanguage: null,
            timezone: 'UTC',
            createdAt: null,
            updatedAt: null,
        );
    }

    private function mapsRepo(?AwbMap $map): AwbMapRepository
    {
        return new class($map) extends AwbMapRepository {
            /** @param array<int, AwbMap> $rows */
            public function __construct(private ?AwbMap $map)
            {
            }
            public function findByWcOrderId(int $wc_order_id): array
            {
                return null === $this->map ? [] : [$this->map];
            }
        };
    }

    private function accountsRepo(): AccountRepository
    {
        $account = $this->account();
        return new class($account) extends AccountRepository {
            public function __construct(public Account $a)
            {
            }
            public function find(int $id): ?Account
            {
                return 42 === $id ? $this->a : null;
            }
        };
    }

    private function couriersClient(): CourierAccountsClient
    {
        return new class extends CourierAccountsClient {
            public function __construct()
            {
            }
            public function read(Account $account): array
            {
                return [new CourierAccount(7, 'Sameday', '2', [])];
            }
        };
    }

    private function awbService(): AwbService
    {
        return new class extends AwbService {
            /** @var list<array{int, int}> */
            public array $calls = [];
            public function __construct()
            {
            }
            public function createForWcOrder(int $wc_order_id, int $courier_account_id, int|float|string|null $contact_type = null): AwbResult
            {
                $this->calls[] = [$wc_order_id, $courier_account_id];
                return new AwbResult(999, 'BC', 'https://track', null, 'Pending');
            }
        };
    }

    private function pdfDownloader(string $path): PdfDownloader
    {
        return new class($path) extends PdfDownloader {
            public function __construct(public string $path)
            {
            }
            public function download(Account $account, int $awb_id, ?int $map_id = null): string
            {
                return $this->path;
            }
        };
    }

    public function test_render_shows_tracking_and_download_when_awb_map_exists(): void
    {
        $order = new WcOrderStub(100);
        $order->meta['_emag_account_id'] = '42';
        $order->meta['_emag_order_type'] = '3';
        $order->meta['_emag_status_code'] = '2';

        $map = new AwbMap(1, 42, 555, 100, 7, 'Pending', 'https://track.example/abc', null, new DateTimeImmutable(), new DateTimeImmutable());

        $section = new OrderMetaBoxSection(
            $this->mapsRepo($map),
            $this->couriersClient(),
            $this->accountsRepo(),
            $this->awbService(),
            $this->pdfDownloader('/tmp/x.pdf'),
            new NullLogger()
        );

        ob_start();
        $section->render($order);
        $out = (string) ob_get_clean();

        self::assertStringContainsString('555', $out);
        self::assertStringContainsString('Track shipment', $out);
        self::assertStringContainsString('Download PDF', $out);
        self::assertStringContainsString('https://track.example/abc', $out);
    }

    public function test_render_shows_courier_dropdown_when_no_awb_map(): void
    {
        $order = new WcOrderStub(100);
        $order->meta['_emag_account_id'] = '42';
        $order->meta['_emag_order_type'] = '3';
        $order->meta['_emag_status_code'] = '2';

        $section = new OrderMetaBoxSection(
            $this->mapsRepo(null),
            $this->couriersClient(),
            $this->accountsRepo(),
            $this->awbService(),
            $this->pdfDownloader('/tmp/x.pdf'),
            new NullLogger()
        );

        ob_start();
        $section->render($order);
        $out = (string) ob_get_clean();

        self::assertStringContainsString('Generate AWB', $out);
        self::assertStringContainsString('Sameday', $out);
        self::assertStringContainsString('value="7"', $out);
    }

    public function test_render_returns_early_for_non_emag_orders(): void
    {
        $order = new WcOrderStub(100);

        $section = new OrderMetaBoxSection(
            $this->mapsRepo(null),
            $this->couriersClient(),
            $this->accountsRepo(),
            $this->awbService(),
            $this->pdfDownloader('/tmp/x.pdf'),
            new NullLogger()
        );

        ob_start();
        $section->render($order);
        $out = (string) ob_get_clean();

        self::assertSame('', $out);
    }

    public function test_handle_generate_calls_awb_service(): void
    {
        $awb = $this->awbService();
        $section = new OrderMetaBoxSection(
            $this->mapsRepo(null),
            $this->couriersClient(),
            $this->accountsRepo(),
            $awb,
            $this->pdfDownloader('/tmp/x.pdf'),
            new NullLogger()
        );

        $_POST = ['wc_order_id' => '100', 'courier_account_id' => '7'];
        $section->handleGenerate();
        $_POST = [];

        self::assertSame([[100, 7]], $awb->calls);
    }

    public function test_handle_download_wp_dies_when_map_missing(): void
    {
        $section = new OrderMetaBoxSection(
            $this->mapsRepo(null),
            $this->couriersClient(),
            $this->accountsRepo(),
            $this->awbService(),
            $this->pdfDownloader('/tmp/x.pdf'),
            new NullLogger()
        );

        $_GET = ['wc_order_id' => '100', 'awb_id' => '999'];

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/wp_die/');
        try {
            $section->handleDownload();
        } finally {
            $_GET = [];
        }
    }
}
