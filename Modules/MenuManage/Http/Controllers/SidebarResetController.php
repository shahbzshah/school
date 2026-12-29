<?php

namespace Modules\MenuManage\Http\Controllers;

use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Modules\MenuManage\Entities\SmMenu;

class SidebarResetController extends Controller
{
    /**
     * Reset the current role's sidebar from default_menus.
     *
     * Respects module status, University-mode duplicate hiding, school scope and
     * arbitrary menu depth. Only enabled-module rows are inserted.
     */
    public function index(Request $request)
    {
        $role_id = $this->getRole($request->role_name);

        $this->reset($role_id);

        clearPermissionMenuCache((int) auth()->user()->school_id);
        Cache::forget('sidebar_'.$request->role_name.'_school_'.auth()->user()->school_id);

        Toastr::success(trans('common.Operation successful'), trans('common.success'));

        return back();
    }

    public function reset($role_id): void
    {
        $schoolId = (int) auth()->user()->school_id;

        $existing = DB::table('sm_menus')
            ->where('role_id', $role_id)
            ->where('school_id', $schoolId)
            ->get();

        $rows = DB::table('default_menus')
            ->where('role_id', $role_id)
            ->where(function ($query): void {
                $query->where('school_id', 1)->orWhereNull('school_id');
            })
            ->orderBy('position', 'ASC')
            ->get();

        // Rows present in default_menus always use the default placement.
        $defaultKeys = $rows->mapWithKeys(
            fn ($row) => [($row->module ?? '').'|'.($row->route ?? '').'|'.($row->name ?? '') => true]
        );
        $defaultModuleNames = $rows->pluck('module')->filter()->unique()->values()->all();

        // Keep module-owned menus (e.g. Lead) that are not part of
        // default_menus; reset must not delete them.
        $keptIds = $existing
            ->filter(function ($row) use ($defaultKeys): bool {
                $key = ($row->module ?? '').'|'.($row->route ?? '').'|'.($row->name ?? '');

                return ! empty($row->module)
                    && moduleStatusCheck($row->module)
                    && ! $defaultKeys->has($key);
            })
            ->pluck('id')
            ->all();

        do {
            $added = false;
            foreach ($existing as $row) {
                if ($row->parent_id
                    && in_array($row->parent_id, $keptIds, true)
                    && ! in_array($row->id, $keptIds, true)) {
                    $keptIds[] = $row->id;
                    $added = true;
                }
            }
        } while ($added);

        $keptRows = $existing->whereIn('id', $keptIds)->values();
        $keptKeys = $keptRows
            ->mapWithKeys(fn ($row) => [($row->module ?? '').'|'.($row->route ?? '').'|'.($row->name ?? '') => true]);

        DB::table('sm_menus')
            ->where('role_id', $role_id)
            ->where('school_id', $schoolId)
            ->delete();

        $byParent = [];
        foreach ($rows as $row) {
            $byParent[$row->parent_id ?? 0][] = $row;
        }

        $universityDuplicateRoutes = [
            'class_optional', 'academic-year', 'section', 'class',
            'subject', 'class-room', 'class_routine',
        ];

        $skip = static function ($row) use ($universityDuplicateRoutes): bool {
            $module = $row->module ?? '';

            if ($module !== '' && ! moduleStatusCheck($module)) {
                return true;
            }

            return moduleStatusCheck('University')
                && $module !== 'University'
                && in_array($row->route, $universityDuplicateRoutes, true);
        };

        $defaultMap = [];
        $defaultRouteMap = [];

        $insertLevel = function ($oldParentId, $newParentId) use (&$insertLevel, $byParent, $skip, $schoolId, $keptKeys, &$defaultMap, &$defaultRouteMap): void {
            $seen = [];

            foreach ($byParent[$oldParentId ?? 0] ?? [] as $row) {
                if ($skip($row)) {
                    continue;
                }

                $key = ($row->module ?? '').'|'.($row->route ?? '').'|'.($row->name ?? '');
                if (isset($seen[$key]) || $keptKeys->has($key)) {
                    continue;
                }
                $seen[$key] = true;

                $menu = SmMenu::create([
                    'name' => $row->name,
                    'route' => $row->route,
                    'module' => $row->module,
                    'lang_name' => $row->lang_name,
                    'section_id' => $row->section_id ?? null,
                    'icon' => $row->icon,
                    'status' => $row->status,
                    'is_saas' => $row->is_saas,
                    'role_id' => $row->role_id,
                    'is_alumni' => $row->is_alumni ?? null,
                    'menu_status' => 1,
                    'permission_section' => $row->permission_section,
                    'position' => $row->position,
                    'default_position' => $row->default_position,
                    'parent' => $newParentId,
                    'parent_id' => $newParentId,
                    'school_id' => $schoolId,
                    'alternate_module' => $row->alternate_module ?? '',
                    'permission_id' => $row->permission_id,
                    'ignore' => $row->ignore ?? 0,
                ]);

                $defaultMap[$row->id] = $menu->id;
                $defaultRouteMap[($row->route ?? '').'|'.($row->role_id ?? 1).'|'.$schoolId] = $menu->id;
                $insertLevel($row->id, $menu->id);
            }
        };

        $insertLevel(null, null);

        // Re-insert kept module menus, remapping parents to the new default ids.
        $keptByParent = [];
        foreach ($keptRows as $row) {
            $keptByParent[$row->parent_id ?? 0][] = $row;
        }

        $keptNew = [];

        $insertKept = function ($oldParentId, $newParentId) use (&$insertKept, $keptByParent, $keptNew, $defaultMap, $schoolId): void {
            foreach ($keptByParent[$oldParentId ?? 0] ?? [] as $row) {
                $menu = SmMenu::create([
                    'name' => $row->name,
                    'route' => $row->route,
                    'module' => $row->module,
                    'lang_name' => $row->lang_name,
                    'section_id' => $row->section_id ?? null,
                    'icon' => $row->icon,
                    'status' => $row->status,
                    'is_saas' => $row->is_saas,
                    'role_id' => $row->role_id,
                    'is_alumni' => $row->is_alumni ?? null,
                    'menu_status' => 1,
                    'permission_section' => $row->permission_section,
                    'position' => $row->position,
                    'default_position' => $row->default_position,
                    'parent' => $newParentId,
                    'parent_id' => $newParentId,
                    'school_id' => $schoolId,
                    'alternate_module' => $row->alternate_module ?? '',
                    'permission_id' => $row->permission_id,
                    'ignore' => $row->ignore ?? 0,
                ]);

                $keptNew[$row->id] = $menu->id;
                $insertKept($row->id, $menu->id);
            }
        };

        $existingById = $existing->keyBy('id');

        $keptRoots = $keptRows
            ->filter(fn ($row) => empty($row->parent_id) || ! in_array($row->parent_id, $keptIds, true))
            ->unique(fn ($row) => ($row->module ?? '').'|'.($row->route ?? '').'|'.($row->name ?? ''))
            ->values();

        foreach ($keptRoots as $row) {
            $parent = null;

            if ($row->parent_id) {
                $parent = $defaultMap[$row->parent_id] ?? $keptNew[$row->parent_id] ?? null;

                if (! $parent) {
                    $oldParent = $existingById[$row->parent_id] ?? null;

                    if ($oldParent) {
                        $parent = $defaultRouteMap[($oldParent->route ?? '').'|'.($oldParent->role_id ?? 1).'|'.$schoolId] ?? null;
                    }
                }
            }

            // Module-owned roots belong to the "Module" section.
            if (! $parent && ! empty($row->module)) {
                $parent = $defaultRouteMap['module_section|'.($row->role_id ?? 1).'|'.$schoolId] ?? null;
            }

            $menu = SmMenu::create([
                'name' => $row->name,
                'route' => $row->route,
                'module' => $row->module,
                'lang_name' => $row->lang_name,
                'section_id' => $row->section_id ?? null,
                'icon' => $row->icon,
                'status' => $row->status,
                'is_saas' => $row->is_saas,
                'role_id' => $row->role_id,
                'is_alumni' => $row->is_alumni ?? null,
                'menu_status' => 1,
                'permission_section' => $row->permission_section,
                'position' => $row->position,
                'default_position' => $row->default_position,
                'parent' => $parent,
                'parent_id' => $parent,
                'school_id' => $schoolId,
                'alternate_module' => $row->alternate_module ?? '',
                'permission_id' => $row->permission_id,
                'ignore' => $row->ignore ?? 0,
            ]);

            $keptNew[$row->id] = $menu->id;
            $insertKept($row->id, $menu->id);
        }

        // Re-seed menu definitions shipped by active modules (e.g. Lead), but
        // only for modules that have no preserved menu rows (prevents duplicates).
        $keptModuleNames = $keptRows->pluck('module')->filter()->unique()->all();

        foreach (\App\Support\PermissionSync::enabledModules() as $module) {
            if (in_array($module, $keptModuleNames, true)
                || in_array($module, $defaultModuleNames, true)) {
                continue;
            }

            if (\App\Support\PermissionSync::menuFiles($module) !== []) {
                \App\Support\PermissionSync::sync($module, $schoolId);
            }
        }

        clearPermissionMenuCache($schoolId);
    }

    public function getRole($role_name)
    {
        if (! empty(request()->role_name)) {
            if ($role_name === 'student') {
                return 2;
            }
            if ($role_name === 'parent') {
                return 3;
            }

            return 1;
        }

        $user = Auth::user();
        if ($user->role_id === 2) {
            return 2;
        }
        if ($user->role_id === 3) {
            return 3;
        }

        return 1;
    }
}
