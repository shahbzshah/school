<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Seed_2014_11_01_000001_create_sm_schools_table extends Seeder
{
    public function run(): void
    {
        // The default school is created by the create_sm_schools migration so
        // that FK-dependent migrations can run. Only insert when missing.
        if (Schema::hasTable('sm_schools') && DB::table('sm_schools')->exists()) {
            return;
        }

                    DB::table('sm_schools')->insert([
                        [
                            'school_name' => 'Megah School',
                            'created_by' => 1,
                            'updated_by' => 1,
                            'active_status' => 1,
                            'is_enabled' => 'yes',
                            'email' => 'admin@megahschool.com',
                            'starting_date' => date('Y-m-d'),
                        ],
                    ]);
    }
}
