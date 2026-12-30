<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $menus = [
        'mpesa.settings' => ['name' => 'M-Pesa Settings', 'position' => 17, 'icon' => 'fas fa-mobile-alt'],
        'messaging.settings' => ['name' => 'Messaging Settings', 'position' => 18, 'icon' => 'fas fa-comments'],
        'cbc.settings' => ['name' => 'CBC Settings', 'position' => 19, 'icon' => 'fas fa-graduation-cap'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('sm_menus')) {
            return;
        }

        $schoolIds = Schema::hasTable('sm_schools')
            ? DB::table('sm_schools')->orderBy('id')->pluck('id')->all()
            : DB::table('sm_menus')->distinct()->pluck('school_id')->all();

        if (empty($schoolIds)) {
            $schoolIds = [1];
        }

        // Permission rows + role assignments so the new menus show for admins.
        $permissionIds = [];
        foreach ($schoolIds as $schoolId) {
            foreach ($this->menus as $route => $menu) {
                $permissionIds[$schoolId][$route] = $this->ensurePermission((int) $schoolId, $route, $menu['name'], $menu['position']);
                $this->assignPermission((int) $schoolId, $permissionIds[$schoolId][$route], [1, 5]);
            }
        }

        // Menu rows for every existing school.
        foreach ($schoolIds as $schoolId) {
            $this->ensureMenusForSchool('sm_menus', (int) $schoolId, $permissionIds[(int) $schoolId] ?? []);
        }

        // Default menus used when a new school is provisioned.
        if (Schema::hasTable('default_menus')) {
            $defaultPermissionIds = $permissionIds[1] ?? [];
            if (empty($defaultPermissionIds)) {
                foreach ($this->menus as $route => $menu) {
                    $row = DB::table('permissions')->where('route', $route)->whereNull('school_id')->first();
                    $defaultPermissionIds[$route] = $row->id ?? null;
                }
            }
            $this->ensureMenusForSchool('default_menus', 1, $defaultPermissionIds);
        }

        foreach ($schoolIds as $schoolId) {
            if (function_exists('clearPermissionMenuCache')) {
                clearPermissionMenuCache((int) $schoolId);
            }
        }
    }

    public function down(): void
    {
        foreach (['sm_menus', 'default_menus'] as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->whereIn('route', array_keys($this->menus))->delete();
            }
        }
    }

    private function ensureMenusForSchool(string $table, int $schoolId, array $permissionIds): void
    {
        $columns = Schema::getColumnListing($table);
        foreach (['id', 'route', 'parent_id', 'school_id', 'role_id'] as $required) {
            if (! in_array($required, $columns, true)) {
                return;
            }
        }

        $parents = $this->reachableParents($table, $schoolId);

        foreach ($parents as $parent) {
            foreach ($this->menus as $route => $menu) {
                $exists = DB::table($table)
                    ->where('school_id', $schoolId)
                    ->where('role_id', 1)
                    ->where('route', $route)
                    ->where('parent_id', $parent->id)
                    ->exists();

                if ($exists) {
                    continue;
                }

                $row = [
                    'name' => $menu['name'],
                    'module' => null,
                    'route' => $route,
                    'lang_name' => null,
                    'section_id' => null,
                    'icon' => $menu['icon'],
                    'status' => 1,
                    'is_saas' => 0,
                    'role_id' => 1,
                    'is_alumni' => null,
                    'menu_status' => 1,
                    'permission_section' => 0,
                    'position' => $menu['position'],
                    'default_position' => $menu['position'],
                    'parent' => $parent->id,
                    'parent_id' => $parent->id,
                    'school_id' => $schoolId,
                    'alternate_module' => null,
                    'permission_id' => $permissionIds[$route] ?? null,
                    'ignore' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                $row = array_intersect_key($row, array_flip($columns));
                DB::table($table)->insert($row);
            }
        }
    }

    /**
     * Reachable "General Settings" menu rows under the Settings section.
     */
    private function reachableParents(string $table, int $schoolId): array
    {
        $rows = DB::table($table)
            ->where('school_id', $schoolId)
            ->where('role_id', 1)
            ->where('route', 'general_settings')
            ->orderBy('id')
            ->get();

        $parents = [];
        foreach ($rows as $row) {
            if ($this->isReachable($table, $schoolId, $row)) {
                $parents[] = $row;
            }
        }

        return $parents;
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

    private function ensurePermission(int $schoolId, string $route, string $name, int $position): ?int
    {
        if (! Schema::hasTable('permissions')) {
            return null;
        }

        $existing = DB::table('permissions')
            ->where('route', $route)
            ->where('school_id', $schoolId)
            ->first();

        if ($existing) {
            return (int) $existing->id;
        }

        $row = [
            'module' => null,
            'sidebar_menu' => null,
            'old_id' => null,
            'section_id' => 1,
            'parent_id' => 0,
            'name' => $name,
            'route' => $route,
            'parent_route' => 'general_settings',
            'type' => 1,
            'lang_name' => null,
            'icon' => null,
            'svg' => null,
            'status' => 1,
            'menu_status' => 1,
            'position' => $position,
            'is_saas' => 0,
            'relate_to_child' => 0,
            'is_menu' => 1,
            'is_admin' => 1,
            'is_teacher' => 0,
            'is_student' => 0,
            'is_parent' => 0,
            'is_alumni' => 0,
            'created_by' => 1,
            'updated_by' => 1,
            'permission_section' => 0,
            'alternate_module' => null,
            'user_id' => null,
            'role_id' => null,
            'school_id' => $schoolId,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        $columns = Schema::getColumnListing('permissions');
        $row = array_intersect_key($row, array_flip($columns));

        return (int) DB::table('permissions')->insertGetId($row);
    }

    private function assignPermission(int $schoolId, ?int $permissionId, array $roleIds): void
    {
        if (! $permissionId || ! Schema::hasTable('assign_permissions')) {
            return;
        }

        $columns = Schema::getColumnListing('assign_permissions');

        foreach ($roleIds as $roleId) {
            $exists = DB::table('assign_permissions')
                ->where('permission_id', $permissionId)
                ->where('role_id', $roleId)
                ->where('school_id', $schoolId)
                ->exists();

            if ($exists) {
                continue;
            }

            $row = [
                'permission_id' => $permissionId,
                'role_id' => $roleId,
                'status' => 1,
                'menu_status' => 1,
                'saas_schools' => null,
                'created_by' => 1,
                'updated_by' => 1,
                'school_id' => $schoolId,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            DB::table('assign_permissions')->insert(array_intersect_key($row, array_flip($columns)));
        }
    }
};
