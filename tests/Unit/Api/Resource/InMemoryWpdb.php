<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Api\Resource;

/**
 * Tiny in-memory wpdb double used by ReferenceCache tests.
 *
 * Implements the narrow slice of wpdb that ReferenceCache calls:
 * prepare/get_row/replace/delete/query with a single-table array store
 * keyed by (account_id, type, cache_key).
 */
final class InMemoryWpdb extends \wpdb
{
    /** @var array<int, array<string, mixed>> */
    public array $rows = [];

    private int $autoIncrement = 1;

    /** @var list<array<string, mixed>> */
    public array $operations = [];

    public string $prefix = 'wp_';

    public function prepare(string $query, ...$args): string
    {
        // The real wpdb escapes and interpolates; for the purposes of the
        // ReferenceCache call pattern we can safely substitute in order.
        $flat = [];
        foreach ($args as $arg) {
            if (is_array($arg)) {
                foreach ($arg as $sub) {
                    $flat[] = $sub;
                }
                continue;
            }
            $flat[] = $arg;
        }
        $out = '';
        $i = 0;
        $len = strlen($query);
        $argIndex = 0;
        while ($i < $len) {
            $ch = $query[$i];
            if ($ch === '%' && $i + 1 < $len) {
                $next = $query[$i + 1];
                if ($next === 'i' || $next === 'd' || $next === 's' || $next === 'f') {
                    $value = $flat[$argIndex] ?? '';
                    $argIndex++;
                    if ($next === 'i') {
                        $out .= $value;
                    } elseif ($next === 'd') {
                        $out .= (string) (int) $value;
                    } elseif ($next === 'f') {
                        $out .= (string) (float) $value;
                    } else {
                        $out .= "'" . str_replace("'", "\\'", (string) $value) . "'";
                    }
                    $i += 2;
                    continue;
                }
            }
            $out .= $ch;
            $i++;
        }
        return $out;
    }

    public function replace(string $table, array $data, array|string $format = []): int|false
    {
        $this->operations[] = ['op' => 'replace', 'table' => $table, 'data' => $data];
        $key = $this->uniqueKey($data);
        foreach ($this->rows as $id => $row) {
            if ($this->uniqueKey($row) === $key) {
                $this->rows[$id] = $data + ['id' => $id];
                return 1;
            }
        }
        $id = $this->autoIncrement++;
        $this->rows[$id] = $data + ['id' => $id];
        return 1;
    }

    public function delete(string $table, array $where, array|string $where_format = []): int|false
    {
        $this->operations[] = ['op' => 'delete', 'table' => $table, 'where' => $where];
        foreach ($this->rows as $id => $row) {
            $matches = true;
            foreach ($where as $col => $val) {
                if (($row[$col] ?? null) !== $val) {
                    $matches = false;
                    break;
                }
            }
            if ($matches) {
                unset($this->rows[$id]);
                return 1;
            }
        }
        return 0;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function get_row(string $query, string $output = 'OBJECT', int $y = 0): mixed
    {
        // Parse the literal WHERE clause produced by prepare() above.
        $accountId = null;
        $accountIsNull = str_contains($query, 'account_id IS NULL');
        if (preg_match('/account_id = (\d+)/', $query, $m)) {
            $accountId = (int) $m[1];
        }

        $type = null;
        $cacheKey = null;
        if (preg_match("/type = '([^']+)'/", $query, $m)) {
            $type = $m[1];
        }
        if (preg_match("/cache_key = '([^']+)'/", $query, $m)) {
            $cacheKey = $m[1];
        }

        foreach ($this->rows as $row) {
            $rowAccount = $row['account_id'] ?? null;
            if ($accountIsNull) {
                if ($rowAccount !== null) {
                    continue;
                }
            } elseif ($rowAccount !== $accountId) {
                continue;
            }
            if (($row['type'] ?? null) !== $type) {
                continue;
            }
            if (($row['cache_key'] ?? null) !== $cacheKey) {
                continue;
            }
            return $row;
        }
        return null;
    }

    public function query(string $query, array $args = []): int|bool
    {
        $this->operations[] = ['op' => 'query', 'query' => $query];
        // Support ReferenceCache::invalidateAll which issues
        // DELETE FROM wp_emag_reference_cache WHERE account_id = N AND type = 'x'.
        if (stripos($query, 'DELETE FROM') === 0) {
            $accountIsNull = str_contains($query, 'account_id IS NULL');
            $accountId = null;
            if (preg_match('/account_id = (\d+)/', $query, $m)) {
                $accountId = (int) $m[1];
            }
            $type = null;
            if (preg_match("/type = '([^']+)'/", $query, $m)) {
                $type = $m[1];
            }
            foreach ($this->rows as $id => $row) {
                $rowAccount = $row['account_id'] ?? null;
                if ($accountIsNull) {
                    if ($rowAccount !== null) {
                        continue;
                    }
                } elseif ($rowAccount !== $accountId) {
                    continue;
                }
                if (($row['type'] ?? null) !== $type) {
                    continue;
                }
                unset($this->rows[$id]);
            }
        }
        return true;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function uniqueKey(array $row): string
    {
        return var_export($row['account_id'] ?? null, true)
            . '|' . (string) ($row['type'] ?? '')
            . '|' . (string) ($row['cache_key'] ?? '');
    }
}
