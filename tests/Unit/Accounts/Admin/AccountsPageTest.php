<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Accounts\Admin;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Accounts\Admin\AccountsPage;
use AppForge\EmagWooCommerce\Admin\Capabilities;
use AppForge\EmagWooCommerce\Admin\Menu;
use AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClientFactory;
use AppForge\EmagWooCommerce\Api\RateLimiter\NullRateLimiter;
use AppForge\EmagWooCommerce\Enums\Platform;
use AppForge\EmagWooCommerce\Http\FakeHttpClient;
use AppForge\EmagWooCommerce\Http\HttpResponse;
use AppForge\EmagWooCommerce\Support\FrozenClock;
use AppForge\EmagWooCommerce\Support\NullLogger;
use Brain\Monkey;
use Brain\Monkey\Functions;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class AccountsPageTest extends TestCase
{
    private FakeHttpClient $http;

    /** @var array<string, mixed> */
    private array $options = [];

    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        Functions\when('wp_check_invalid_utf8')->returnArg();

        $this->http = new FakeHttpClient();
        $this->options = [];
        $store = &$this->options;
        Functions\when('home_url')->justReturn('https://site.test');
        Functions\when('wp_generate_uuid4')->justReturn('uuid');
        Functions\when('get_option')->alias(static function (string $name, mixed $default = false) use (&$store): mixed {
            return array_key_exists($name, $store) ? $store[$name] : $default;
        });
        Functions\when('update_option')->alias(static function (string $name, mixed $value) use (&$store): bool {
            $store[$name] = $value;
            return true;
        });
        Functions\when('delete_option')->alias(static function (string $name) use (&$store): bool {
            unset($store[$name]);
            return true;
        });
        Functions\when('wp_json_encode')->alias(static fn(mixed $v): string|false => json_encode($v));

        Functions\when('__')->returnArg();
        Functions\when('_x')->returnArg();
        Functions\when('esc_html__')->returnArg();
        Functions\when('esc_attr__')->returnArg();
        Functions\when('esc_html')->returnArg();
        Functions\when('esc_attr')->returnArg();
        Functions\when('esc_url')->returnArg();
        Functions\when('esc_textarea')->returnArg();
        Functions\when('admin_url')->alias(static fn(string $p = ''): string => 'https://example.test/wp-admin/' . $p);
        Functions\when('wp_unslash')->returnArg();
        Functions\when('sanitize_text_field')->returnArg();
        Functions\when('wp_nonce_field')->alias(
            static function (string $action): void {
                echo '<input type="hidden" name="_wpnonce" value="NONCE:' . $action . '" />';
            }
        );
        Functions\when('wp_create_nonce')->alias(static fn(string $a): string => 'NONCE:' . $a);
        Functions\when('current_user_can')->alias(static fn(): bool => true);
        Functions\when('selected')->alias(
            static fn(mixed $a, mixed $b = true, bool $echo = true): string => ((string) $a === (string) $b) ? ' selected="selected"' : ''
        );
        Functions\when('checked')->alias(
            static fn(mixed $a, mixed $b = true, bool $echo = true): string => ((bool) $a === (bool) $b) ? ' checked="checked"' : ''
        );
        Functions\when('add_query_arg')->alias(
            static fn(array $args, string $base): string => $base . '?' . http_build_query($args)
        );
        Functions\when('wp_date')->alias(
            static fn(string $fmt, ?int $ts = null): string => 'wp-date'
        );
        Functions\when('wp_nonce_url')->alias(static fn(string $url, string $action): string => $url . '&_wpnonce=NONCE:' . $action);
        Functions\when('esc_js')->returnArg();
        Functions\when('set_transient')->alias(static fn(): bool => true);
        Functions\when('get_transient')->alias(static fn(): mixed => false);
        Functions\when('delete_transient')->alias(static fn(): bool => true);

        if (! defined('ABSPATH')) {
            define('ABSPATH', __DIR__ . '/');
        }
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        $_POST = [];
        $_GET  = [];
        parent::tearDown();
    }

    public function test_register_adds_submenu(): void
    {
        $captured = [];
        Functions\when('add_submenu_page')->alias(
            static function (...$args) use (&$captured): string {
                $captured = $args;
                return '';
            }
        );

        $page = $this->makePage(new FakeAccountRepository());
        $page->register();

        self::assertSame(Menu::SLUG, $captured[0]);
        self::assertSame(Capabilities::CAP, $captured[3]);
        self::assertSame(AccountsPage::SLUG, $captured[4]);
    }

    public function test_render_default_view_renders_list_and_add_button(): void
    {
        $repo = new FakeAccountRepository();
        $repo->items = [
            new Account(
                1,
                'Main RO',
                Platform::RO,
                'seller@example.com',
                'secret',
                true,
                null,
                2,
                'ro_RO',
                'Europe/Bucharest',
                new \DateTimeImmutable('2026-01-01T00:00:00+00:00'),
                new \DateTimeImmutable('2026-04-01T00:00:00+00:00'),
            ),
        ];

        $page = $this->makePage($repo);

        ob_start();
        $page->render();
        $output = (string) ob_get_clean();

        self::assertStringContainsString('Main RO', $output);
        self::assertStringContainsString('seller@example.com', $output);
        self::assertStringContainsString('action=new', $output);
    }

    public function test_render_new_form_renders_inputs(): void
    {
        $_GET['action'] = 'new';
        $page = $this->makePage(new FakeAccountRepository());

        ob_start();
        $page->render();
        $output = (string) ob_get_clean();

        self::assertStringContainsString('name="name"', $output);
        self::assertStringContainsString('name="platform"', $output);
        self::assertStringContainsString('name="username"', $output);
        self::assertStringContainsString('name="password"', $output);
        self::assertStringContainsString('name="is_active"', $output);
        self::assertStringContainsString('name="timezone"', $output);
        self::assertStringContainsString('emag_save_account', $output);
    }

    public function test_render_edit_form_populates_from_repo(): void
    {
        $_GET['action'] = 'edit';
        $_GET['id']     = '42';

        $repo = new FakeAccountRepository();
        $repo->items = [
            new Account(
                42,
                'Edit Me',
                Platform::BG,
                'bg-seller',
                'secret',
                false,
                3,
                5,
                'bg_BG',
                'Europe/Sofia',
                null,
                null,
            ),
        ];

        $page = $this->makePage($repo);

        ob_start();
        $page->render();
        $output = (string) ob_get_clean();

        self::assertStringContainsString('Edit Me', $output);
        self::assertStringContainsString('bg-seller', $output);
        self::assertStringContainsString('value="42"', $output);
        self::assertStringContainsString('leave blank', $output);
    }

    public function test_handle_save_creates_new_account(): void
    {
        $_POST = [
            'name'                  => 'New Account',
            'platform'              => Platform::RO->value,
            'username'              => 'u1',
            'password'              => 'pw1',
            'is_active'             => '1',
            'default_vat_id'        => '7',
            'default_handling_time' => '3',
            'source_language'       => 'ro_RO',
            'timezone'              => 'Europe/Bucharest',
        ];

        Functions\when('check_admin_referer')->alias(static fn(): int => 1);
        $redirectedTo = '';
        Functions\when('wp_safe_redirect')->alias(
            static function (string $url) use (&$redirectedTo): bool {
                $redirectedTo = $url;
                throw new \RuntimeException('redirected');
            }
        );

        $repo = new FakeAccountRepository();

        $page = $this->makePage($repo);

        try {
            $page->handleSave();
        } catch (\RuntimeException) {
            // expected
        }

        self::assertCount(1, $repo->created);
        self::assertSame('New Account', $repo->created[0]->name);
        self::assertSame('pw1', $repo->created[0]->password);
        self::assertSame(Platform::RO, $repo->created[0]->platform);
        self::assertStringContainsString('notice=saved', $redirectedTo);
    }

    public function test_handle_save_updates_with_password(): void
    {
        $_POST = [
            'id'                    => '5',
            'name'                  => 'Updated',
            'platform'              => Platform::HU->value,
            'username'              => 'u',
            'password'              => 'newpw',
            'is_active'             => '1',
            'default_vat_id'        => '',
            'default_handling_time' => '1',
            'source_language'       => '',
            'timezone'              => 'UTC',
        ];

        Functions\when('check_admin_referer')->alias(static fn(): int => 1);
        Functions\when('wp_safe_redirect')->alias(
            static fn(string $url): bool => throw new \RuntimeException('redirected')
        );

        $repo = new FakeAccountRepository();
        $repo->items = [
            new Account(5, 'Old', Platform::HU, 'u', 'oldpw', true, null, 1, null, 'UTC', null, null),
        ];

        $page = $this->makePage($repo);

        try {
            $page->handleSave();
        } catch (\RuntimeException) {
            // expected
        }

        self::assertCount(1, $repo->updated);
        self::assertSame('newpw', $repo->updated[0]->password);
        self::assertCount(0, $repo->updatedWithoutPassword);
    }

    public function test_handle_save_updates_without_password_when_blank(): void
    {
        $_POST = [
            'id'                    => '5',
            'name'                  => 'Updated',
            'platform'              => Platform::HU->value,
            'username'              => 'u',
            'password'              => '',
            'is_active'             => '1',
            'default_vat_id'        => '',
            'default_handling_time' => '1',
            'source_language'       => '',
            'timezone'              => 'UTC',
        ];

        Functions\when('check_admin_referer')->alias(static fn(): int => 1);
        Functions\when('wp_safe_redirect')->alias(
            static fn(string $url): bool => throw new \RuntimeException('redirected')
        );

        $repo = new FakeAccountRepository();
        $repo->items = [
            new Account(5, 'Old', Platform::HU, 'u', 'oldpw', true, null, 1, null, 'UTC', null, null),
        ];

        $page = $this->makePage($repo);

        try {
            $page->handleSave();
        } catch (\RuntimeException) {
            // expected
        }

        self::assertCount(0, $repo->updated);
        self::assertCount(1, $repo->updatedWithoutPassword);
        self::assertSame(5, $repo->updatedWithoutPassword[0]->id);
    }

    public function test_handle_delete_dispatches_to_repo(): void
    {
        $_POST = ['id' => '7'];

        Functions\when('check_admin_referer')->alias(static fn(): int => 1);
        Functions\when('wp_safe_redirect')->alias(
            static fn(string $url): bool => throw new \RuntimeException('redirected')
        );

        $repo = new FakeAccountRepository();

        $page = $this->makePage($repo);

        try {
            $page->handleDelete();
        } catch (\RuntimeException) {
            // expected
        }

        self::assertSame([7], $repo->deleted);
    }

    public function test_handle_test_connection_success_redirects_with_ok_notice(): void
    {
        $_POST = [];
        $_GET = ['id' => '3'];

        Functions\when('check_admin_referer')->alias(static fn(): int => 1);
        $redirectedTo = '';
        Functions\when('wp_safe_redirect')->alias(
            static function (string $url) use (&$redirectedTo): bool {
                $redirectedTo = $url;
                throw new \RuntimeException('redirected');
            }
        );

        $this->http->queueResponse(new HttpResponse(200, [], (string) json_encode([
            'isError' => false,
            'messages' => [],
            'errors' => [],
            'results' => [['id' => 1, 'name' => 'OK']],
        ])));

        $repo = new FakeAccountRepository();
        $repo->items = [
            new Account(3, 'RO main', Platform::RO, 'u', 'p', false, null, 1, null, 'UTC', null, null),
        ];
        $page = $this->makePage($repo);

        try {
            $page->handleTestConnection();
        } catch (\RuntimeException) {
            // expected
        }

        self::assertStringContainsString('notice=tested_ok', $redirectedTo);
        self::assertCount(1, $this->http->recordedRequests());
    }

    public function test_handle_test_connection_failure_redirects_with_err_notice(): void
    {
        $_POST = ['id' => '3'];

        Functions\when('check_admin_referer')->alias(static fn(): int => 1);
        $redirectedTo = '';
        Functions\when('wp_safe_redirect')->alias(
            static function (string $url) use (&$redirectedTo): bool {
                $redirectedTo = $url;
                throw new \RuntimeException('redirected');
            }
        );

        $this->http->queueResponse(new HttpResponse(500, [], ''));

        $repo = new FakeAccountRepository();
        $repo->items = [
            new Account(3, 'RO main', Platform::RO, 'u', 'p', true, null, 1, null, 'UTC', null, null),
        ];
        $page = $this->makePage($repo);

        try {
            $page->handleTestConnection();
        } catch (\RuntimeException) {
            // expected
        }

        self::assertStringContainsString('notice=tested_err', $redirectedTo);
    }

    public function test_handle_save_blocks_when_user_lacks_cap(): void
    {
        Functions\when('current_user_can')->alias(static fn(): bool => false);
        Functions\when('check_admin_referer')->alias(static fn(): int => 1);
        $died = false;
        Functions\when('wp_die')->alias(static function () use (&$died): void {
            $died = true;
            throw new \RuntimeException('died');
        });

        $_POST = ['name' => 'X', 'platform' => Platform::RO->value, 'username' => 'u', 'password' => 'p'];
        $repo  = new FakeAccountRepository();
        $page  = $this->makePage($repo);

        try {
            $page->handleSave();
        } catch (\RuntimeException) {
            // expected
        }

        self::assertTrue($died);
        self::assertCount(0, $repo->created);
    }

    private function makePage(AccountRepository $repo): AccountsPage
    {
        return new AccountsPage($repo, $this->makeFactory(), new NullLogger());
    }

    private function makeFactory(): EmagApiClientFactory
    {
        return new EmagApiClientFactory(
            $this->http,
            new NullLogger(),
            new NullRateLimiter(),
            '0.1.0',
        );
    }

}

/**
 * @internal
 */
final class FakeAccountRepository extends AccountRepository
{
    /** @var list<Account> */
    public array $items = [];

    /** @var list<Account> */
    public array $created = [];

    /** @var list<Account> */
    public array $updated = [];

    /** @var list<Account> */
    public array $updatedWithoutPassword = [];

    /** @var list<int> */
    public array $deleted = [];

    public function __construct()
    {
        // Bypass parent constructor; we don't need wpdb/Encryption for these tests.
    }

    public function all(): array
    {
        return $this->items;
    }

    public function allActive(): array
    {
        return array_values(array_filter($this->items, static fn(Account $a): bool => $a->isActive));
    }

    public function find(int $id): ?Account
    {
        foreach ($this->items as $a) {
            if ($a->id === $id) {
                return $a;
            }
        }
        return null;
    }

    public function create(Account $account): int
    {
        $this->created[] = $account;
        return 999;
    }

    public function update(Account $account): void
    {
        $this->updated[] = $account;
    }

    public function updateWithoutPassword(Account $account): void
    {
        $this->updatedWithoutPassword[] = $account;
    }

    public function delete(int $id): void
    {
        $this->deleted[] = $id;
    }
}
