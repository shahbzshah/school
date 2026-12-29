<?php

namespace App\Http\Controllers;

use App\Models\InfixModuleManager;
use App\Models\SmPaymentMethhod;
use App\Models\SmSchool;
use App\Models\SmStaff;
use App\Support\ModuleRegistry;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Nwidart\Modules\Facades\Module;
use Throwable;

class TestController extends Controller
{
    public const PAID_MODULES = [
        'AiContent',
        'Alumni',
        // 'AppSlider',
        'AWSS3',
        'BBB',
        // 'Branch',
        'CbseExam',
        'CcAveune',
        'Certificate',
        'CustomMenu',
        // 'Forum',
        'Gmeet',
        // 'GoogleDrive',
        "HimalayaSms",
        'InAppLiveClass',
        'InfixBiometrics',
        'Jitsi',
        'KhaltiPayment',
        "Lead",
        'Lms',
        'MercadoPago',
        // 'MomoPay',
        // 'News',
        'OnlineExam',
        // 'PDF',
        'ParentRegistration',
        // 'Partner',
        'PhonePay',
        'QRCodeAttendance',
        'Raudhahpay',
        'RazorPay',
        // 'Saas',
        'SslCommerz',
        'ToyyibPay',
        // 'University',
        'WhatsappSupport',
        'XenditPayment',
        'Zoom',
    ];

    public function __construct()
    {
        //  abort_unless(app()->environment('local'), 404);
    }

    public function index()
    {

    dd(SmStaff::active()->get());
       

        return view('test');
    }

    public function migrateOauth()
    {
        $migration = 'database/migrations/2026_11_06_000001_repair_passport_tables_for_v13.php';

        if (! file_exists(base_path($migration))) {
            return response()->json([
                'success' => false,
                'message' => 'Migration file not found: '.$migration,
            ], 404);
        }

        try {
            Artisan::call('migrate', [
                '--path' => $migration,
                '--force' => true,
            ]);

            $oauthTables = $this->databaseTables()
                ->filter(fn (string $table): bool => str_starts_with($table, 'oauth_'))
                ->values()
                ->all();

            return response()->json([
                'success' => true,
                'output' => trim(Artisan::output()),
                'migration_ran' => DB::table('migrations')
                    ->where('migration', '2026_11_06_000001_repair_passport_tables_for_v13')
                    ->exists(),
                'oauth_tables' => $oauthTables,
                'clients' => Schema::hasTable('oauth_clients')
                    ? DB::table('oauth_clients')->get(['id', 'name', 'provider', 'grant_types', 'revoked'])->all()
                    : [],
            ]);
        } catch (Throwable $e) {
            Log::error('OAuth migration via web route failed: '.$e->getMessage(), ['exception' => $e]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function branchIdReport()
    {
        $tables = $this->databaseTables();
        $withBranchId = $this->tablesWithColumn('branch_id');

        $tablesWithBranchId = $tables
            ->filter(fn (string $table): bool => $withBranchId->has($table))
            ->values();

        $tablesMissingBranchId = $tables
            ->reject(fn (string $table): bool => $withBranchId->has($table))
            ->values();

        return [
            'database' => DB::connection()->getDatabaseName(),
            'total_tables' => $tables->count(),
            'total_with_branch_id' => $tablesWithBranchId->count(),
            'total_missing_branch_id' => $tablesMissingBranchId->count(),
            'tables_missing_branch_id' => $tablesMissingBranchId->all(),
        ];
    }

    /**
     * Only tables of the CURRENT connection database.
     *
     * Schema::getTables() on MySQL returns every schema on the server, which
     * makes naive counts wildly wrong on localhost (many databases).
     */
    private function databaseTables(): \Illuminate\Support\Collection
    {
        $database = DB::connection()->getDatabaseName();

        return collect(Schema::getTables())
            ->filter(fn (array $table): bool => ($table['schema'] ?? $database) === $database)
            ->pluck('name')
            ->unique()
            ->sort()
            ->values();
    }

    /**
     * Map of tables in the current database that own the given column.
     * One information_schema query instead of one query per table.
     */
    private function tablesWithColumn(string $column): \Illuminate\Support\Collection
    {
        $connection = DB::connection();
        $database = $connection->getDatabaseName();

        if (in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)) {
            return $connection->table('information_schema.columns')
                ->select(DB::raw('TABLE_NAME as table_name'))
                ->where('table_schema', $database)
                ->where('column_name', $column)
                ->pluck('table_name')
                ->unique()
                ->flip();
        }

        return $this->databaseTables()
            ->filter(fn (string $table): bool => Schema::hasColumn($table, $column))
            ->flip();
    }

     public function UnAcademicIdReport()
    {
        $tables = $this->databaseTables();
        $withColumn = $this->tablesWithColumn('un_academic_id');

        $tablesWithColumn = $tables
            ->filter(fn (string $table): bool => $withColumn->has($table))
            ->values();

        $tablesMissingColumn = $tables
            ->reject(fn (string $table): bool => $withColumn->has($table))
            ->values();

        return [
            'database' => DB::connection()->getDatabaseName(),
            'total_tables' => $tables->count(),
            'total_with_un_academic_id' => $tablesWithColumn->count(),
            'total_missing_un_academic_id' => $tablesMissingColumn->count(),
            'tables_missing_un_academic_id' => $tablesMissingColumn->all(),
        ];
    }

    public function moduleDirectoryCount()
    {
        $directories = glob(base_path('Modules/*'), GLOB_ONLYDIR) ?: [];

        return [
            'total_module_directories' => count($directories),
            'directories' => array_map('basename', $directories),
        ];
    }


    /**
     * Assign DEFAULT permissions to roles from the route-keyed files written by
     * generateRolePermissionFiles() (files/role_permission/{roleId}-{slug}.json).
     *
     * For each file the roleId comes from the filename prefix; every "route" in
     * the tree is resolved to permissions.id and written into assign_permissions.
     * Replaces the role's existing rows for the school (idempotent).
     *
     * @return array<int, array{routes:int, assigned:int}>
     */
    public function assignDefaultPermissionsFromFiles(?string $dir = null, ?int $schoolId = null, bool $replace = true)
    {
        $schoolId ??= (int) (auth()->user()?->school_id ?? 1);

        return \App\Support\RolePermissionFileSync::assign($schoolId, $dir, $replace);
    }

    /**
     * Generate role → permission files from the ALREADY generated DB data
     * (assign_permissions + permissions). Each file is keyed by route with
     * nested "child" entries, matching files/permission/*.json.
     *
     * @return array<string, array{file:string, route_count:int, bytes:int}>
     */
    public function generateRolePermissionFiles(?int $roleId = null, ?int $schoolId = null, ?string $dir = null)
    {
        $schoolId ??= (int) (auth()->user()?->school_id ?? 1);

        return \App\Support\RolePermissionFileSync::generate($roleId, $schoolId, $dir);
    }

    public function tableDataReport()
    {
        $database = DB::connection()->getDatabaseName();

        $tables = collect(Schema::getTables())
            ->filter(fn (array $table): bool => ($table['schema'] ?? $database) === $database)
            ->pluck('name')
            ->sort()
            ->values();

        $emptyTables = [];
        $tableCounts = [];

        foreach ($tables as $table) {
            try {
                $count = DB::table($table)->count();
            } catch (\Throwable $e) {
                continue;
            }

            $tableCounts[$table] = $count;

            if ($count === 0) {
                $emptyTables[] = $table;
            }
        }

        arsort($tableCounts);

        return [
            'total_tables' => $tables->count(),
            'total_empty_tables' => count($emptyTables),
            'total_tables_with_data' => $tables->count() - count($emptyTables),
            'empty_tables' => $emptyTables,
            // 'table_counts_list' => $tableCounts,
            'table_counts' => $tableCounts,
        ];
    }

    public function phpDiagnostics()
    {
        
        return response()->json([
            'php_version' => PHP_VERSION,
            'php_ini' => php_ini_loaded_file(),
            'memory_limit' => ini_get('memory_limit'),
            'max_execution_time' => ini_get('max_execution_time'),
            'max_input_time' => ini_get('max_input_time'),
            'error_log' => ini_get('error_log'),
            'log_errors' => ini_get('log_errors'),
            'display_errors' => ini_get('display_errors'),
            'peak_memory_mb' => round(memory_get_peak_usage(true) / 1024 / 1024, 2),
        ]);
    }

    public function paidModuleList(): array
    {
        return self::PAID_MODULES;
    }

    public function bulkVerifyPaidModules(?string $purchaseCode = null): array
    {
        return $this->bulkVerifyModules(self::PAID_MODULES, $purchaseCode);
    }

    public function bulkActivatePaidModules(): array
    {
        return $this->bulkActivateModules(self::PAID_MODULES);
    }

    public function bulkDeactivatePaidModules(): array
    {
        return $this->bulkDeactivateModules(self::PAID_MODULES);
    }

    public function bulkVerifyModules(array $modules, ?string $purchaseCode = null): array
    {
        return $this->bulkModuleState($modules, 'verify', $purchaseCode);
    }

    public function bulkActivateModules(array $modules): array
    {
        return $this->bulkModuleState($modules, 'active');
    }

    public function bulkDeactivateModules(array $modules): array
    {
        return $this->bulkModuleState($modules, 'inactive');
    }

    public function bulkModuleState(array $modules, string $action, ?string $purchaseCode = null): array
    {
        $action = strtolower($action);

        abort_unless(in_array($action, ['verify', 'active', 'inactive'], true), 422, 'Invalid action');

        $results = [];
        $changed = 0;

        foreach ($modules as $name) {
            if (! is_string($name) || ! preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $name)) {
                $results[] = ['module' => $name, 'status' => 'error', 'message' => 'Invalid module name'];

                continue;
            }

            $module = Module::find($name);
            if (! $module) {
                $results[] = ['module' => $name, 'status' => 'error', 'message' => 'Module not found'];

                continue;
            }

            try {
                $addons = app(\App\Http\Controllers\Admin\SystemSettings\SmAddOnsController::class);

                if ($action === 'verify') {
                    $code = $purchaseCode ?: (InfixModuleManager::where('name', $name)->value('purchase_code') ?: 'LOCAL-'.$name);
                    $addons->activateModule($name, null, $code);
                } elseif ($action === 'active') {
                    $addons->activateModule($name);
                } else {
                    $addons->deactivateModule($name);
                }

                $changed++;
                $results[] = ['module' => $name, 'status' => 'ok', 'action' => $action];
            } catch (Throwable $exception) {
                $results[] = ['module' => $name, 'status' => 'error', 'message' => $exception->getMessage()];
            }
        }

        if ($changed > 0) {
            ModuleRegistry::invalidate();
            Artisan::call('optimize:clear');
        }

        return [
            'action' => $action,
            'changed' => $changed,
            'results' => $results,
        ];
    }

}
