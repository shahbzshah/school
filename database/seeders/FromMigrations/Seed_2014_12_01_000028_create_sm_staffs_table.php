<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Seed_2014_12_01_000028_create_sm_staffs_table extends Seeder
{
    public function run(): void
    {
        if (Schema::hasTable('infix_roles') && ! DB::table('infix_roles')->where('id', 1)->exists()) {
            DB::table('infix_roles')->insert([
                'id' => 1,
                'name' => 'Super admin',
                'type' => 'System',
                'active_status' => 1,
                'is_saas' => 0,
                'school_id' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('sm_staffs')->insert([
            [
                'staff_no' => '1',
                'first_name' => 'Super',
                'last_name' => 'Admin',
                'full_name' => 'Super Admin',
                'email' => 'admin@megahschool.com',
                'role_id' => 1,
                'school_id' => 1,
                'created_at' => date('Y-m-d h:i:s'),
            ],
        ]);
    }
}
