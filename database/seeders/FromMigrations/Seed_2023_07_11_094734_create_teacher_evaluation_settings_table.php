<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Seed_2023_07_11_094734_create_teacher_evaluation_settings_table extends Seeder
{
    public function run(): void
    {
            
            
                    DB::table('teacher_evaluation_settings')->insert([
                        [
                            'is_enable' => 0,
                        ],
                    ]);
    }
}
