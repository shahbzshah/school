<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $shiftMenus = [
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

        if ($schoolIds->isEmpty()) {
            $schoolIds = collect([1]);
        }

        foreach ($schoolIds as $schoolId) {
            $this->fixMenusForSchool('sm_menus', (int) $schoolId);
        }

        if (Schema::hasTable('default_menus')) {
            $this->fixMenusForSchool('default_menus', 1);
        }

        foreach ($schoolIds as $schoolId) {
            if (function_exists('clearPermissionMenuCache')) {
                clearPermissionMenuCache((int) $schoolId);
            }
        }
    }

    public function down(): void
    {
        // Data repair only — reverting would restore broken menu links.
    }

    private function fixMenusForSchool(string $table, int $schoolId): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $columns = Schema::getColumnListing($table);
        foreach (['id', 'route', 'role_id', 'school_id'] as $requiredColumn) {
            if (! in_array($requiredColumn, $columns, true)) {
                return;
            }
        }

        foreach ($this->shiftMenus as $route => $config) {
            $parent = $this->resolveParentMenu($table, $schoolId, $config['parent_route']);

            if (! $parent) {
                continue;
            }

            $menus = DB::table($table)
                ->where('school_id', $schoolId)
                ->where('role_id', 1)
                ->where('route', $route)
                ->orderBy('id')
                ->get();

            if ($menus->isEmpty()) {
                $this->insertMenu($table, $schoolId, $route, $config['position'], $parent->id);

                continue;
            }

            $keep = $menus->first();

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

            DB::table($table)->where('id', $keep->id)->update($updates);

            foreach ($menus->skip(1) as $duplicate) {
                DB::table($table)->where('id', $duplicate->id)->delete();
            }
        }
    }

    private function insertMenu(string $table, int $schoolId, string $route, int $position, int $parentId): void
    {
        $template = DB::table($table)
            ->where('route', $route)
            ->where('role_id', 1)
            ->orderBy('id')
            ->first();

        $row = $template ? (array) $template : $this->fallbackMenu($route, $position);

        unset($row['id']);

        $row['parent'] = $parentId;
        $row['parent_id'] = $parentId;
        $row['school_id'] = $schoolId;
        $row['role_id'] = 1;
        $row['position'] = $position;
        $row['default_position'] = $position;
        $row['status'] = 1;
        $row['menu_status'] = 1;
        $row['created_at'] = now();
        $row['updated_at'] = now();

        if (array_key_exists('branch_id', $row)) {
            $row['branch_id'] = null;
        }

        $row = array_intersect_key($row, array_flip(Schema::getColumnListing($table)));

        DB::table($table)->insert($row);
    }

    private function fallbackMenu(string $route, int $position): array
    {
        $isShiftSetting = $route === 'shift.setting';

        return [
            'name' => $isShiftSetting ? 'Shift Setting' : 'Shifts',
            'module' => '',
            'route' => $route,
            'lang_name' => $isShiftSetting ? 'common.shift_setting' : 'common.shifts',
            'icon' => '',
            'is_alumni' => 1,
            'is_saas' => 1,
            'status' => 1,
            'menu_status' => 1,
            'permission_section' => 0,
            'position' => $position,
            'default_position' => $position,
            'permission_id' => null,
            'role_id' => 1,
            'alternate_module' => '',
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    private function resolveParentMenu(string $table, int $schoolId, string $route): ?object
    {
        $menus = DB::table($table)
            ->where('school_id', $schoolId)
            ->where('role_id', 1)
            ->where('route', $route)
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
        if (empty($menu->parent_id)) {
            return (int) ($menu->permission_section ?? 0) === 1
                && (int) ($menu->menu_status ?? 0) === 1;
        }

        if (in_array($menu->id, $visited, true)) {
            return false;
        }

        $visited[] = $menu->id;

        $parent = DB::table($table)
            ->where('id', $menu->parent_id)
            ->where('school_id', $schoolId)
            ->where('role_id', 1)
            ->where('menu_status', 1)
            ->first();

        return $parent ? $this->isReachable($table, $schoolId, $parent, $visited) : false;
    }
};
