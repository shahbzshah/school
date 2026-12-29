<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class DemoSeedCommand extends Command
{
    protected $signature = 'demo:seed';

    protected $description = 'Seed demo data in the background (installer "with demo data").';

    public function handle(): int
    {
        @set_time_limit(0);
        @ini_set('max_execution_time', '0');

        Storage::put('.demo_seed_status', 'running');
        Storage::put('.demo_seed_pid', (string) getmypid());
        Storage::delete('.demo_seed_error');

        try {
            Artisan::call('db:seed', ['--force' => true]);
            Storage::put('.demo_seed_status', 'done');
            Storage::delete('.demo_seed_pid');

            $this->info('Demo data seeded.');

            return self::SUCCESS;
        } catch (Throwable $e) {
            Storage::delete('.demo_seed_pid');
            Storage::put('.demo_seed_status', 'failed');
            Storage::put('.demo_seed_error', $e->getMessage());
            Log::error('Demo seeding failed: '.$e->getMessage());

            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }
}
