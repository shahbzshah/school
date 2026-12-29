<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $menus = [
        'shift.index' => ['parent_route' => 'academics', 'position' => 10],
        'shift.setting' => ['parent_route' => 'general_settings', 'position' => 25],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('sm_menus')) {
            return;
        }

        $schoolIds = Schema::hasTable('sm_schools')
            ? DB::table('sm_schools')->pluck('id')
            : DB::table('sm_menus')->distinct()->pluck('school_id');

        foreach ($schoolIds as $schoolId) {
            $this->repairTable('sm_menus', (int) $schoolId);
        }

        if (Schema::hasTable('default_menus') && Schema::hasColumn('default_menus', 'school_id')) {
            $defaultSchoolIds = DB::table('default_menus')->distinct()->pluck('school_id');
            foreach ($defaultSchoolIds as $schoolId) {
                $this->repairTable('default_menus', (int) $schoolId);
            }
        }

        foreach ($schoolIds as $schoolId) {
            if (function_exists('clearPermissionMenuCache')) {
                clearPermissionMenuCache((int) $schoolId);
            }
        }
    }

    public function down(): void
    {
        // Menu parent repair is intentionally not reversible.
    }

    private function repairTable(string $table, int $schoolId): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $columns = Schema::getColumnListing($table);
        if (! in_array('parent_id', $columns, true) || ! in_array('role_id', $columns, true)) {
            return;
        }

        foreach ($this->menus as $route => $config) {
            $parent = $this->resolveVisibleParent($table, $schoolId, $config['parent_route']);
            if (! $parent) {
                continue;
            }

            $updates = [];
            foreach (['parent', 'parent_id'] as $column) {
                if (in_array($column, $columns, true)) {
                    $updates[$column] = $parent->id;
                }
            }
            foreach (['position', 'default_position'] as $column) {
                if (in_array($column, $columns, true)) {
                    $updates[$column] = $config['position'];
                }
            }
            foreach (['status', 'menu_status'] as $column) {
                if (in_array($column, $columns, true)) {
                    $updates[$column] = 1;
                }
            }
            if (in_array('updated_at', $columns, true)) {
                $updates['updated_at'] = now();
            }

            DB::table($table)
                ->where('school_id', $schoolId)
                ->where('role_id', 1)
                ->where('route', $route)
                ->update($updates);
        }
    }

    private function resolveVisibleParent(string $table, int $schoolId, string $route): ?object
    {
        $parents = DB::table($table)
            ->where('school_id', $schoolId)
            ->where('role_id', 1)
            ->where('route', $route)
            ->where('menu_status', 1)
            ->orderBy('id')
            ->get();

        foreach ($parents as $parent) {
            if ($this->hasVisibleRoot($table, $schoolId, $parent)) {
                return $parent;
            }
        }

        return null;
    }

    private function hasVisibleRoot(string $table, int $schoolId, object $menu, array $visited = []): bool
    {
        if (in_array($menu->id, $visited, true)) {
            return false;
        }

        $visited[] = $menu->id;

        if (empty($menu->parent_id)) {
            return (int) ($menu->permission_section ?? 0) === 1
                && (int) ($menu->menu_status ?? 0) === 1;
        }

        $parent = DB::table($table)
            ->where('id', $menu->parent_id)
            ->where('school_id', $schoolId)
            ->where('role_id', 1)
            ->where('menu_status', 1)
            ->first();

        return $parent ? $this->hasVisibleRoot($table, $schoolId, $parent, $visited) : false;
    }
};
