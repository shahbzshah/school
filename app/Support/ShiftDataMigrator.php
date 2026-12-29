<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Normalises legacy shift data.
 *
 * Before the shift feature is enabled, academic records are stored with a
 * null (or zero) `shift_id`. Once shifts are enabled every class, section,
 * subject assignment and student lookup is filtered by `shift_id`, so those
 * legacy rows disappear from every dropdown and datatable.
 *
 * This migrator assigns legacy rows to the school's first active shift so the
 * existing data keeps working immediately after the feature is enabled. New
 * rows created with shifts enabled are unaffected.
 */
class ShiftDataMigrator
{
    public static function backfillForEnabledSchools(): int
    {
        if (! Schema::hasTable('shifts') || ! Schema::hasTable('sm_general_settings')) {
            return 0;
        }

        $updated = 0;

        $schoolIds = DB::table('sm_general_settings')
            ->where('shift_enable', 1)
            ->pluck('school_id')
            ->unique();

        foreach ($schoolIds as $schoolId) {
            $updated += self::backfillSchool((int) $schoolId);
        }

        return $updated;
    }

    public static function backfillSchool(int $schoolId): int
    {
        if (! Schema::hasTable('shifts')) {
            return 0;
        }

        $shiftId = DB::table('shifts')
            ->where('school_id', $schoolId)
            ->where('active_status', 1)
            ->orderBy('academic_id')
            ->orderBy('id')
            ->value('id');

        if (! $shiftId) {
            return 0;
        }

        $updated = 0;

        foreach (self::tablesWithShiftColumn() as $table) {
            if (! Schema::hasColumn($table, 'shift_id') || ! Schema::hasColumn($table, 'school_id')) {
                continue;
            }

            $updated += self::backfillColumn($table, 'shift_id', $schoolId, (int) $shiftId);
        }

        if (Schema::hasTable('sm_student_promotions')) {
            foreach (['previous_shift_id', 'current_shift_id'] as $column) {
                if (Schema::hasColumn('sm_student_promotions', $column)) {
                    $updated += self::backfillColumn('sm_student_promotions', $column, $schoolId, (int) $shiftId);
                }
            }
        }

        return $updated;
    }

    private static function backfillColumn(string $table, string $column, int $schoolId, int $shiftId): int
    {
        return DB::table($table)
            ->where('school_id', $schoolId)
            ->where(function ($query) use ($column): void {
                $query->whereNull($column)
                    ->orWhere($column, 0)
                    ->orWhere($column, '');
            })
            ->update([$column => $shiftId]);
    }

    /**
     * @return string[]
     */
    private static function tablesWithShiftColumn(): array
    {
        $rows = DB::select(
            "select table_name as tbl
             from information_schema.columns
             where table_schema = database()
               and column_name = 'shift_id'"
        );

        return array_map(static fn ($row): string => $row->tbl, $rows);
    }
}
