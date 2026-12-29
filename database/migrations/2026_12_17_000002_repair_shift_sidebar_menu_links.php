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
        foreach (['sm_menus', 'default_menus'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $columns = Schema::getColumnListing($table);
            if (! in_array('route', $columns, true) || ! in_array('parent_id', $columns, true)) {
                continue;
            }

            $schoolIds = in_array('school_id', $columns, true)
                ? DB::table($table)->whereNotNull('school_id')->distinct()->pluck('school_id')
                : collect([1]);

            if ($schoolIds->isEmpty()) {
                $schoolIds = collect([1]);
            }

            foreach ($schoolIds as $schoolId) {
                $this->repairTable($table, (int) $schoolId);
            }
        }

        foreach (DB::table('sm_menus')->whereNotNull('school_id')->distinct()->pluck('school_id') as $schoolId) {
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
        $columns = Schema::getColumnListing($table);

        foreach ($this->menus as $route => $config) {
            $parent = $this->resolveReachableParent($table, $schoolId, $config['parent_route']);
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
                ->where('route', $route)
                ->update($updates);
        }
    }

    private function resolveReachableParent(string $table, int $schoolId, string $route): ?object
    {
        $menus = DB::table($table)
            ->where('school_id', $schoolId)
            ->where('route', $route)
            ->where('role_id', 1)
            ->where('menu_status', 1)
            ->orderBy('id')
            ->get();

        foreach ($menus as $menu) {
            if ($this->isReachable($table, $schoolId, $menu)) {
                return $menu;
            }
        }

        return null;
    }

    private function isReachable(string $table, int $schoolId, object $menu, array $visited = []): bool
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
            ->where('menu_status', 1)
            ->first();

        return $parent ? $this->isReachable($table, $schoolId, $parent, $visited) : false;
    }
};
