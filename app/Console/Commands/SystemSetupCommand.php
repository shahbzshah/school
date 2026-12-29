<?php

namespace App\Console\Commands;

use App\Support\PermissionSync;
use Database\Seeders\SystemDataSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

/**
 * system:setup — apply "system setup" data that must NOT live inside migrations.
 *
 * Runs after migrations (and on install / module enable). Currently seeds the
 * JSON-driven permissions, permission sections and menus for core + enabled
 * modules. Idempotent — safe to run repeatedly.
 */
class SystemSetupCommand extends Command
{
    protected $signature = 'system:setup {--module= : Only this module} {--school=1 : school_id}';

    protected $description = 'Seed system setup data (permissions, permission sections, menus) from JSON.';

    public function handle(): int
    {
        $module = $this->option('module') ?: null;
        $school = (int) $this->option('school');

        $stats = $module
            ? PermissionSync::sync($module, $school)
            : PermissionSync::seedDefaults(null, $school);

        $this->info('Files: '.$stats['files'].' | Permissions: '.$stats['items'].' | Menus: '.$stats['menus']);

        if ($stats['errors'] !== []) {
            foreach (array_slice($stats['errors'], 0, 30) as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        // Reference / system setup data extracted from create-table migrations.
        Artisan::call('db:seed', [
            '--class' => SystemDataSeeder::class,
            '--force' => true,
        ]);
        $this->line(trim(Artisan::output()));

        Artisan::call('optimize:clear');
        $this->info('System setup data applied.');

        return self::SUCCESS;
    }
}
