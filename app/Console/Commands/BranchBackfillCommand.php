<?php

namespace App\Console\Commands;

use App\Support\BranchBackfill;
use Illuminate\Console\Command;

class BranchBackfillCommand extends Command
{
    protected $signature = 'branch:backfill';

    protected $description = 'Fill NULL/0 branch_id rows with the school default branch id.';

    public function handle(): int
    {
        $this->info('Backfilling branch_id values...');

        $result = BranchBackfill::run(function (string $table, array $stats): void {
            $this->line(' - '.$table.' (updated so far: '.$stats['updated'].')');
        });

        $this->info('Tables scanned: '.$result['tables'].'. Rows updated: '.$result['updated'].'.');

        return self::SUCCESS;
    }
}
