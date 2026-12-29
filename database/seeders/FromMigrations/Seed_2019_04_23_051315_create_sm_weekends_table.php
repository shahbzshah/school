<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Seed_2019_04_23_051315_create_sm_weekends_table extends Seeder
{
    public function run(): void
    {
            
            
                    DB::table('sm_weekends')->insert([
                        [
                            'name' => 'Saturday',
                            'order' => 1,
                            'is_weekend' => 0,
                            'created_at' => date('Y-m-d H:i:s'),
                            'updated_at' => date('Y-m-d H:i:s'),
                        ],
                        [
                            'name' => 'Sunday',
                            'order' => 2,
                            'is_weekend' => 0,
                            'created_at' => date('Y-m-d H:i:s'),
                            'updated_at' => date('Y-m-d H:i:s'),
                        ],
                        [
                            'name' => 'Monday',
                            'order' => 3,
                            'is_weekend' => 0,
                            'created_at' => date('Y-m-d H:i:s'),
                            'updated_at' => date('Y-m-d H:i:s'),
                        ],
                        [
                            'name' => 'Tuesday',
                            'order' => 4,
                            'is_weekend' => 0,
                            'created_at' => date('Y-m-d H:i:s'),
                            'updated_at' => date('Y-m-d H:i:s'),
                        ],
                        [
                            'name' => 'Wednesday',
                            'order' => 5,
                            'is_weekend' => 0,
                            'created_at' => date('Y-m-d H:i:s'),
                            'updated_at' => date('Y-m-d H:i:s'),
                        ],
                        [
                            'name' => 'Thursday',
                            'order' => 6,
                            'is_weekend' => 0,
                            'created_at' => date('Y-m-d H:i:s'),
                            'updated_at' => date('Y-m-d H:i:s'),
                        ],
                        [
                            'name' => 'Friday',
                            'order' => 7,
                            'is_weekend' => 1,
                            'created_at' => date('Y-m-d H:i:s'),
                            'updated_at' => date('Y-m-d H:i:s'),
                        ],
                    ]);
    }
}
