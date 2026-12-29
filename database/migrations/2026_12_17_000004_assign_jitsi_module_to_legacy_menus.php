<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['sm_menus', 'default_menus'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $columns = Schema::getColumnListing($table);
            if (! in_array('route', $columns, true) || ! in_array('module', $columns, true)) {
                continue;
            }

            $updates = ['module' => 'Jitsi'];
            if (in_array('updated_at', $columns, true)) {
                $updates['updated_at'] = now();
            }

            DB::table($table)
                ->where(function ($query): void {
                    $query->where('route', 'jitsi')->orWhere('route', 'like', 'jitsi.%');
                })
                ->where(function ($query): void {
                    $query->whereNull('module')->orWhere('module', '');
                })
                ->update($updates);
        }

        if (Schema::hasTable('sm_menus')) {
            foreach (DB::table('sm_menus')->whereNotNull('school_id')->distinct()->pluck('school_id') as $schoolId) {
                if (function_exists('clearPermissionMenuCache')) {
                    clearPermissionMenuCache((int) $schoolId);
                }
            }
        }
    }

    public function down(): void
    {
        // Menu module ownership repair is intentionally not reversible.
    }
};
