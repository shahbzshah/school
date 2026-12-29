<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

/**
 * SystemDataSeeder — runs the data that used to live inside create-table
 * migrations.
 *
 * Core data lives in   database/seeders/FromMigrations/*.
 * Module data lives in Modules/<Name>/Database/Seeders/FromMigrations/*.
 *
 * Each seeder runs exactly once (tracked in `seed_records`), so it is safe to
 * run on every install / repeatedly and retries anything that failed (e.g. a
 * module whose tables did not exist yet).
 */
class SystemDataSeeder extends Seeder
{
    public function run(): void
    {
        // Central module-manager rows from files/modules.json. Replaces the data
        // that used to be scattered across individual migrations/seeders.
        $this->call(ModuleManagerSeeder::class);

        $this->ensureSeedRecordsTable();

        $targets = $this->targets();

        // On an existing production installation the core tables already
        // contain the reference data that was originally inserted by migrations.
        // Running those historical seeders again causes duplicate primary keys
        // (for example sm_chart_of_accounts id=1). Mark the current core seeders
        // as applied so only data added by future releases will run.
        if ($this->hasExistingCoreData()) {
            $coreTargets = array_filter(
                $targets,
                fn (string $class): bool => str_starts_with($class, 'Database\\Seeders\\FromMigrations\\'),
                ARRAY_FILTER_USE_KEY
            );

            $this->markDone(array_keys($coreTargets));
            $targets = array_diff_key($targets, $coreTargets);
        }

        $this->runTargets($targets);
    }

    /**
     * Seed only the FromMigrations seeders belonging to one module.
     *
     * Used when a module is enabled: core/reference data and other already
     * installed modules must not be re-seeded. This also makes module
     * activation safe on an existing production database.
     */
    public function runForModule(string $module): void
    {
        (new ModuleManagerSeeder())->run();

        $this->ensureSeedRecordsTable();

        $this->runTargets($this->moduleTargets($module));
    }

    private function ensureSeedRecordsTable(): void
    {
        if (! Schema::hasTable('seed_records')) {
            Schema::create('seed_records', function ($table): void {
                $table->id();
                $table->string('name')->unique();
                $table->timestamps();
            });
        }
    }

    /**
     * @param  array<string,string>  $targets  class => file
     */
    private function runTargets(array $targets): void
    {
        $done = DB::table('seed_records')->pluck('name')->all();

        foreach ($targets as $class => $file) {
            if (in_array($class, $done, true)) {
                continue;
            }

            try {
                if (! class_exists($class)) {
                    require_once $file;
                }

                if (! class_exists($class)) {
                    throw new RuntimeException('class not found '.$class);
                }

                (new $class)->run();

                DB::table('seed_records')->insert([
                    'name' => $class,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } catch (Throwable $e) {
                Log::error('SystemDataSeeder failed '.$class.': '.$e->getMessage(), [
                    'exception' => $e,
                ]);

                throw new RuntimeException('SystemDataSeeder failed '.$class.': '.$e->getMessage(), 0, $e);
            }
        }
    }

    /**
     * @param  string[]  $classes
     */
    private function markDone(array $classes): void
    {
        $now = now();
        $rows = [];

        foreach ($classes as $class) {
            $rows[] = [
                'name' => $class,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows !== []) {
            DB::table('seed_records')->insertOrIgnore($rows);
        }
    }

    private function hasExistingCoreData(): bool
    {
        try {
            return Schema::hasTable('sm_chart_of_accounts')
                && DB::table('sm_chart_of_accounts')->exists();
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * @return array<string,string>
     */
    private function moduleTargets(string $module): array
    {
        if (! preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $module)) {
            return [];
        }

        $dir = base_path('Modules/'.$module.'/Database/Seeders/FromMigrations');

        if (! is_dir($dir)) {
            return [];
        }

        $targets = [];

        foreach (glob($dir.'/*.php') ?: [] as $file) {
            $class = 'Modules\\'.$module.'\\Database\\Seeders\\FromMigrations\\'.basename($file, '.php');
            $targets[$class] = $file;
        }

        ksort($targets);

        return $targets;
    }

    /**
     * @return array<string,string> class => file   (core first, then modules)
     */
    private function targets(): array
    {
        $targets = [];

        $coreGlob = str_replace('\\', '/', database_path('seeders/FromMigrations')).'/*.php';

        foreach (glob($coreGlob) ?: [] as $file) {
            $targets['Database\\Seeders\\FromMigrations\\'.basename($file, '.php')] = $file;
        }

        $moduleGlob = str_replace('\\', '/', base_path('Modules/*/Database/Seeders/FromMigrations'));
        $enabledModules = $this->enabledModules();

        foreach (glob($moduleGlob, GLOB_ONLYDIR) ?: [] as $dir) {
            if (! preg_match('#Modules/([^/]+)/#', str_replace('\\', '/', $dir), $m)) {
                continue;
            }
            $module = $m[1];

            // Only seed modules that are enabled. Module tables are created when
            // the module is activated/migrated; seeding an inactive module used
            // to fail with "table doesn't exist" (and recorded partial data from
            // modules that did not need their own tables yet).
            if (empty($enabledModules[$module])) {
                continue;
            }

            foreach (glob($dir.'/*.php') ?: [] as $file) {
                $class = 'Modules\\'.$module.'\\Database\\Seeders\\FromMigrations\\'.basename($file, '.php');
                $targets[$class] = $file;
            }
        }

        // core namespaces (Database\...) sort before module ones (Modules\...)
        ksort($targets);

        return $targets;
    }

    /**
     * @return array<string,bool>
     */
    private function enabledModules(): array
    {
        $path = base_path('modules_statuses.json');

        if (! is_file($path)) {
            return [];
        }

        $contents = @file_get_contents($path);
        if (! is_string($contents) || trim($contents) === '') {
            return [];
        }

        $decoded = json_decode($contents, true);

        return is_array($decoded) ? array_map('boolval', $decoded) : [];
    }
}
