<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * migrate:safe — run pending migrations one-by-one.
 *
 * Unlike `php artisan migrate`, a failing migration does NOT stop the run:
 * the error is logged/printed, the migration is recorded as executed, and the
 * runner continues with the next one.
 */
class MigrateSafeCommand extends Command
{
    protected $signature = 'migrate:safe
        {--fresh : Wipe all tables first (like migrate:fresh)}
        {--force : Force in production}';

    protected $description = 'Run migrations individually, skip + log failures, and continue.';

    public function handle(): int
    {
        $fresh = (bool) $this->option('fresh');

        if ($fresh) {
            Artisan::call('db:wipe', ['--force' => true]);
            $this->warn('Database wiped.');
        }

        $migrator = app('migrator');

        if (! $migrator->repositoryExists()) {
            $migrator->getRepository()->createRepository();
        }

        $files = $migrator->getMigrationFiles($this->migrationPaths($migrator));

        $pending = $fresh
            ? array_keys($files)
            : array_values(array_diff(array_keys($files), $migrator->getRepository()->getRan()));

        if ($pending === []) {
            $this->info('Nothing to migrate.');

            return self::SUCCESS;
        }

        $ok = 0;
        $skipped = 0;
        $skippedList = [];

        foreach ($pending as $name) {
            $path = $files[$name] ?? null;
            if (! $path) {
                continue;
            }

            $rel = str_replace(base_path().DIRECTORY_SEPARATOR, '', $path);

            try {
                Artisan::call('migrate', [
                    '--path' => $rel,
                    '--force' => true,
                ]);

                $ok++;
                $this->line("  migrated: {$name}");
            } catch (Throwable $e) {
                $skipped++;
                $skippedList[] = $name.' — '.$e->getMessage();

                Log::error('migrate:safe skipped '.$name.': '.$e->getMessage());
                $this->error("  skipped: {$name} — ".$e->getMessage());

                // Record so the broken migration does not block future runs.
                try {
                    if (! $migrator->repositoryExists()) {
                        $migrator->getRepository()->createRepository();
                    }
                    $migrator->getRepository()->log($name, $migrator->getNextBatchNumber());
                } catch (Throwable $ignore) {
                    // ignore
                }
            }
        }

        if ($skippedList !== []) {
            $log = storage_path('logs/migrate_safe_skipped.log');
            file_put_contents($log, '['.now()."]\n".implode("\n", $skippedList)."\n\n", FILE_APPEND);
            $this->warn('Skipped migrations written to storage/logs/migrate_safe_skipped.log');
        }

        $this->info("migrate:safe done — migrated={$ok} skipped={$skipped}");

        return self::SUCCESS;
    }

    /**
     * Same paths the framework `migrate` command uses: registered module paths
     * PLUS the default database/migrations directory (which migrator->paths()
     * does not include on its own).
     *
     * @return string[]
     */
    private function migrationPaths($migrator): array
    {
        return array_values(array_unique(array_merge(
            $migrator->paths(),
            [database_path('migrations')],
        )));
    }
}
