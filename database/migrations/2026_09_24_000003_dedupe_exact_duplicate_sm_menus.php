<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Remove EXACT duplicate rows from `sm_menus` (same school_id, role_id,
     * route, parent_id, name) keeping the lowest id. Only exact duplicates are
     * removed — rows that differ by parent/name/position are left untouched.
     */
    public function up(): void
    {
        if (! Schema::hasTable('sm_menus')) {
            return;
        }

        $keyColumns = ['school_id', 'role_id', 'route', 'parent_id', 'name'];
        $seen = [];
        $deleteIds = [];

        DB::table('sm_menus')
            ->select(array_merge(['id'], $keyColumns))
            ->chunkById(1000, function ($rows) use ($keyColumns, &$seen, &$deleteIds): void {
                foreach ($rows as $row) {
                    $values = [];
                    foreach ($keyColumns as $column) {
                        $values[] = $row->{$column};
                    }

                    $key = json_encode($values);

                    if (isset($seen[$key])) {
                        $deleteIds[] = $row->id;
                    } else {
                        $seen[$key] = true;
                    }
                }
            });

        foreach (array_chunk($deleteIds, 500) as $ids) {
            DB::table('sm_menus')->whereIn('id', $ids)->delete();
        }
    }

    public function down(): void
    {
        // Data cleanup — not reversible (deleted rows cannot be reconstructed).
    }
};