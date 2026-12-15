<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Catalog;

/**
 * Tiny wpdb double that records inserts/updates/deletes and returns
 * canned rows.
 *
 * @internal
 */
final class RecordingWpdb extends \wpdb
{
    /** @var list<array{table:string, data:array<string,mixed>}> */
    public array $insertCalls = [];

    /** @var list<array{table:string, data:array<string,mixed>, where:array<string,mixed>}> */
    public array $updateCalls = [];

    /** @var list<array{table:string, where:array<string,mixed>}> */
    public array $deleteCalls = [];

    /** @var list<array{query:string, args:list<mixed>}> */
    public array $prepareCalls = [];

    /** @var array<string,mixed>|null */
    public ?array $nextRow = null;

    /** @var list<array<string,mixed>> */
    public array $nextResults = [];

    public string $prefix = 'wp_';

    public ?int $insert_id = 42;

    public function insert(string $table, array $data, array|string $format = []): int|false
    {
        $this->insertCalls[] = ['table' => $table, 'data' => $data];
        return 1;
    }

    public function update(string $table, array $data, array $where, array|string $format = [], array|string $where_format = []): int|false
    {
        $this->updateCalls[] = ['table' => $table, 'data' => $data, 'where' => $where];
        return 1;
    }

    public function delete(string $table, array $where, array|string $where_format = []): int|false
    {
        $this->deleteCalls[] = ['table' => $table, 'where' => $where];
        return 1;
    }

    public function prepare(string $query, ...$args): string
    {
        $this->prepareCalls[] = ['query' => $query, 'args' => $args];
        return $query;
    }

    public function get_row(string $query, string $output = 'OBJECT', int $y = 0): mixed
    {
        return $this->nextRow;
    }

    public function get_results(string $query, string $output = 'OBJECT'): array
    {
        return $this->nextResults;
    }
}
