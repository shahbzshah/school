<?php

namespace Modules\MenuManage\Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Seed_2023_03_21_103045_create_permission_sections_table extends Seeder
{
    public function run(): void
    {
            
            
                    DB::table('permission_sections')->insert([
                        'id' => 1,
                        'name' => '',
                        'position' => 1,
                    ]);
    }
}
