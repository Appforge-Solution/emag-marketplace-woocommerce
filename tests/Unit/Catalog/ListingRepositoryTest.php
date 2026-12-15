<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Catalog;

use AppForge\EmagWooCommerce\Catalog\Listing;
use AppForge\EmagWooCommerce\Catalog\ListingRepository;
use AppForge\EmagWooCommerce\Enums\SyncStatus;
use AppForge\EmagWooCommerce\Enums\ValidationStatus;
use Brain\Monkey;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class ListingRepositoryTest extends TestCase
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

    private function newListing(
        ?int $id = null,
        ?int $variationId = null,
        SyncStatus $status = SyncStatus::Pending
    ): Listing {
        return new Listing(
            $id,
            42,
            100,
            $variationId,
            null,
            null,
            null,
            $status,
            null,
            null,
            null,
            null,
            null,
            null,
        );
    }

    public function test_create_inserts_and_returns_id(): void
    {
        $wpdb = new RecordingWpdb();
        $wpdb->insert_id = 99;
        $repo = new ListingRepository($wpdb);

        $id = $repo->create($this->newListing());

        self::assertSame(99, $id);
        self::assertCount(1, $wpdb->insertCalls);
        $data = $wpdb->insertCalls[0]['data'];
        self::assertSame(42, $data['account_id']);
        self::assertSame(100, $data['wc_product_id']);
        self::assertSame('pending', $data['sync_status']);
        self::assertArrayHasKey('created_at', $data);
        self::assertArrayHasKey('updated_at', $data);
    }

    public function test_update_writes_data_without_created_at(): void
    {
        $wpdb = new RecordingWpdb();
        $repo = new ListingRepository($wpdb);

        $repo->update($this->newListing(7, 101, SyncStatus::Synced));

        self::assertCount(1, $wpdb->updateCalls);
        $data = $wpdb->updateCalls[0]['data'];
        self::assertArrayNotHasKey('created_at', $data);
        self::assertSame('synced', $data['sync_status']);
        self::assertSame(['id' => 7], $wpdb->updateCalls[0]['where']);
    }

    public function test_update_is_noop_when_id_missing(): void
    {
        $wpdb = new RecordingWpdb();
        $repo = new ListingRepository($wpdb);

        $repo->update($this->newListing());

        self::assertSame([], $wpdb->updateCalls);
    }

    public function test_delete_issues_where_by_id(): void
    {
        $wpdb = new RecordingWpdb();
        $repo = new ListingRepository($wpdb);

        $repo->delete(7);

        self::assertSame([['table' => 'wp_emag_listings', 'where' => ['id' => 7]]], $wpdb->deleteCalls);
    }

    public function test_find_returns_null_when_row_missing(): void
    {
        $wpdb = new RecordingWpdb();
        $wpdb->nextRow = null;
        $repo = new ListingRepository($wpdb);

        self::assertNull($repo->find(1));
    }

    public function test_find_hydrates_row(): void
    {
        $wpdb = new RecordingWpdb();
        $wpdb->nextRow = [
            'id' => '5',
            'account_id' => '42',
            'wc_product_id' => '100',
            'wc_variation_id' => null,
            'emag_product_id' => 'DABC',
            'sync_status' => 'synced',
            'validation_status' => '9',
        ];
        $repo = new ListingRepository($wpdb);

        $listing = $repo->find(5);

        self::assertNotNull($listing);
        self::assertSame(5, $listing->id);
        self::assertSame(SyncStatus::Synced, $listing->syncStatus);
        self::assertSame(ValidationStatus::Approved, $listing->validationStatus);
    }

    public function test_find_by_wc_product_handles_null_variation(): void
    {
        $wpdb = new RecordingWpdb();
        $wpdb->nextRow = null;
        $repo = new ListingRepository($wpdb);

        $repo->findByWcProduct(42, 100, null);

        self::assertCount(1, $wpdb->prepareCalls);
        self::assertStringContainsString('wc_variation_id IS NULL', $wpdb->prepareCalls[0]['query']);
    }

    public function test_find_by_wc_product_handles_variation(): void
    {
        $wpdb = new RecordingWpdb();
        $repo = new ListingRepository($wpdb);

        $repo->findByWcProduct(42, 100, 101);

        self::assertCount(1, $wpdb->prepareCalls);
        self::assertStringContainsString('wc_variation_id = %d', $wpdb->prepareCalls[0]['query']);
        self::assertSame(['wp_emag_listings', 42, 100, 101], $wpdb->prepareCalls[0]['args']);
    }

    public function test_find_by_emag_product_id_queries_by_emag_id(): void
    {
        $wpdb = new RecordingWpdb();
        $repo = new ListingRepository($wpdb);

        $repo->findByEmagProductId(42, 'DABC');

        self::assertCount(1, $wpdb->prepareCalls);
        self::assertStringContainsString('emag_product_id = %s', $wpdb->prepareCalls[0]['query']);
    }

    public function test_pending_for_account_filters_and_hydrates(): void
    {
        $wpdb = new RecordingWpdb();
        $wpdb->nextResults = [
            ['id' => 1, 'account_id' => 42, 'wc_product_id' => 10, 'sync_status' => 'pending'],
            ['id' => 2, 'account_id' => 42, 'wc_product_id' => 20, 'sync_status' => 'pending'],
        ];
        $repo = new ListingRepository($wpdb);

        $rows = $repo->pendingForAccount(42, 10);

        self::assertCount(2, $rows);
        self::assertSame(SyncStatus::Pending, $rows[0]->syncStatus);
        self::assertSame(['wp_emag_listings', 42, 'pending', 10], $wpdb->prepareCalls[0]['args']);
    }

    public function test_all_by_account_returns_all_rows(): void
    {
        $wpdb = new RecordingWpdb();
        $wpdb->nextResults = [
            ['id' => 1, 'account_id' => 42, 'wc_product_id' => 10, 'sync_status' => 'synced'],
        ];
        $repo = new ListingRepository($wpdb);

        $rows = $repo->allByAccount(42);

        self::assertCount(1, $rows);
    }

    public function test_mark_synced_writes_payload_hash_and_clears_error(): void
    {
        $wpdb = new RecordingWpdb();
        $repo = new ListingRepository($wpdb);

        $repo->markSynced(3, 'DABC', 'hash', new DateTimeImmutable('2026-04-23T10:00:00+00:00'));

        self::assertCount(1, $wpdb->updateCalls);
        $data = $wpdb->updateCalls[0]['data'];
        self::assertSame('synced', $data['sync_status']);
        self::assertSame('DABC', $data['emag_product_id']);
        self::assertSame('hash', $data['last_sent_payload_hash']);
        self::assertSame('2026-04-23 10:00:00', $data['last_synced_at']);
        self::assertNull($data['last_error']);
    }

    public function test_mark_failed_sets_status_and_error(): void
    {
        $wpdb = new RecordingWpdb();
        $repo = new ListingRepository($wpdb);

        $repo->markFailed(5, 'boom');

        self::assertSame('failed', $wpdb->updateCalls[0]['data']['sync_status']);
        self::assertSame('boom', $wpdb->updateCalls[0]['data']['last_error']);
    }

    public function test_update_validation_status_writes_int_code(): void
    {
        $wpdb = new RecordingWpdb();
        $repo = new ListingRepository($wpdb);

        $repo->updateValidationStatus(5, ValidationStatus::Approved);

        self::assertSame(9, $wpdb->updateCalls[0]['data']['validation_status']);
    }
}
