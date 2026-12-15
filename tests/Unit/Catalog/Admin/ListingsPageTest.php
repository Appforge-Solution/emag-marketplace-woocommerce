<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Catalog\Admin;

use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Catalog\Admin\ListingsPage;
use AppForge\EmagWooCommerce\Catalog\Listing;
use AppForge\EmagWooCommerce\Catalog\ListingRepository;
use AppForge\EmagWooCommerce\Enums\SyncStatus;
use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

final class ListingsPageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        Functions\when('wp_parse_id_list')->returnArg();
        Functions\when('current_user_can')->justReturn(true);
        Functions\when('check_admin_referer')->justReturn(true);
        Functions\when('admin_url')->alias(static fn(string $p = '') => 'https://site.test/' . $p);
        Functions\when('wp_safe_redirect')->alias(static fn(string $url): bool => throw new \RuntimeException('redirected'));
        Functions\when('add_query_arg')->alias(static function (array $args, string $base): string {
            return $base . '?' . http_build_query($args);
        });
        Functions\when('sanitize_text_field')->alias(static fn(string $v): string => trim($v));
        Functions\when('wp_unslash')->alias(static fn(mixed $v): mixed => $v);
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    private function listing(int $id, SyncStatus $status = SyncStatus::Synced): Listing
    {
        return new Listing(
            $id,
            42,
            100,
            null,
            'DABC',
            null,
            null,
            $status,
            null,
            'boom',
            null,
            null,
            null,
            null,
        );
    }

    public function test_handle_force_resync_enqueues_action(): void
    {
        $scheduled = [];
        Functions\when('as_enqueue_async_action')->alias(static function (string $hook, array $args, string $group) use (&$scheduled): int {
            $scheduled[] = ['hook' => $hook, 'args' => $args, 'group' => $group];
            return 1;
        });

        $_GET['listing_id'] = '9';

        $listings = $this->createMock(ListingRepository::class);
        $listings->method('find')->willReturn($this->listing(9));
        $listings->expects(self::once())->method('update');

        $accounts = $this->createMock(AccountRepository::class);
        $page = new ListingsPage($listings, $accounts);

        try {
            $page->handleForceResync();
        } catch (\Throwable) {
            // exit is called at end but we can't easily suppress it; Monkey stubs exit to nothing.
        }

        self::assertCount(1, $scheduled);
        self::assertSame('emag/sync/publish_listing', $scheduled[0]['hook']);
        self::assertSame([9], $scheduled[0]['args']);
    }

    public function test_handle_bulk_force_resync_iterates_ids(): void
    {
        $calls = 0;
        Functions\when('as_enqueue_async_action')->alias(static function () use (&$calls): int {
            $calls++;
            return 1;
        });

        $_POST['listing_ids'] = ['1', '2', '3', 'bad', '0'];

        $listings = $this->createMock(ListingRepository::class);
        $listings->method('find')->willReturn($this->listing(1));

        $accounts = $this->createMock(AccountRepository::class);
        $page = new ListingsPage($listings, $accounts);

        try {
            $page->handleBulkForceResync();
        } catch (\Throwable) {
        }

        self::assertSame(3, $calls);
    }

    public function test_handle_clear_error_sets_pending(): void
    {
        $_GET['listing_id'] = '9';

        $listing = $this->listing(9, SyncStatus::Failed);

        $listings = $this->createMock(ListingRepository::class);
        $listings->method('find')->willReturn($listing);
        $listings->expects(self::once())
            ->method('update')
            ->with(self::callback(static fn(Listing $l): bool => $l->syncStatus === SyncStatus::Pending));

        $accounts = $this->createMock(AccountRepository::class);
        $page = new ListingsPage($listings, $accounts);

        try {
            $page->handleClearError();
        } catch (\Throwable) {
        }
    }
}
