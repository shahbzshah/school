<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Seed_2026_06_22_000001_ensure_storage_fields_on_sm_backups_table extends Seeder
{
    public function run(): void
    {
        DB::table('sm_backups')
                    ->whereNull('storage_type')
                    ->update(['storage_type' => 'local']);

    }
}
