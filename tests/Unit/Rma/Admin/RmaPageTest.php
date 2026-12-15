<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Rma\Admin;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Enums\Platform;
use AppForge\EmagWooCommerce\Rma\Admin\RmaListTable;
use AppForge\EmagWooCommerce\Rma\Admin\RmaPage;
use AppForge\EmagWooCommerce\Rma\RmaImporter;
use AppForge\EmagWooCommerce\Rma\RmaMap;
use AppForge\EmagWooCommerce\Rma\RmaMapRepository;
use AppForge\EmagWooCommerce\Rma\RmaStatus;
use Brain\Monkey;
use Brain\Monkey\Functions;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class RmaPageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        Functions\when('__')->alias(static fn(string $s): string => $s);
        Functions\when('esc_html__')->alias(static fn(string $s): string => $s);
        Functions\when('esc_html')->alias(static fn(string $s): string => $s);
        Functions\when('esc_attr')->alias(static fn(string $s): string => $s);
        Functions\when('esc_url')->alias(static fn(string $s): string => $s);
        Functions\when('admin_url')->alias(static fn(string $p = ''): string => 'https://site.test/wp-admin/' . $p);
        Functions\when('add_query_arg')->alias(static fn(array $a, string $u): string => $u . '?' . http_build_query($a));
        Functions\when('wp_nonce_url')->alias(static fn(string $u, string $a): string => $u . '&_wpnonce=x');
        Functions\when('sanitize_text_field')->alias(static fn(string $s): string => $s);
        Functions\when('wp_unslash')->alias(static fn(mixed $v): mixed => $v);
        Functions\when('current_user_can')->justReturn(true);
        Functions\when('check_admin_referer')->justReturn(true);
        Functions\when('wp_safe_redirect')->alias(static fn(string $url): bool => throw new \RuntimeException('redirected'));
        Functions\when('wp_die')->alias(static function (string $m = ''): void {
            throw new \RuntimeException('wp_die:' . $m);
        });
        Functions\when('add_submenu_page')->justReturn('emag-rma');
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    private function account(int $id = 42): Account
    {
        return new Account(
            id: $id,
            name: 'n',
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

    private function accounts(Account $account): AccountRepository
    {
        return new class($account) extends AccountRepository {
            public function __construct(public Account $a)
            {
            }
            public function find(int $id): ?Account
            {
                return $id === $this->a->id ? $this->a : null;
            }
            public function all(): array
            {
                return [$this->a];
            }
        };
    }

    private function maps(RmaMap $map): RmaMapRepository
    {
        return new class($map) extends RmaMapRepository {
            public function __construct(public RmaMap $m)
            {
            }
            public function listByAccount(int $account_id): array
            {
                return [$this->m];
            }
        };
    }

    private function importer(): RmaImporter
    {
        return new class extends RmaImporter {
            public int $calls = 0;
            public int $withAccount = 0;
            public function __construct()
            {
            }
            public function run(int $account_id): int
            {
                $this->calls++;
                $this->withAccount = $account_id;
                return 3;
            }
        };
    }

    public function test_render_outputs_wrap_and_table(): void
    {
        $account = $this->account();
        $map = new RmaMap(1, 42, 555, 77, null, RmaStatus::Approved->value, new DateTimeImmutable('2026-01-01 12:00:00'), new DateTimeImmutable('2026-01-01 12:00:00'));

        $page = new RmaPage($this->maps($map), $this->accounts($account), $this->importer());

        ob_start();
        $page->render();
        $out = (string) ob_get_clean();

        self::assertStringContainsString('eMAG RMA', $out);
        self::assertStringContainsString('555', $out);
    }

    public function test_handle_force_refresh_invokes_importer(): void
    {
        $account = $this->account();
        $map = new RmaMap(1, 42, 555, 77, null, RmaStatus::Approved->value, new DateTimeImmutable(), new DateTimeImmutable());
        $importer = $this->importer();

        $page = new RmaPage($this->maps($map), $this->accounts($account), $importer);
        $_GET = ['rma_map_id' => '1'];
        try {
            $page->handleForceRefresh();
        } catch (\RuntimeException) {
            // wp_safe_redirect may exit; we replaced it as no-op so nothing happens.
        }
        $_GET = [];

        self::assertSame(1, $importer->calls);
        self::assertSame(42, $importer->withAccount);
    }

    public function test_handle_force_refresh_account(): void
    {
        $account = $this->account();
        $map = new RmaMap(1, 42, 555, 77, null, RmaStatus::Approved->value, new DateTimeImmutable(), new DateTimeImmutable());
        $importer = $this->importer();

        $page = new RmaPage($this->maps($map), $this->accounts($account), $importer);
        $_GET = ['account_id' => '42'];
        try {
            $page->handleForceRefreshAccount();
        } catch (\RuntimeException) {
        }
        $_GET = [];

        self::assertSame(1, $importer->calls);
        self::assertSame(42, $importer->withAccount);
    }

    public function test_list_table_prepares_items(): void
    {
        $account = $this->account();
        $map = new RmaMap(1, 42, 555, 77, null, RmaStatus::Approved->value, new DateTimeImmutable(), new DateTimeImmutable());

        $table = new RmaListTable($this->maps($map), $this->accounts($account));
        $table->prepare_items();
        self::assertCount(1, $table->items);
    }
}
