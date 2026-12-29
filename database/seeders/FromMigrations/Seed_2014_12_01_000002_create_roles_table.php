<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Seed_2014_12_01_000002_create_roles_table extends Seeder
{
    public function run(): void
    {
            
            
                    if (DB::table('roles')->count() === 0) {
                    DB::table('roles')->insert([
                        [
                            'name' => 'Super admin',    //      1
                            'type' => 'System',
                            'school_id' => 1,
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
                        [
                            'name' => 'Student',    //      2
                            'type' => 'System',
                            'school_id' => 1,
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
                        [
                            'name' => 'Parents',    //      3
                            'type' => 'System',
                            'school_id' => 1,
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
                        [
                            'name' => 'Teacher',    //      4
                            'type' => 'System',
                            'school_id' => 1,
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
                        [
                            'name' => 'Admin',    //      5
                            'type' => 'System',
                            'school_id' => 1,
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
                        [
                            'name' => 'Accountant',    //      6
                            'type' => 'System',
                            'school_id' => 1,
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
                        [
                            'name' => 'Receptionist',    //      7
                            'type' => 'System',
                            'school_id' => 1,
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
                        [
                            'name' => 'Librarian',    //      8
                            'type' => 'System',
                            'school_id' => 1,
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
                        [
                            'name' => 'Driver',    //      9
                            'type' => 'System',
                            'school_id' => 1,
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
            
                    ]);
                    }
    }
}
