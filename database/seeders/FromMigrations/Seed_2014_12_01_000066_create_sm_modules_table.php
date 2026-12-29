<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Seed_2014_12_01_000066_create_sm_modules_table extends Seeder
{
    public function run(): void
    {
            
            
                    $modules = ['Dashboard', 'Admin Section', 'Student Information', 'Teacher', 'Fees Collection', 'Accounts', 'Human resource', 'Leave Application', 'Examination', 'Academics', 'HomeWork', 'Communicate', 'Library', 'Inventory', 'Transport', 'Dormitory', 'Reports', 'System Settings', 'Common', 'Lesson'];
            
                    $count = 0;
                    foreach ($modules as $module) {
                        DB::table('sm_modules')->insert([
                            [
                                'name' => $module,
                                'order' => $count++,
                                'created_at' => date('Y-m-d h:i:s'),
                            ],
                        ]);
                    }
    }
}
