<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Seed_2014_12_01_000027_create_sm_human_departments_table extends Seeder
{
    public function run(): void
    {
            
            
                    DB::table('sm_human_departments')->insert([
                        [
                            'name' => 'Admin',
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
                    ]);
    }
}
