<?php

namespace App\Console\Commands;

use App\Support\PermissionSync;
use Illuminate\Console\Command;

/**
 * permission:sync — seed/update permissions and sidebar menus from JSON.
 *
 * Core files live in files/permission and files/menu. Module files live in
 * Modules/<Name>/files. Safe to run on any number of existing servers.
 */
class PermissionSyncCommand extends Command
{
    protected $signature = 'permission:sync
        {--module= : Only sync this module\'s files/permission*.json and files/menu*.json}
        {--school=1 : Target school_id (default 1)}
        {--role= : Optional role_id applied to permissions}';

    protected $description = 'Seed/update permissions and sidebar menus from JSON files (idempotent).';

    public function handle(): int
    {
        $module = $this->option('module') ?: null;
        $school = (int) $this->option('school');
        $role = $this->option('role') !== null ? (int) $this->option('role') : null;

        $this->info('Syncing permissions'.($module ? " for module [{$module}]" : ' (core + modules)').'...');

        $stats = PermissionSync::sync($module, $school, $role);

        $this->info('Files read   : '.$stats['files']);
        $this->info('Permissions  : '.$stats['items']);
        $this->info('Menus        : '.$stats['menus']);

        if ($stats['errors'] !== []) {
            foreach (array_slice($stats['errors'], 0, 30) as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $this->info('Done.');

        return self::SUCCESS;
    }
}
