<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SchemaCache
{
    /** @var array<string, array<string, bool>> table => [column => true] */
    private static array $columns = [];

    private static bool $loaded = false;

    public static function hasColumn(string $table, string $column): bool
    {
        self::load();

        if (isset(self::$columns[$table])) {
            return isset(self::$columns[$table][$column]);
        }

        // Table not in the preloaded map (e.g. created after the cache was warmed):
        // fall back to direct reflection and memoize per request.
        self::$columns[$table] = array_fill_keys(Schema::getColumnListing($table), true);

        return isset(self::$columns[$table][$column]);
    }

    /**
     * Load the whole schema column map once (1 information_schema query, cached).
     * Replaces the per-table `SHOW COLUMNS` reflection used by the global scopes.
     */
    private static function load(): void
    {
        if (self::$loaded) {
            return;
        }
        self::$loaded = true;

        try {
            $key = 'schema_column_map_'.config('database.connections.'.config('database.default').'.database');
            $map = Cache::remember($key, 600, function () {
                $rows = DB::select('SELECT TABLE_NAME as t, COLUMN_NAME as c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()');
                $map = [];
                foreach ($rows as $r) {
                    $map[$r->t][$r->c] = true;
                }

                return $map;
            });

            if (is_array($map) && $map !== []) {
                self::$columns = $map;
            }
        } catch (\Throwable $e) {
            // information_schema unavailable — fall back to per-table reflection.
        }
    }

    public static function flush(): void
    {
        self::$columns = [];
        self::$loaded = false;

        try {
            Cache::forget('schema_column_map_'.config('database.connections.'.config('database.default').'.database'));
        } catch (\Throwable $e) {
            // ignore
        }
    }
}