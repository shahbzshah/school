<?php

namespace App\Installers;

use App\Models\SmSchool;
use App\Support\PermissionSync;
use App\Support\RolePermissionFileSync;
use Database\Seeders\SystemDataSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use SpondonIt\SchoolService\Lifecycle\SchoolLifecycle;
use Throwable;

/**
 * App-level lifecycle hooks.
 *
 * Runs after `migrate:fresh` (database is ready, before the admin account is
 * created): system seed first, then optional demo seed. No vendor changes and
 * no background process.
 */
class AppLifecycle extends SchoolLifecycle
{
    public function afterAppInstall(array $params): void
    {
        parent::afterAppInstall($params);

        @set_time_limit(0);
        @ini_set('max_execution_time', '0');
        @ignore_user_abort(true);
        $this->installLog('start', 'afterAppInstall');

        $this->installLog('system_seed', 'running');

        try {
            Artisan::call('db:seed', [
                '--class' => SystemDataSeeder::class,
                '--force' => true,
            ]);
            $this->installLog('system_seed', 'done');
        } catch (Throwable $e) {
            $this->installLog('system_seed', 'failed: '.$e->getMessage());
            Log::error('System seeding failed: '.$e->getMessage());

            throw $e;
        }

        if (! empty($params['seed'])) {
            config(['app.demo_seed_fast' => false]);
            $this->installLog('demo_seed', 'running');

            try {
                Artisan::call('db:seed', ['--force' => true]);
                $this->installLog('demo_seed', 'done');
            } catch (Throwable $e) {
                $this->installLog('demo_seed', 'failed: '.$e->getMessage());
                Log::error('Demo seeding failed: '.$e->getMessage());

                throw $e;
            }
        }

        $this->seedDefaultRolePermissions();

        $this->installLog('done', 'afterAppInstall finished');
    }

    protected function seedDefaultRolePermissions(): void
    {
        try {
            foreach (SmSchool::query()->orderBy('id')->pluck('id') as $schoolId) {
                $schoolId = (int) $schoolId;

                PermissionSync::seedDefaults(null, $schoolId);
                RolePermissionFileSync::assign($schoolId);
            }

            $this->installLog('role_permissions', 'done');
        } catch (Throwable $e) {
            $this->installLog('role_permissions', 'failed: '.$e->getMessage());
            Log::error('Default role permission assignment failed: '.$e->getMessage());
        }
    }

    public function afterModuleInstall(string $name, array $params, array $response): void
    {
        parent::afterModuleInstall($name, $params, $response);

        $this->syncModulePermissions($name);

        if ($name === 'Branch') {
            $this->ensureDefaultBranch();
        }
    }

    /**
     * Branch module: create the default main branch for every school.
     */
    protected function ensureDefaultBranch(): void
    {
        try {
            if (class_exists(\Modules\Branch\Entities\Branch::class)) {
                \Modules\Branch\Entities\Branch::ensureMainForAllSchools();
            }
        } catch (Throwable $e) {
            Log::error('Default branch creation failed: '.$e->getMessage());
        }
    }

    /**
     * Seed/update the module's permissions + menus for the current school.
     */
    protected function syncModulePermissions(string $name): void
    {
        try {
            $schoolId = (int) (auth()->check() ? (auth()->user()->school_id ?? 1) : 1);

            PermissionSync::sync($name, $schoolId ?: 1);
        } catch (Throwable $e) {
            Log::error('Permission sync failed for module '.$name.': '.$e->getMessage());
        }
    }

    private function installLog(string $step, string $message): void
    {
        try {
            \Illuminate\Support\Facades\File::append(
                storage_path('logs/install.log'),
                '['.date('c').'] '.$step.': '.$message.PHP_EOL
            );
            \Illuminate\Support\Facades\Storage::put('.install_step', $step.': '.$message);
        } catch (\Throwable $e) {
            // last-resort logging must never break install
        }
    }
}