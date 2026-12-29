<?php

namespace App\Providers;

use App\Contracts\FileUploadServiceInterface;
use App\Scopes\BranchScope;
use App\Services\FileUploadService;
use App\Support\BranchContext;
use App\Support\BranchSchema;
use App\Support\ModuleRegistry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Set when a migration run has ended; flushed once at process termination.
     * Prevents N-times sync work under `migrate:safe` (one inner migrate/file).
     */
    private static bool $branchSchemaSyncPending = false;

    public function boot(): void
    {
        $this->ensurePassportKeyPermissions();
        $this->registerOptimizedSharedBindings();
        $this->registerBranchGlobalScope();
        $this->registerBranchAutoFill();
        $this->bindAppInstaller();
        $this->bindAppLifecycle();
        $this->disableForeignKeyChecksDuringMigrations();
        $this->syncBranchSchemaAfterMigrations();

        if ($this->app->runningInConsole()) {
            return;
        }

        /* $host       = request()->getHost();
         $mainDomain = parse_url(config('app.url') ?? '', PHP_URL_HOST);

         $subdomain = $this->extractSubdomain($host, $mainDomain);

         if ($subdomain) {
             URL::defaults(['subdomain' => $subdomain]);
         }*/
    }

    public function register(): void
    {
        // The branch global scope runs even when the Branch module is disabled,
        // so its config (except_tables / except_models) must always be loaded.
        // Otherwise the module provider is not registered and every table with
        // a branch_id column — including `users` — gets branch-scoped, which
        // causes infinite recursion while resolving the authenticated user.
        $branchConfig = base_path('Modules/Branch/Config/config.php');
        if (file_exists($branchConfig)) {
            $this->mergeConfigFrom($branchConfig, 'branch');
        }

        $this->app->singleton(FileUploadServiceInterface::class, FileUploadService::class);

        // Scan the Modules directory once per request instead of on every
        // module_path()/find() call (see MemoizedModuleRepository).
        $this->app->singleton(\Nwidart\Modules\Contracts\RepositoryInterface::class, function ($app) {
            return new \App\Support\MemoizedModuleRepository($app, $app['config']->get('modules.paths.modules'));
        });

        // Override the vendor installer (vendor/ is gitignored) so the app can
        // seed default permissions/menus from JSON on install. Registered here
        // (after package providers) and again in boot() to be order-safe.
        $this->bindAppInstaller();

        if (! class_exists('App\\ApiBaseMethod', false)) {
            class_alias(\App\Models\ApiBaseMethod::class, 'App\\ApiBaseMethod');
        }

        // License verification is an external side effect and is not part of
        // the application test environment. Keep the web middleware present,
        // but make its check a no-op so tests cannot delete an undefined path.
        if ($this->app->environment('testing')) {
            $this->app->bind(\SpondonIt\Service\Services\InitService::class, function () {
                return new class extends \SpondonIt\Service\Services\InitService
                {
                    public function dailyCheck(): mixed
                    {
                        return null;
                    }
                };
            });
        }
    }

    /**
     * Extract the subdomain prefix from the current host.
     *
     * Returns null when the host IS the main domain (no real subdomain prefix),
     * so URL::defaults is never set in that case.
     *
     * ─── BUG THIS FIXES ───────────────────────────────────────────────────────
     *
     * The original code used str_ends_with() then substr() to strip the domain:
     *
     *   str_ends_with('aoraschool.com', 'aoraschool.com') → true   ← matches root!
     *   substr('aoraschool.com', 0, 14 - 15)              → substr(..., 0, -1)
     *   PHP substr with negative 3rd arg strips from end  → 'aoraschool.co'
     *
     * Then: URL::defaults(['subdomain' => 'aoraschool.co'])
     *
     * Laravel's URL generator injects all defaults into route() calls.
     * The 'login' route (defined inside the {subdomain} domain group) picks it up
     * and generates: http://aoraschool.co.aoraschool.com/login
     *
     * ─── FIX ─────────────────────────────────────────────────────────────────
     *
     * Require host to be STRICTLY longer than mainDomain before extracting prefix.
     * If host == mainDomain → length would be 0 or negative → return null.
     */
    private function extractSubdomain(string $host, ?string $mainDomain): ?string
    {

        if (! $mainDomain) {
            // No APP_URL configured (local dev). Handle sub.localhost style.
            $parts = explode('.', $host);
            if (count($parts) === 2 && in_array($parts[1], ['localhost', 'local', 'test'], true)) {
                return $parts[0];
            }

            return count($parts) > 2 ? $parts[0] : null;
        }

        $suffix = '.'.$mainDomain;  // e.g. '.aoraschool.com'

        // Guard: host must be LONGER than the suffix.
        // If host == mainDomain → len(host)=14, len(suffix)=15 → 14 > 15 is FALSE → return null.
        // This prevents the negative substr that was extracting 'aoraschool.co' from 'aoraschool.com'.
        if (mb_strlen($host) > mb_strlen($suffix) && str_ends_with($host, $suffix)) {
            $prefix = mb_substr($host, 0, mb_strlen($host) - mb_strlen($suffix));

            // Reject double subdomains (a.b.example.com) — these are unusual
            // and should not be treated as a single subdomain token.
            if (mb_strlen($prefix) > 0 && ! str_contains($prefix, '.')) {
                return $prefix;
            }
        }

        // Custom domain or root domain — no subdomain to inject
        return null;
    }

    /**
     * Register the branch global scope on every Eloquent model.
     *
     * `eloquent.booting` fires once per model class; adding the scope there keeps
     * this O(models) at boot with no per-query overhead. BranchScope itself bails
     * out immediately when the module is inactive, for excluded tables/models,
     * and for tables without a branch_id column.
     */
    private function registerBranchGlobalScope(): void
    {
        Event::listen('eloquent.booting: *', function ($eventName, array $payload): void {
            $model = $payload[0] ?? null;

            if ($model instanceof Model) {
                $model->addGlobalScope(new BranchScope);
            }
        });
    }

    /**
     * Stamp the current branch on records saved without one.
     *
     * Store/update requests that omit `branch_id` (or send an empty value) are
     * resolved from the branch context: selected branch -> user branch ->
     * default branch. The column is table-qualified inside BranchScope to avoid
     * ambiguous-column errors on joined queries.
     */
    private function registerBranchAutoFill(): void
    {
        Event::listen('eloquent.saving: *', function ($eventName, array $payload): void {
            $model = $payload[0] ?? null;

            if (! $model instanceof Model) {
                return;
            }

            if (! BranchContext::enabled() || BranchContext::isExcludedModel($model)) {
                return;
            }

            $table = $model->getTable();

            if (BranchContext::isExcludedTable($table) || ! BranchContext::tableHasBranchId($table)) {
                return;
            }

            $current = $model->getAttribute('branch_id');

            if ($current !== null && $current !== '' && (int) $current !== 0) {
                return;
            }

            // New records without an explicit branch go to the default branch
            // (id 1 on a single-school install). Updates keep the context branch.
            $branchId = $model->exists
                ? BranchContext::currentIdForWrite()
                : (BranchContext::defaultBranchId() ?: BranchContext::currentIdForWrite());

            if ($branchId) {
                $model->setAttribute('branch_id', $branchId);
            }
        });
    }

    /**
     * Bind the app-level installer so default permissions/menus are seeded from
     * JSON on install, without touching the (non-versioned) vendor package.
     */
    private function bindAppInstaller(): void
    {
        if (! interface_exists(\SpondonIt\Service\Contracts\AppInstallerInterface::class)) {
            return;
        }

        $this->app->bind(
            \SpondonIt\Service\Contracts\AppInstallerInterface::class,
            \App\Installers\SchoolInstaller::class
        );
    }

    /**
     * Override the vendor module/theme lifecycle (vendor/ is gitignored) so that
     * enabling a module seeds its permissions and sidebar menus from JSON.
     * Registered in boot() so it wins over the package's own binding.
     */
    private function bindAppLifecycle(): void
    {
        if (! interface_exists(\SpondonIt\Service\Contracts\AppLifecycleInterface::class)
            || ! class_exists(\App\Installers\AppLifecycle::class)) {
            return;
        }

        $this->app->bind(
            \SpondonIt\Service\Contracts\AppLifecycleInterface::class,
            \App\Installers\AppLifecycle::class
        );
    }

    /**
     * Disable foreign key checks for the duration of a migration run.
     *
     * Several legacy migrations insert rows that reference tenant/reference data
     * (schools, languages, ...) that is only seeded AFTER migrations run. On
     * MySQL those inserts fail with error 1452. Turning FK checks off while the
     * migrations execute lets the schema+data apply; the referenced rows are
     * created by the seeders immediately afterwards, restoring consistency.
     */
    private function disableForeignKeyChecksDuringMigrations(): void
    {
        Event::listen(\Illuminate\Database\Events\MigrationsStarted::class, function (): void {
            \Illuminate\Support\Facades\Schema::disableForeignKeyConstraints();
        });

        Event::listen(\Illuminate\Database\Events\MigrationsEnded::class, function (): void {
            \Illuminate\Support\Facades\Schema::enableForeignKeyConstraints();
        });
    }

    /**
     * Give every table a branch_id column after a migration run, once the Branch
     * module is active — so newly created tables are covered automatically.
     *
     * Performance: MigrationsEnded only fires during (module:)migrate, never on
     * the request hot path, and the listener body is a cached boolean lookup.
     * The actual work is deferred to termination so that `migrate:safe` — which
     * shells out to `migrate` once per file — triggers a SINGLE idempotent
     * BranchSchema::sync() instead of one per migration file.
     */
    private function syncBranchSchemaAfterMigrations(): void
    {
        Event::listen(MigrationsEnded::class, function (): void {
            if (ModuleRegistry::isActive('Branch')) {
                self::$branchSchemaSyncPending = true;
            }
        });

        $this->app->terminating(function (): void {
            if (! self::$branchSchemaSyncPending) {
                return;
            }

            self::$branchSchemaSyncPending = false;

            try {
                BranchSchema::sync();
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('branch_id sync after migrations failed: '.$e->getMessage());
            }
        });
    }

    private function registerOptimizedSharedBindings(): void
    {
        $this->app->forgetInstance('school_general_settings');
        $this->app->singleton('school_general_settings', function () {
            return generalSetting();
        });

        $this->app->forgetInstance('permission');
        $this->app->singleton('permission', function (): array {
            $user = auth()->user();

            if (! $user) {
                return [];
            }

            $version = function_exists('permissionMenuCacheVersion') ? permissionMenuCacheVersion($user->school_id) : 1;
            $role = Cache::remember('permission_role_'.$user->role_id.'_school_'.$user->school_id.'_v_'.$version, 600, function () use ($user) {
                return \Modules\RolePermission\Entities\InfixRole::select('id', 'is_saas')->find($user->role_id);
            });
            if (! $role) {
                return [];
            }

            $roleType = session()->get('role_permission_user_type', $user->role_id);
            $cacheKey = 'permission_routes_user_'.$user->id.'_role_'.$user->role_id.'_type_'.$roleType.'_school_'.$user->school_id.'_v_'.$version;

            return Cache::remember($cacheKey, 600, function () use ($user, $role): array {
                $permissionIds = \Modules\RolePermission\Entities\AssignPermission::where('role_id', $user->role_id)
                    ->when((int) $role->is_saas === 0, function ($query) use ($user): void {
                        $query->where('school_id', $user->school_id);
                    })
                    ->pluck('permission_id');

                if ($permissionIds->isEmpty()) {
                    return [];
                }

                return \Modules\RolePermission\Entities\Permission::whereIn('id', $permissionIds)
                    ->pluck('route')
                    ->filter()
                    ->values()
                    ->toArray();
            });
        });
    }

    /**
     * Ensure OAuth keys have 600 permissions safely.
     */
    private function ensurePassportKeyPermissions(): void
    {
        if (! function_exists('chmod')) {
            return;
        }

        $keys = ['oauth-private.key', 'oauth-public.key'];

        foreach ($keys as $key) {
            $path = storage_path($key);

            if (file_exists($path)) {
                $currentPerms = fileperms($path) & 0777;

                if ($currentPerms !== 0600) {
                    @chmod($path, 0600);
                }
            }
        }
    }
}
