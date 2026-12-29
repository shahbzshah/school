<?php

namespace App\Installers;

use App\Models\SmSchool;
use App\Support\PermissionSync;
use App\Support\RolePermissionFileSync;
use Database\Seeders\SystemDataSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use SpondonIt\SchoolService\Installers\SchoolInstaller as BaseSchoolInstaller;

/**
 * App-level installer.
 *
 * System seed + optional demo seed already run in AppLifecycle::afterAppInstall
 * (right after migration). Here we only:
 *  - ensure system data exists (idempotent fallback),
 *  - create the admin account without seeding again,
 *  - assign default role permissions,
 *  - normalise the install marker.
 */
class SchoolInstaller extends BaseSchoolInstaller
{
    public function install(array $params): void
    {
        $this->installLog('installer', 'start');
        try {
            Artisan::call('db:seed', [
                '--class' => SystemDataSeeder::class,
                '--force' => true,
            ]);
        } catch (\Throwable $e) {
            Log::error('System data seeding failed: '.$e->getMessage());

            throw $e;
        }

        // Demo seeding is handled by AppLifecycle; never seed twice.
        $params['seed'] = false;

        try {
            $this->installLog('admin', 'creating admin / running installer');
            parent::install($params);
            $this->installLog('admin', 'done');
        } catch (\Throwable $e) {
            $this->installLog('admin', 'failed: '.$e->getMessage());
            throw $e;
        }

        // MySQL boolean-ish install marker; empty content means "not installed".
        if (! Storage::get('.app_installed')) {
            Storage::put('.app_installed', 'installed');
        }

        try {
            $schoolId = (int) ($params['school_id'] ?? 0);
            if ($schoolId <= 0) {
                $schoolId = (int) (SmSchool::query()->orderByDesc('id')->value('id') ?? 1);
            }

            PermissionSync::seedDefaults(null, $schoolId);
            RolePermissionFileSync::assign($schoolId);
            $this->installLog('role_permissions', 'done school='.$schoolId);
        } catch (\Throwable $e) {
            $this->installLog('role_permissions', 'failed: '.$e->getMessage());
            Log::error('Default role permission assignment failed: '.$e->getMessage());
        }

        try {
            if (function_exists('moduleStatusCheck') && moduleStatusCheck('Branch')
                && class_exists(\Modules\Branch\Entities\Branch::class)) {
                $schoolId = (int) (SmSchool::query()->orderByDesc('id')->value('id') ?? 1);
                \Modules\Branch\Entities\Branch::ensureDefaultForSchool($schoolId);
            }
        } catch (\Throwable $e) {
            Log::error('Default branch creation failed: '.$e->getMessage());
        }
    }

    private function installLog(string $step, string $message): void
    {
        try {
            \Illuminate\Support\Facades\File::append(
                storage_path('logs/install.log'),
                '['.date('c').'] '.$step.': '.$message.PHP_EOL
            );
            Storage::put('.install_step', $step.': '.$message);
        } catch (\Throwable $e) {
            // never break install because of logging
        }
    }
}