<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Seed_2019_02_12_064024_create_sm_email_settings_table extends Seeder
{
    public function run(): void
    {
            
                    DB::table('sm_email_settings')->insert([
                        [
                            'email_engine_type' => 'smtp',
                            'from_name' => 'System Admin',
                            'from_email' => 'info@megahschool.com',
                            'mail_driver' => 'smtp',
                            'mail_host' => 'smtp.gmail.com',
                            'mail_port' => '587',
                            'mail_username' => 'info@megahschool.com',
                            'mail_password' => '123456',
                            'mail_encryption' => 'tls',
                            'active_status' => '0',
                            'academic_id' => 1,
                        ],
                    ]);
            
                    DB::table('sm_email_settings')->insert([
                        [
                            'email_engine_type' => 'php',
                            'from_name' => 'System Admin',
                            'from_email' => 'info@megahschool.com',
                            'mail_driver' => 'php',
                            'mail_host' => '',
                            'mail_port' => '',
                            'mail_username' => '',
                            'mail_password' => '',
                            'mail_encryption' => '',
                            'active_status' => '1',
                            'academic_id' => 1,
                        ],
                    ]);
    }
}
