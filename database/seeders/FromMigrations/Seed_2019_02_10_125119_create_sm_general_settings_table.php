<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Seed_2019_02_10_125119_create_sm_general_settings_table extends Seeder
{
    public function run(): void
    {
            
            
                    DB::table('sm_general_settings')->insert([
                        [
                            'copyright_text' => 'Copyright © '.date('Y').' All rights reserved | This application is made with by Megah School',
                            'logo' => 'public/uploads/settings/logo.png',
                            'favicon' => 'public/uploads/settings/favicon.png',
                            'phone' => '+96897002784',
                            'school_code' => '12345678',
                            'email' => 'info@megahschool.com',
                            'address' => 'Al Khuwair, Muscat, Oman',
                            'currency' => 'USD',
                            'currency_symbol' => '$',
                            'school_name' => 'Megah School',
                            'site_title' => 'Megah School software',
                            'session_id' => 1,
                            'week_start_id' => 3,
                            'time_zone_id' => 51,
                            'software_version' => '9.6.0',
                            'system_activated_date' => date('Y-m-d'),
                            'last_update' => date('Y-m-d'),
                            'system_domain' => url('/'),
                            'email_driver' => 'php',
                            'income_head_id' => 1,
                            'academic_id' => 1,
                        ],
                    ]);
    }
}
