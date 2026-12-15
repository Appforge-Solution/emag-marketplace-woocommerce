<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Catalog;

use AppForge\EmagWooCommerce\Catalog\Listing;
use AppForge\EmagWooCommerce\Enums\SyncStatus;
use AppForge\EmagWooCommerce\Enums\ValidationStatus;
use PHPUnit\Framework\TestCase;

final class ListingTest extends TestCase
{
    public function test_from_row_hydrates_all_fields(): void
    {
        $listing = Listing::fromRow([
            'id' => '10',
            'account_id' => '42',
            'wc_product_id' => '100',
            'wc_variation_id' => '101',
            'emag_product_id' => 'DXYZ123',
            'emag_category_id' => '55',
            'ean' => '5941234567890',
            'sync_status' => 'synced',
            'validation_status' => '9',
            'last_error' => null,
            'last_synced_at' => '2026-04-23 10:00:00',
            'last_sent_payload_hash' => 'abc123',
            'created_at' => '2026-04-20 00:00:00',
            'updated_at' => '2026-04-23 10:00:00',
        ]);

        self::assertSame(10, $listing->id);
        self::assertSame(42, $listing->accountId);
        self::assertSame(100, $listing->wcProductId);
        self::assertSame(101, $listing->wcVariationId);
        self::assertSame('DXYZ123', $listing->emagProductId);
        self::assertSame(55, $listing->emagCategoryId);
        self::assertSame('5941234567890', $listing->ean);
        self::assertSame(SyncStatus::Synced, $listing->syncStatus);
        self::assertSame(ValidationStatus::Approved, $listing->validationStatus);
        self::assertNull($listing->lastError);
        self::assertSame('abc123', $listing->lastSentPayloadHash);
        self::assertNotNull($listing->lastSyncedAt);
    }

    public function test_from_row_tolerates_missing_and_blank_columns(): void
    {
        $listing = Listing::fromRow([
            'account_id' => 1,
            'wc_product_id' => 5,
        ]);

        self::assertNull($listing->id);
        self::assertSame(1, $listing->accountId);
        self::assertSame(5, $listing->wcProductId);
        self::assertNull($listing->wcVariationId);
        self::assertNull($listing->emagProductId);
        self::assertNull($listing->validationStatus);
        self::assertSame(SyncStatus::Pending, $listing->syncStatus);
    }

    public function test_with_sync_status_returns_copy(): void
    {
        $listing = Listing::fromRow([
            'id' => 1,
            'account_id' => 1,
            'wc_product_id' => 1,
            'sync_status' => 'pending',
        ]);

        $updated = $listing->withSyncStatus(SyncStatus::Synced);

        self::assertNotSame($listing, $updated);
        self::assertSame(SyncStatus::Pending, $listing->syncStatus);
        self::assertSame(SyncStatus::Synced, $updated->syncStatus);
    }
}
