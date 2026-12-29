<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Backfill legacy rows (branch_id = NULL or 0) with the school's default
 * branch id (its oldest branch).
 *
 * NULL/0 means "default branch" everywhere; making it explicit once means every
 * existing query/filter in the app (including strict `where('branch_id', x)`
 * calls) treats those rows as default-branch data — no per-query OR clauses.
 */
class BranchBackfill
{
    /**
     * @return array{tables:int,updated:int}
     */
    public static function run(?callable $onTable = null): array
    {
        $stats = ['tables' => 0, 'updated' => 0];

        if (! Schema::hasTable('branches')) {
            return $stats;
        }

        $defaults = DB::table('branches')
            ->whereNotNull('school_id')
            ->select('school_id', DB::raw('MIN(id) as branch_id'))
            ->groupBy('school_id')
            ->pluck('branch_id', 'school_id');

        if ($defaults->isEmpty()) {
            return $stats;
        }

        $except = array_flip((array) config('branch.except_tables', []));
        $singleDefault = $defaults->count() === 1 ? (int) $defaults->first() : null;

        BranchSchema::flush();

        foreach (BranchSchema::tablesWithBranchId() as $table => $unused) {
            if (isset($except[$table]) || $table === 'branches') {
                continue;
            }

            $hasSchool = Schema::hasColumn($table, 'school_id');
            $hasBranch = Schema::hasColumn($table, 'branch_id');

            if (! $hasBranch || (! $hasSchool && ! $singleDefault)) {
                continue;
            }

            $stats['tables']++;

            try {
                if ($hasSchool) {
                    foreach ($defaults as $schoolId => $branchId) {
                        $stats['updated'] += DB::table($table)
                            ->where('school_id', $schoolId)
                            ->where(function ($query): void {
                                $query->whereNull('branch_id')->orWhere('branch_id', 0);
                            })
                            ->update(['branch_id' => (int) $branchId]);
                    }
                } else {
                    $stats['updated'] += DB::table($table)
                        ->where(function ($query): void {
                            $query->whereNull('branch_id')->orWhere('branch_id', 0);
                        })
                        ->update(['branch_id' => $singleDefault]);
                }
            } catch (\Throwable $e) {
                // Table may be locked/missing columns mid-migration; skip it.
            }

            if ($onTable) {
                $onTable($table, $stats);
            }
        }

        BranchSchema::flush();

        return $stats;
    }
}
