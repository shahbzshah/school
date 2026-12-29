<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * BranchContext — request-scoped resolver for the "current branch" filter.
 *
 * Resolution priority (first meaningful value wins):
 *   1. request input 'branch_id'          (explicit filter on the current page)
 *   2. session('user_branch')             (header branch switcher)
 *   3. auth()->user()->branch_id          (non-admin users)
 *   4. all branches                       (admin role 1, or nothing selected)
 *
 * A value of '' / '0' / 'all' / null / [] means "all branches" (no filter).
 * Arrays are supported so a user can target multiple branches at once.
 *
 * Everything is memoized per request, so the scope can call it on every query
 * with zero repeated work.
 */
class BranchContext
{
    private static ?bool $enabled = null;

    /** Whether ids have been resolved for this request. */
    private static bool $resolved = false;

    /** @var int[]|null  null = no filter (all branches) */
    private static ?array $ids = null;

    /** @var array<string,bool>|null */
    private static ?array $exceptTables = null;

    /** @var array<string,bool>|null */
    private static ?array $exceptModels = null;

    /** @var array<string,bool>|null  table => true */
    private static ?array $branchTables = null;

    /** Guards against re-entering schoolId() while auth/user queries run. */
    private static bool $resolvingSchoolId = false;

    /** Force a fresh resolution (used by tests / after auth or session changes). */
    public static function reset(): void
    {
        self::$enabled = null;
        self::$resolved = false;
        self::$ids = null;
        self::$branchTables = null;
        self::$exceptTables = null;
        self::$exceptModels = null;
        self::$resolvingSchoolId = false;

        try {
            if (class_exists(\Modules\Branch\Entities\Branch::class)) {
                \Modules\Branch\Entities\Branch::flushDefaultCache();
            }
        } catch (Throwable $e) {
            // ignore
        }
    }

    /** True only when the Branch module is active AND the scope is enabled. */
    public static function enabled(): bool
    {
        if (self::$enabled !== null) {
            return self::$enabled;
        }

        if (! (bool) config('branch.scope_enabled', true)) {
            return self::$enabled = false;
        }

        if ((bool) config('branch.assume_active', false)) {
            return self::$enabled = true;
        }

        return self::$enabled = self::moduleActive();
    }

    /**
     * Read the enable flag straight from modules_statuses.json — no DB query,
     * so gating the scope never triggers a model boot / query recursion.
     */
    private static function moduleActive(): bool
    {
        try {
            if (! file_exists(base_path('Modules/Branch/Providers/BranchServiceProvider.php'))) {
                return false;
            }

            $path = base_path('modules_statuses.json');
            if (! file_exists($path)) {
                return false;
            }

            $statuses = json_decode(file_get_contents($path), true);

            return is_array($statuses) && ! empty($statuses['Branch']);
        } catch (Throwable $e) {
            return false;
        }
    }

    /** @return int[]|null null = all branches */
    public static function ids(): ?array
    {
        if (self::$resolved) {
            return self::$ids;
        }

        self::$resolved = true;

        try {
            self::$ids = self::resolve();
        } catch (Throwable $e) {
            Log::info('BranchContext resolve failed: '.$e->getMessage());
            self::$ids = null;
        }

        return self::$ids;
    }

    private static function resolve(): ?array
    {
        $request = self::request();

        // 1. explicit request input (branch filter on the current page)
        if ($request) {
            $value = $request->input('branch_id');
            if (self::meaningful($value)) {
                return self::normalize($value);
            }
        }

        // 2. session (header branch switcher) — array or scalar
        if ($request && method_exists($request, 'hasSession') && $request->hasSession()) {
            $value = $request->session()->get('user_branch');
            if (self::meaningful($value)) {
                return self::normalize($value);
            }
        }

        // 3. user
        $user = Auth::user();
        if ($user) {
            // Admin (role 1): all branches unless something above selected one.
            if ((int) $user->role_id === 1) {
                return null;
            }

            if (self::meaningful($user->branch_id)) {
                return self::normalize($user->branch_id);
            }

            // No branch assigned: this user operates on the default branch.
            $defaultId = self::defaultBranchId();

            if ($defaultId) {
                return [$defaultId];
            }
        }

        return null;
    }

    /** @return int[]|null */
    private static function normalize($value): ?array
    {
        if (is_array($value)) {
            $ids = [];
            foreach ($value as $v) {
                if (is_numeric($v) && (int) $v > 0) {
                    $ids[] = (int) $v;
                }
            }

            return $ids ? array_values(array_unique($ids)) : null;
        }

        $value = trim((string) $value);
        if ($value === '' || $value === '0' || strtolower($value) === 'all') {
            return null;
        }

        return is_numeric($value) ? [(int) $value] : null;
    }

    private static function meaningful($value): bool
    {
        if (is_array($value)) {
            foreach ($value as $v) {
                if (is_numeric($v) && (int) $v > 0) {
                    return true;
                }
            }

            return false;
        }

        if ($value === null) {
            return false;
        }

        $value = trim((string) $value);

        return $value !== '' && $value !== '0' && strtolower($value) !== 'all';
    }

    private static function request(): ?Request
    {
        try {
            return app()->bound('request') ? app('request') : null;
        } catch (Throwable $e) {
            return null;
        }
    }

    public static function isExcludedTable(string $table): bool
    {
        // Hard-exclude branch/auth roots even if the module config is missing.
        if (in_array($table, ['branches', 'users'], true)) {
            return true;
        }

        $configured = (array) config('branch.except_tables', []);

        if (self::$exceptTables === null || count(self::$exceptTables) !== count($configured)) {
            $map = [];
            foreach ($configured as $t) {
                $map[$t] = true;
            }
            self::$exceptTables = $map;
        }

        return isset(self::$exceptTables[$table]);
    }

    public static function isExcludedModel(Model $model): bool
    {
        if ($model instanceof \Modules\Branch\Entities\Branch) {
            return true;
        }

        // The authenticated user model must never be branch-scoped: resolving
        // BranchContext needs Auth::user(), which would query users again.
        if ($model instanceof \App\User || $model instanceof \App\Models\User) {
            return true;
        }

        $configured = (array) config('branch.except_models', []);

        if (self::$exceptModels === null || count(self::$exceptModels) !== count($configured)) {
            $map = [];
            foreach ($configured as $m) {
                $map[ltrim($m, '\\')] = true;
            }
            self::$exceptModels = $map;
        }

        return isset(self::$exceptModels[ltrim(get_class($model), '\\')]);
    }

    public static function tableHasBranchId(string $table): bool
    {
        if (self::$branchTables === null) {
            self::$branchTables = BranchSchema::tablesWithBranchId();
        }

        return isset(self::$branchTables[$table]);
    }

    /** Current school id (tenant), used to resolve the default branch. */
    public static function schoolId(): ?int
    {
        $request = self::request();

        if ($request) {
            $requested = $request->input('school_id');

            if (is_numeric($requested) && (int) $requested > 0) {
                return (int) $requested;
            }
        }

        if (! self::$resolvingSchoolId) {
            self::$resolvingSchoolId = true;

            try {
                $user = Auth::user();

                if ($user && (int) $user->school_id > 0) {
                    return (int) $user->school_id;
                }
            } catch (Throwable $e) {
                // ignore and fall through to the bound school
            } finally {
                self::$resolvingSchoolId = false;
            }
        }

        try {
            if (app()->bound('school') && app('school')) {
                return (int) app('school')->id;
            }
        } catch (Throwable $e) {
            // ignore
        }

        return null;
    }

    /**
     * The school's default branch id.
     *
     * Rows with a NULL (or 0) branch_id are treated as default-branch data.
     */
    public static function defaultBranchId(): ?int
    {
        $schoolId = self::schoolId();

        if (! $schoolId) {
            return null;
        }

        try {
            return \Modules\Branch\Entities\Branch::defaultIdForSchool($schoolId);
        } catch (Throwable $e) {
            return null;
        }
    }

    /** True when the current selection targets the default branch (or all branches). */
    public static function includesDefault(): bool
    {
        $ids = self::ids();

        if ($ids === null) {
            return true;
        }

        $defaultId = self::defaultBranchId();

        // No default branch yet: keep legacy NULL/0 rows visible.
        return $defaultId === null || in_array($defaultId, $ids, true);
    }

    /**
     * Branch id to stamp on new records when the request does not provide one.
     *
     * Priority: selected branch -> user branch -> default branch.
     */
    public static function currentIdForWrite(): ?int
    {
        $ids = self::ids();

        if (! empty($ids)) {
            return (int) reset($ids);
        }

        $user = Auth::user();

        if ($user && (int) $user->role_id !== 1 && self::meaningful($user->branch_id)) {
            return (int) $user->branch_id;
        }

        return self::defaultBranchId();
    }

    /** True when the given model has the global branch filter (used to avoid double filtering). */
    public static function scopesModel(Model $model): bool
    {
        if (self::isExcludedModel($model)) {
            return false;
        }

        $table = $model->getTable();

        return ! self::isExcludedTable($table) && self::tableHasBranchId($table);
    }
}
