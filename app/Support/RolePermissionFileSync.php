<?php

namespace App\Support;

use Illuminate\Support\Str;
use Modules\RolePermission\Entities\AssignPermission;
use Modules\RolePermission\Entities\InfixRole;
use Modules\RolePermission\Entities\Permission;

/**
 * RolePermissionFileSync
 *
 * Round-trips role → permission data between the DB and route-keyed JSON files
 * under files/role_permission/.
 *
 *   generate()  DB (assign_permissions + permissions)  →  files
 *   assign()    files                                   →  assign_permissions
 *
 * File shape matches files/permission/*.json: an object keyed by route with
 * nested "child" entries. The role id is the numeric prefix of the filename
 * (e.g. 04-teacher.json).
 */
class RolePermissionFileSync
{
    public static function defaultDir(): string
    {
        return base_path('files/role_permission');
    }

    /**
     * Write one route-keyed file per role that has resolvable assignments.
     *
     * @return array<int, array{file:string, route_count:int, bytes:int}>
     */
    public static function generate(?int $roleId = null, int $schoolId = 1, ?string $dir = null): array
    {
        $dir ??= self::defaultDir();

        if (! is_dir($dir) && ! mkdir($dir, 0755, true) && ! is_dir($dir)) {
            return [];
        }

        $roles = InfixRole::query()
            ->when($roleId !== null, fn ($q) => $q->where('id', $roleId))
            ->orderBy('id')
            ->get();

        $result = [];

        foreach ($roles as $role) {
            $permissionIds = AssignPermission::query()
                ->where('role_id', $role->id)
                ->where('school_id', $schoolId)
                ->pluck('permission_id')
                ->all();

            // Only role-wise defaults that are actually assigned. Roles with no
            // grants (e.g. Super admin) produce no file.
            if ($permissionIds === []) {
                continue;
            }

            $permissions = Permission::query()
                ->whereIn('id', $permissionIds)
                ->orderBy('position')
                ->orderBy('id')
                ->get();

            if ($permissions->isEmpty()) {
                continue;
            }

            $tree = self::buildTreeByRoute($permissions);

            $slug = Str::slug($role->name ?: 'role-'.$role->id) ?: 'role-'.$role->id;
            $file = rtrim($dir, '/\\').DIRECTORY_SEPARATOR.sprintf('%02d', $role->id).'-'.$slug.'.json';

            $json = json_encode($tree, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            file_put_contents($file, $json);

            $result[$role->id] = [
                'file' => $file,
                'route_count' => count($permissions),
                'bytes' => strlen($json),
            ];
        }

        return $result;
    }

    /**
     * Assign default permissions to roles from the route-keyed files.
     * Replaces each role's existing rows for the school (idempotent).
     *
     * @return array<int, array{routes:int, assigned:int}>
     */
    public static function assign(int $schoolId = 1, ?string $dir = null, bool $replace = true): array
    {
        $dir ??= self::defaultDir();

        $files = glob(rtrim($dir, '/\\').DIRECTORY_SEPARATOR.'*.json') ?: [];
        sort($files);

        $result = [];

        foreach ($files as $file) {
            if (! preg_match('/^(\d+)-/', basename($file), $m)) {
                continue;
            }
            $roleId = (int) $m[1];

            $data = json_decode((string) file_get_contents($file), true);

            if (! is_array($data)) {
                $result[$roleId] = ['routes' => 0, 'assigned' => 0, 'error' => 'invalid json'];

                continue;
            }

            $routes = [];
            self::collectRoutes($data, $routes);
            $routes = array_values(array_unique(array_filter($routes)));

            $permissionIds = Permission::query()
                ->where('school_id', $schoolId)
                ->whereIn('route', $routes)
                ->pluck('id')
                ->all();

            $flagColumn = match ($roleId) {
                2 => 'is_student',
                3 => 'is_parent',
                4 => 'is_teacher',
                default => null,
            };

            if ($flagColumn !== null) {
                $permissionIds = array_merge(
                    $permissionIds,
                    Permission::query()
                        ->where('school_id', $schoolId)
                        ->where($flagColumn, 1)
                        ->pluck('id')
                        ->all()
                );
            }

            $permissionIds = array_values(array_unique($permissionIds));

            if ($replace) {
                AssignPermission::query()
                    ->where('role_id', $roleId)
                    ->where('school_id', $schoolId)
                    ->delete();
            }

            $now = now();
            $rows = [];
            foreach ($permissionIds as $permissionId) {
                $rows[] = [
                    'permission_id' => $permissionId,
                    'role_id' => $roleId,
                    'school_id' => $schoolId,
                    'status' => 1,
                    'menu_status' => 1,
                    'created_by' => 1,
                    'updated_by' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if ($rows !== []) {
                AssignPermission::insert($rows);
            }

            if (function_exists('clearPermissionMenuCache')) {
                clearPermissionMenuCache($schoolId);
            }

            $result[$roleId] = ['routes' => count($routes), 'assigned' => count($permissionIds)];
        }

        return $result;
    }

    /**
     * Build the nested route-keyed tree used by files/permission/*.json.
     */
    private static function buildTreeByRoute($permissions): array
    {
        $all = collect($permissions)
            ->map(fn ($p): array => self::permissionToArray($p))
            ->values()
            ->all();

        $childrenByParent = [];
        $routes = [];

        foreach ($all as $node) {
            $parent = $node['parent_route'] ?? '';
            $childrenByParent[$parent][] = $node;

            if (! empty($node['route'])) {
                $routes[$node['route']] = true;
            }
        }

        $build = function (array $node) use (&$build, $childrenByParent): array {
            $children = $childrenByParent[$node['route'] ?? ''] ?? [];

            if ($children !== []) {
                $node['child'] = [];
                foreach ($children as $child) {
                    $node['child'][$child['route'] ?? ''] = $build($child);
                }
            }

            return $node;
        };

        $tree = [];
        foreach ($all as $node) {
            $parent = $node['parent_route'] ?? '';

            // Root = no parent, or parent not part of this role's set.
            if ($parent === '' || $parent === null || ! isset($routes[$parent])) {
                $tree[$node['route'] ?? ''] = $build($node);
            }
        }

        return $tree;
    }

    private static function permissionToArray($p): array
    {
        return [
            'module' => $p->module,
            'sidebar_menu' => $p->sidebar_menu,
            'name' => $p->name,
            'lang_name' => $p->lang_name,
            'icon' => $p->icon,
            'svg' => $p->svg,
            'route' => $p->route,
            'parent_route' => $p->parent_route,
            'is_admin' => (int) $p->is_admin,
            'is_teacher' => (int) $p->is_teacher,
            'is_student' => (int) $p->is_student,
            'is_parent' => (int) $p->is_parent,
            'position' => (int) $p->position,
            'is_saas' => (int) $p->is_saas,
            'is_menu' => (int) $p->is_menu,
            'status' => (int) $p->status,
            'menu_status' => (int) $p->menu_status,
            'relate_to_child' => (int) $p->relate_to_child,
            'alternate_module' => $p->alternate_module,
            'permission_section' => (int) $p->permission_section,
            'user_id' => $p->user_id,
            'type' => $p->type,
            'old_id' => $p->old_id,
        ];
    }

    /**
     * Recursively collect every "route" value from a permission file tree.
     */
    private static function collectRoutes(array $nodes, array &$out): void
    {
        foreach ($nodes as $node) {
            if (! is_array($node)) {
                continue;
            }

            if (! empty($node['route'])) {
                $out[] = $node['route'];
            }

            if (! empty($node['child']) && is_array($node['child'])) {
                self::collectRoutes($node['child'], $out);
            }
        }
    }
}
