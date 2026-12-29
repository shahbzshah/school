<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Seed_2014_12_01_000005_create_sm_base_setups_table extends Seeder
{
    public function run(): void
    {
            
            
                    DB::table('sm_base_setups')->insert([
                        [
                            'base_group_id' => 1,
                            'base_setup_name' => 'Male',
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
                        [
                            'base_group_id' => 1,
                            'base_setup_name' => 'Female',
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
                        [
                            'base_group_id' => 1,
                            'base_setup_name' => 'Others',
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
            
                        [
                            'base_group_id' => 2,
                            'base_setup_name' => 'Islam',
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
                        [
                            'base_group_id' => 2,
                            'base_setup_name' => 'Hinduism',
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
                        [
                            'base_group_id' => 2,
                            'base_setup_name' => 'Sikhism',
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
                        [
                            'base_group_id' => 2,
                            'base_setup_name' => 'Buddhism',
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
                        [
                            'base_group_id' => 2,
                            'base_setup_name' => 'Protestantism',
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
            
                        [
                            'base_group_id' => 3,
                            'base_setup_name' => 'A+',
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
                        [
                            'base_group_id' => 3,
                            'base_setup_name' => 'O+',
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
                        [
                            'base_group_id' => 3,
                            'base_setup_name' => 'B+',
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
                        [
                            'base_group_id' => 3,
                            'base_setup_name' => 'AB+',
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
                        [
                            'base_group_id' => 3,
                            'base_setup_name' => 'A-',
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
                        [
                            'base_group_id' => 3,
                            'base_setup_name' => 'O-',
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
                        [
                            'base_group_id' => 3,
                            'base_setup_name' => 'B-',
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
                        [
                            'base_group_id' => 3,
                            'base_setup_name' => 'AB-',
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
                    ]);
    }
}
