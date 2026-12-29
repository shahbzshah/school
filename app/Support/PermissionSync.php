<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Modules\RolePermission\Entities\Permission;
use Throwable;

/**
 * PermissionSync — JSON-driven seeding of permissions + sidebar menu data.
 *
 * Replaces per-feature migrations that used to insert permission/menu rows.
 * Add or change permissions by editing JSON, then run `php artisan permission:sync`
 * (also triggered automatically when a module is enabled).
 *
 * File layout
 *   Core defaults : files/permission/*.json          (processed in filename order)
 *   Module data   : Modules/<Name>/files/permission*.json
 *   Core menus    : files/menu/*.json
 *   Module menus  : Modules/<Name>/files/menu*.json
 *
 * Everything upserts by natural keys, so it is safe to run repeatedly on any
 * existing installation without duplicating rows.
 */
class PermissionSync
{
    /**
     * Columns that form a permission's identity (mirrors storePermissionData()).
     * Changing any of these yields a new row, exactly like updateOrCreate() did.
     */
    private const KEY_COLUMNS = [
        'module', 'sidebar_menu', 'lang_name', 'icon', 'svg', 'route', 'parent_route',
        'is_admin', 'is_teacher', 'is_student', 'is_parent', 'is_saas', 'is_menu',
        'status', 'menu_status', 'relate_to_child', 'alternate_module',
        'permission_section', 'type', 'role_id', 'old_id', 'school_id',
    ];

    private const INSERT_COLUMNS = [
        'module', 'sidebar_menu', 'lang_name', 'icon', 'svg', 'route', 'parent_route',
        'is_admin', 'is_teacher', 'is_student', 'is_parent', 'is_saas', 'is_menu',
        'status', 'menu_status', 'relate_to_child', 'alternate_module',
        'permission_section', 'type', 'role_id', 'old_id', 'school_id',
        'name', 'position', 'created_at', 'updated_at',
    ];

    /** Columns allowed into a menu row (sm_menus / default_menus share schema). */
    private const MENU_COLUMNS = [
        'name', 'module', 'route', 'lang_name', 'section_id', 'icon', 'status', 'is_saas',
        'role_id', 'is_alumni', 'menu_status', 'permission_section', 'position',
        'default_position', 'parent', 'parent_id', 'school_id', 'alternate_module',
        'permission_id', 'ignore',
    ];

    public static function coreDir(): string
    {
        return base_path('files/permission');
    }

    public static function rootMenuDir(): string
    {
        return base_path('files/menu');
    }

    /** Ordered list of permission JSON files to process. */
    public static function permissionFiles(?string $module = null, ?array $onlyModules = null): array
    {
        $files = [];

        if ($module === null) {
            $files = array_merge($files, self::glob(self::coreDir().'/*.json'));
        }

        foreach (self::glob(base_path('Modules/*/files'), GLOB_ONLYDIR) as $dir) {
            $name = basename(dirname($dir));

            if ($module !== null && $name !== $module) {
                continue;
            }
            if ($module === null && $onlyModules !== null && ! in_array($name, $onlyModules, true)) {
                continue;
            }

            $files = array_merge($files, self::glob($dir.'/permission*.json'));
        }

        sort($files);

        return $files;
    }

    /** Ordered list of menu JSON files to process. */
    public static function menuFiles(?string $module = null, ?array $onlyModules = null): array
    {
        $files = [];

        if ($module === null) {
            $files = array_merge($files, self::glob(self::rootMenuDir().'/*.json'));
        }

        foreach (self::glob(base_path('Modules/*/files'), GLOB_ONLYDIR) as $dir) {
            $name = basename(dirname($dir));

            if ($module !== null && $name !== $module) {
                continue;
            }
            if ($module === null && $onlyModules !== null && ! in_array($name, $onlyModules, true)) {
                continue;
            }

            $files = array_merge($files, self::glob($dir.'/menu*.json'));
        }

        sort($files);

        return $files;
    }

    /**
     * Enabled module names from modules_statuses.json.
     *
     * @return string[]
     */
    public static function enabledModules(): array
    {
        $path = base_path('modules_statuses.json');
        if (! is_file($path)) {
            return [];
        }

        $statuses = json_decode(file_get_contents($path), true) ?: [];

        return array_keys(array_filter($statuses, fn ($on) => (bool) $on));
    }

    /**
     * Sync permissions + menus.
     *
     * @return array{files:int,items:int,menus:int,errors:string[]}
     */
    public static function sync(?string $module = null, int $schoolId = 1, ?int $roleId = null, ?array $onlyModules = null): array
    {
        $stats = ['files' => 0, 'items' => 0, 'menus' => 0, 'errors' => []];

        // Parity with storePermissionData(), which is a no-op while testing.
        if (app()->environment('testing')) {
            return $stats;
        }

        $items = [];

        foreach (self::permissionFiles($module, $onlyModules) as $file) {
            $data = self::readJson($file);
            if (! is_array($data)) {
                $stats['errors'][] = $file.': invalid JSON';

                continue;
            }

            $stats['files']++;
            self::flatten($data, $items);
        }

        if ($items !== []) {
            try {
                self::writePermissions($items, $schoolId, $roleId, $stats);
            } catch (Throwable $e) {
                $stats['errors'][] = 'permissions: '.$e->getMessage();
            }
        }

        foreach (self::menuFiles($module, $onlyModules) as $file) {
            $data = self::readJson($file);
            if (! is_array($data)) {
                $stats['errors'][] = $file.': invalid JSON';

                continue;
            }

            $stats['menus'] += self::syncMenus($data, $schoolId, $stats['errors'], $file);
        }

        clearPermissionMenuCache($schoolId);

        return $stats;
    }

    /**
     * Seed core + enabled module data (used by the installer). Pass $modules to
     * override the enabled-module list.
     *
     * @param  string[]|null  $modules
     * @return array{files:int,items:int,menus:int,errors:string[]}
     */
    public static function seedDefaults(?array $modules = null, int $schoolId = 1): array
    {
        $modules ??= self::enabledModules();

        return self::sync(null, $schoolId, null, $modules);
    }

    /** Recursively flatten permission trees (moves "child" nodes to the same list). */
    private static function flatten(array $nodes, array &$out): void
    {
        foreach ($nodes as $node) {
            if (! is_array($node)) {
                continue;
            }

            $children = $node['child'] ?? null;
            unset($node['child']);

            $out[] = $node;

            if (is_array($children)) {
                self::flatten($children, $out);
            }
        }
    }

    private static function naturalKey(array $row, int $schoolId, ?int $roleId): string
    {
        $row['role_id'] = $roleId;
        $row['school_id'] = $schoolId;

        $parts = [];
        foreach (self::KEY_COLUMNS as $column) {
            $parts[] = $row[$column] ?? null;
        }

        return md5(json_encode($parts));
    }

    /**
     * Batch upsert. One SELECT + chunked INSERTs + a few UPDATEs, instead of an
     * updateOrCreate() round-trip (2 queries) per row.
     */
    private static function writePermissions(array $items, int $schoolId, ?int $roleId, array &$stats): void
    {
        $existing = Permission::query()
            ->where('school_id', $schoolId)
            ->when($roleId === null, fn ($q) => $q->whereNull('role_id'), fn ($q) => $q->where('role_id', $roleId))
            ->get(array_merge(['id', 'name', 'position'], self::KEY_COLUMNS))
            ->keyBy(fn (Permission $model) => self::naturalKey($model->getAttributes(), $schoolId, $roleId));

        $now = now();
        $inserts = [];
        $updates = [];
        $seen = [];

        foreach ($items as $item) {
            $key = self::naturalKey($item, $schoolId, $roleId);

            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;

            if (isset($existing[$key])) {
                $model = $existing[$key];
                if ((string) $model->name !== (string) ($item['name'] ?? '')
                    || (string) $model->position !== (string) ($item['position'] ?? '')) {
                    $updates[$model->id] = [
                        'name' => $item['name'] ?? null,
                        'position' => $item['position'] ?? null,
                    ];
                }

                continue;
            }

            $row = [
                'module' => $item['module'] ?? null,
                'sidebar_menu' => $item['sidebar_menu'] ?? null,
                'lang_name' => $item['lang_name'] ?? null,
                'icon' => $item['icon'] ?? null,
                'svg' => $item['svg'] ?? null,
                'route' => $item['route'] ?? null,
                'parent_route' => $item['parent_route'] ?? null,
                'is_admin' => $item['is_admin'] ?? 0,
                'is_teacher' => $item['is_teacher'] ?? 0,
                'is_student' => $item['is_student'] ?? 0,
                'is_parent' => $item['is_parent'] ?? 0,
                'is_saas' => $item['is_saas'] ?? 0,
                'is_menu' => $item['is_menu'] ?? 0,
                'status' => $item['status'] ?? 1,
                'menu_status' => $item['menu_status'] ?? 1,
                'relate_to_child' => $item['relate_to_child'] ?? 0,
                'alternate_module' => $item['alternate_module'] ?? null,
                'permission_section' => $item['permission_section'] ?? 0,
                'type' => $item['type'] ?? null,
                'role_id' => $roleId,
                'old_id' => $item['old_id'] ?? null,
                'school_id' => $schoolId,
                'name' => $item['name'] ?? null,
                'position' => $item['position'] ?? 1,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $inserts[] = array_intersect_key($row, array_flip(self::INSERT_COLUMNS));
        }

        foreach (array_chunk($inserts, 500) as $chunk) {
            Permission::insert($chunk);
        }

        foreach ($updates as $id => $values) {
            Permission::whereKey($id)->update($values);
        }

        $stats['items'] = count($seen);
    }

    /**
     * Upsert menu rows. A file may be a plain list (sm_menus) or an object with
     * "sm_menus" / "default_menus" arrays.
     */
    private static function syncMenus(array $data, int $schoolId, array &$errors, string $file): int
    {
        $groups = [];

        if (array_is_list($data)) {
            $groups['sm_menus'] = $data;
        } else {
            foreach (['sm_menus', 'default_menus'] as $table) {
                if (! empty($data[$table]) && is_array($data[$table])) {
                    $groups[$table] = $data[$table];
                }
            }
        }

        $count = 0;

        foreach ($groups as $table => $rows) {
            try {
                $count += self::writeMenus($table, $rows, $schoolId);
            } catch (Throwable $e) {
                $errors[] = $file.' ('.$table.'): '.$e->getMessage();
            }
        }

        return $count;
    }

    private static function menuKey(array $row): string
    {
        $school = $row['school_id'] ?? '';
        $role = $row['role_id'] ?? 1;
        $parent = $row['parent_route'] ?? '';
        $route = $row['route'] ?? null;

        return ($route !== null && $route !== '')
            ? 'r|'.$route.'|'.$role.'|'.$school.'|'.$parent
            : 'n|'.($row['name'] ?? '').'|'.$role.'|'.$school.'|'.$parent;
    }

    /**
     * Batch upsert one menu table: one SELECT + chunked INSERTs per depth level
     * (+ id re-fetch to resolve parents), instead of 2 queries per row.
     */
    private static function writeMenus(string $table, array $rows, int $defaultSchoolId): int
    {
        $now = now();

        // normalize + dedupe (last wins)
        $byKey = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $row['school_id'] = $row['school_id'] ?? $defaultSchoolId;
            $row['role_id'] = $row['role_id'] ?? 1;
            $byKey[self::menuKey($row)] = $row;
        }

        // existing ids + route map
        $routeToId = self::buildMenuRouteMap($table);
        $existingByKey = [];
        $existingRows = DB::table($table)->get();
        $idToRoute = [];
        $idToReachable = self::menuReachabilityMap($existingRows);
        foreach ($existingRows as $e) {
            if (! empty($e->route)) {
                $idToRoute[$e->id] = $e->route;
            }
        }
        foreach ($existingRows as $e) {
            $erow = (array) $e;
            $erow['parent_route'] = (! empty($e->parent_id) && isset($idToRoute[$e->parent_id])) ? $idToRoute[$e->parent_id] : null;
            $key = self::menuKey($erow);

            // Prefer the reachable menu row when duplicate route rows exist.
            if (isset($existingByKey[$key]) && ! empty($idToReachable[$existingByKey[$key]['id']]) && empty($idToReachable[$e->id])) {
                continue;
            }

            $existingByKey[$key] = $erow;
        }

        // route index for depth resolution
        $byRoute = [];
        foreach ($byKey as $row) {
            if (! empty($row['route'])) {
                $byRoute['r|'.$row['route'].'|'.$row['role_id'].'|'.$row['school_id']] = $row;
            }
        }

        // bucket by depth so parents are inserted before children
        $buckets = [];
        foreach ($byKey as $key => $row) {
            $buckets[self::menuDepth($row, $byRoute)][] = [$key, $row];
        }
        ksort($buckets);

        $count = 0;

        foreach ($buckets as $bucket) {
            $inserts = [];
            $updates = [];

            foreach ($bucket as [$key, $row]) {
                $count++;

                $parentId = $row['parent_id'] ?? null;
                if (! empty($row['parent_route'])) {
                    $parentId = $routeToId[$row['parent_route'].'|'.$row['role_id'].'|'.$row['school_id']] ?? $parentId;
                }
                if ($parentId) {
                    $row['parent_id'] = $parentId;
                    $row['parent'] = $parentId;
                }
                unset($row['parent_route']);

                $dbRow = array_intersect_key($row, array_flip(self::MENU_COLUMNS));
                $dbRow['school_id'] = $row['school_id'];
                $dbRow['role_id'] = $row['role_id'];

                if (isset($existingByKey[$key])) {
                    $old = $existingByKey[$key];
                    $changed = false;
                    foreach ($dbRow as $col => $val) {
                        if ((string) ($old[$col] ?? '') !== (string) ($val ?? '')) {
                            $changed = true;
                            break;
                        }
                    }
                    if ($changed) {
                        $updates[] = ['id' => $old['id'], 'row' => $dbRow];
                    }
                } else {
                    $dbRow['created_at'] = $now;
                    $dbRow['updated_at'] = $now;
                    $inserts[] = $dbRow;
                }
            }

            if ($inserts !== []) {
                foreach (array_chunk($inserts, 500) as $chunk) {
                    DB::table($table)->insert($chunk);
                }

                // refresh route -> id so next level can resolve parents
                $routeToId = self::buildMenuRouteMap($table);
            }

            foreach ($updates as $u) {
                DB::table($table)->where('id', $u['id'])->update($u['row'] + ['updated_at' => $now]);
            }
        }

        return $count;
    }

    private static function menuDepth(array $row, array $byRoute): int
    {
        $depth = 0;
        $guard = 0;

        while (! empty($row['parent_route']) && $guard++ < 10) {
            $key = 'r|'.$row['parent_route'].'|'.$row['role_id'].'|'.$row['school_id'];
            if (! isset($byRoute[$key])) {
                break;
            }
            $depth++;
            $row = $byRoute[$key];
        }

        return $depth;
    }

    /**
     * Build route => id map for menu rows, preferring reachable rows when duplicate
     * route rows exist (e.g. orphaned duplicates in menu data).
     */
    private static function buildMenuRouteMap(string $table): array
    {
        $rows = DB::table($table)->get();
        $reachable = self::menuReachabilityMap($rows);
        $map = [];

        foreach ($rows as $row) {
            if (empty($row->route)) {
                continue;
            }

            $key = $row->route.'|'.$row->role_id.'|'.$row->school_id;
            $rank = ($reachable[$row->id] ?? false) ? 1 : 0;

            if (! isset($map[$key]) || $rank >= $map[$key]['rank']) {
                $map[$key] = ['id' => $row->id, 'rank' => $rank];
            }
        }

        return collect($map)->map(fn ($item) => $item['id'])->all();
    }

    /**
     * @return array<int, bool>
     */
    private static function menuReachabilityMap($rows): array
    {
        $byId = [];
        foreach ($rows as $row) {
            $byId[$row->id] = $row;
        }

        $memo = [];
        $resolve = function (int $id, array $visited = []) use (&$resolve, &$memo, $byId): bool {
            if (array_key_exists($id, $memo)) {
                return $memo[$id];
            }
            if (in_array($id, $visited, true) || ! isset($byId[$id])) {
                return false;
            }

            $visited[] = $id;
            $menu = $byId[$id];

            if (empty($menu->parent_id)) {
                return $memo[$id] = (int) ($menu->permission_section ?? 0) === 1
                    && (int) ($menu->menu_status ?? 0) === 1;
            }

            return $memo[$id] = $resolve((int) $menu->parent_id, $visited);
        };

        $result = [];
        foreach ($byId as $id => $row) {
            $result[$id] = $resolve((int) $id);
        }

        return $result;
    }

    /** Default permission section sidebar data (was resources/var/permission/permission_section_sidebar.php). */
    public static function sections(): array
    {
        $data = self::readJson(self::coreDir().'/04-sections.json');

        return is_array($data) ? $data : [];
    }

    private static function readJson(string $file): mixed
    {
        if (! File::exists($file)) {
            return null;
        }

        return json_decode(File::get($file), true);
    }

    /** @return string[] */
    private static function glob(string $pattern, int $flags = 0): array
    {
        $result = glob($pattern, $flags);

        return $result === false ? [] : array_values(array_filter($result, 'is_string'));
    }
}
