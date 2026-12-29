<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Seed_2014_12_01_000004_create_sm_base_groups_table extends Seeder
{
    public function run(): void
    {
            
            
                    DB::table('sm_base_groups')->insert([
                        [
                            'name' => 'Gender',
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
                        [
                            'name' => 'Religion',
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
                        [
                            'name' => 'Blood Group',
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
                    ]);
    }
}
