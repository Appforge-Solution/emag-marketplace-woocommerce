<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Cache;

use AppForge\EmagWooCommerce\Cache\ReferenceCache;
use AppForge\EmagWooCommerce\Support\FrozenClock;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use wpdb;

final class ReferenceCacheTest extends TestCase
{
    private FrozenClock $clock;

    protected function setUp(): void
    {
        parent::setUp();
        $this->clock = new FrozenClock(new DateTimeImmutable('2026-04-23T12:00:00+00:00'));
    }

    public function test_put_calls_wpdb_replace_with_encoded_payload(): void
    {
        $captured_data = null;
        $captured_table = null;

        $wpdb = $this->createMock(wpdb::class);
        $wpdb->prefix = 'wp_';
        $wpdb->method('prepare')->willReturnCallback(
            static fn(string $query, mixed ...$args): string => vsprintf(
                str_replace(['%s', '%d'], ['%s', '%d'], $query),
                array_map(static fn($a): string => (string) $a, $args)
            )
        );
        $wpdb->expects(self::once())
            ->method('replace')
            ->willReturnCallback(function (string $table, array $data) use (&$captured_table, &$captured_data): int {
                $captured_table = $table;
                $captured_data = $data;
                return 1;
            });

        $cache = new ReferenceCache($wpdb, $this->clock);
        $cache->put(42, 'vat', 'all', ['results' => [['id' => 1]]], 3600);

        self::assertSame('wp_emag_reference_cache', $captured_table);
        self::assertSame(42, $captured_data['account_id']);
        self::assertSame('vat', $captured_data['type']);
        self::assertSame('all', $captured_data['cache_key']);
        self::assertSame('{"results":[{"id":1}]}', $captured_data['payload']);
        self::assertSame('2026-04-23 12:00:00', $captured_data['fetched_at']);
        self::assertSame('2026-04-23 13:00:00', $captured_data['expires_at']);
    }

    public function test_put_accepts_null_account_id(): void
    {
        $captured = null;

        $wpdb = $this->createMock(wpdb::class);
        $wpdb->prefix = 'wp_';
        $wpdb->method('replace')->willReturnCallback(function (string $table, array $data) use (&$captured): int {
            $captured = $data;
            return 1;
        });

        $cache = new ReferenceCache($wpdb, $this->clock);
        $cache->put(null, 'locality', 'page-1', [], 86400);

        self::assertNull($captured['account_id']);
    }

    public function test_get_returns_null_when_row_missing(): void
    {
        $wpdb = $this->createMock(wpdb::class);
        $wpdb->prefix = 'wp_';
        $wpdb->method('prepare')->willReturnArgument(0);
        $wpdb->method('get_row')->willReturn(null);

        $cache = new ReferenceCache($wpdb, $this->clock);
        self::assertNull($cache->get(1, 'vat', 'all'));
    }

    public function test_get_hydrates_cached_entry_from_row(): void
    {
        $wpdb = $this->createMock(wpdb::class);
        $wpdb->prefix = 'wp_';
        $wpdb->method('prepare')->willReturnArgument(0);
        $wpdb->method('get_row')->willReturn([
            'account_id' => 42,
            'type' => 'vat',
            'cache_key' => 'all',
            'payload' => '{"results":[{"id":1}]}',
            'fetched_at' => '2026-04-23 12:00:00',
            'expires_at' => '2026-04-24 12:00:00',
        ]);

        $cache = new ReferenceCache($wpdb, $this->clock);
        $entry = $cache->get(42, 'vat', 'all');

        self::assertNotNull($entry);
        self::assertSame(['results' => [['id' => 1]]], $entry->payload);
        self::assertTrue($entry->isFresh($this->clock->now()));
    }

    public function test_get_returns_null_when_payload_is_invalid_json(): void
    {
        $wpdb = $this->createMock(wpdb::class);
        $wpdb->prefix = 'wp_';
        $wpdb->method('prepare')->willReturnArgument(0);
        $wpdb->method('get_row')->willReturn([
            'account_id' => 1,
            'type' => 'vat',
            'cache_key' => 'all',
            'payload' => 'not-json',
            'fetched_at' => '2026-04-23 12:00:00',
            'expires_at' => '2026-04-24 12:00:00',
        ]);

        $cache = new ReferenceCache($wpdb, $this->clock);
        self::assertNull($cache->get(1, 'vat', 'all'));
    }

    public function test_invalidate_calls_wpdb_delete(): void
    {
        $captured_where = null;

        $wpdb = $this->createMock(wpdb::class);
        $wpdb->prefix = 'wp_';
        $wpdb->expects(self::once())
            ->method('delete')
            ->willReturnCallback(function (string $table, array $where) use (&$captured_where): int {
                $captured_where = $where;
                return 1;
            });

        $cache = new ReferenceCache($wpdb, $this->clock);
        $cache->invalidate(42, 'vat', 'all');

        self::assertSame(42, $captured_where['account_id']);
        self::assertSame('vat', $captured_where['type']);
        self::assertSame('all', $captured_where['cache_key']);
    }

    public function test_invalidate_all_runs_delete_scoped_to_type(): void
    {
        $wpdb = $this->createMock(wpdb::class);
        $wpdb->prefix = 'wp_';
        $wpdb->method('prepare')->willReturnCallback(
            static fn(string $q, mixed ...$args): string => $q . '|' . implode(',', array_map(static fn($a): string => (string) $a, $args))
        );
        $wpdb->expects(self::once())
            ->method('query')
            ->with(self::stringContains('DELETE FROM %i WHERE account_id = %d AND type = %s|wp_emag_reference_cache,42,vat'));

        $cache = new ReferenceCache($wpdb, $this->clock);
        $cache->invalidateAll(42, 'vat');
    }
}
