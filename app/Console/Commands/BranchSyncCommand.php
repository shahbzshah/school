<?php

namespace App\Console\Commands;

use App\Support\BranchSchema;
use Illuminate\Console\Command;

/**
 * branch:sync — guarantee every table carries branch_id.
 *
 * No migration: safe to run any time, idempotent, honours the exception list in
 * config('branch.except_tables'). Also invoked automatically when the Branch
 * module is enabled.
 */
class BranchSyncCommand extends Command
{
    protected $signature = 'branch:sync {--dry-run : List tables missing branch_id without changing anything}';

    protected $description = 'Ensure every table has a branch_id column (skips the configured exception list).';

    public function handle(): int
    {
        if ($this->option('dry-run')) {
            $missing = BranchSchema::missingTables();

            $this->info(count($missing).' table(s) missing branch_id.');
            foreach (array_slice($missing, 0, 100) as $table) {
                $this->line(' - '.$table);
            }
            if (count($missing) > 100) {
                $this->line('   ... and '.(count($missing) - 100).' more');
            }

            return self::SUCCESS;
        }

        $missing = BranchSchema::missingTables();

        if ($missing === []) {
            $this->info('All tables already have branch_id.');

            return self::SUCCESS;
        }

        $this->info('Adding branch_id to '.count($missing).' table(s)...');

        $result = BranchSchema::sync();

        $this->info('Added branch_id to '.count($result['added']).' table(s).');

        $backfill = \App\Support\BranchBackfill::run();
        $this->info('Backfilled '.$backfill['updated'].' row(s) across '.$backfill['tables'].' table(s).');

        if ($result['failed'] !== []) {
            foreach ($result['failed'] as $failure) {
                $this->error($failure);
            }

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
