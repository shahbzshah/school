<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * BranchSchema — single source of truth for which tables carry branch_id.
 *
 * Cached (forever) as a map so the branch global scope is a pure array lookup
 * per query — no schema introspection on the hot path. Flush after branch:sync.
 */
class BranchSchema
{
    private const CACHE_KEY = 'branch_id_tables';

    /** @return array<string,bool> table => true */
    public static function tablesWithBranchId(): array
    {
        try {
            return Cache::rememberForever(self::CACHE_KEY, fn (): array => self::discover());
        } catch (Throwable $e) {
            return self::discover();
        }
    }

    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /** @return string[] */
    public static function allTables(): array
    {
        $tables = [];

        foreach (Schema::getTables() as $table) {
            $name = is_array($table) ? ($table['name'] ?? null) : (string) $table;
            if ($name) {
                $tables[] = $name;
            }
        }

        return $tables;
    }

    /** @return string[] tables missing branch_id (except list excluded) */
    public static function missingTables(): array
    {
        $except = array_flip((array) config('branch.except_tables', []));
        $have = self::discover();

        $missing = [];
        foreach (self::allTables() as $table) {
            if (isset($except[$table]) || isset($have[$table])) {
                continue;
            }
            $missing[] = $table;
        }

        return $missing;
    }

    /**
     * Add branch_id to every table that lacks it (except list excluded).
     * Idempotent and safe to re-run.
     *
     * @return array{added:string[],failed:string[]}
     */
    public static function sync(?callable $onTable = null): array
    {
        $added = [];
        $failed = [];

        foreach (self::missingTables() as $table) {
            try {
                Schema::table($table, function ($blueprint): void {
                    $blueprint->unsignedBigInteger('branch_id')->nullable()->index();
                });
                $added[] = $table;
            } catch (Throwable $e) {
                $failed[] = $table.': '.$e->getMessage();
            }

            if ($onTable) {
                $onTable($table);
            }
        }

        self::flush();

        return ['added' => $added, 'failed' => $failed];
    }

    /** @return array<string,bool> */
    private static function discover(): array
    {
        $driver = DB::connection()->getDriverName();
        $map = [];

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            foreach (DB::select(
                'select table_name as t from information_schema.columns where table_schema = database() and column_name = ?',
                ['branch_id']
            ) as $row) {
                $map[$row->t] = true;
            }

            return $map;
        }

        // Portable fallback (sqlite / pgsql / tests)
        foreach (self::allTables() as $table) {
            if (Schema::hasColumn($table, 'branch_id')) {
                $map[$table] = true;
            }
        }

        return $map;
    }
}
