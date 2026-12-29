<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Seed_2019_07_18_141858_create_sm_background_settings_table extends Seeder
{
    public function run(): void
    {
            
            
                    DB::table('sm_background_settings')->insert([
                        [
                            'id' => 1,
                            'title' => 'Dashboard Background',
                            'type' => 'image',
                            'image' => 'public/backEnd/img/body-bg.jpg',
                            'color' => '',
                            'is_default' => 1,
            
                        ],
            
                        [
                            'id' => 2,
                            'title' => 'Login Background',
                            'type' => 'image',
                            'image' => 'public/backEnd/img/login-bg.jpg',
                            'color' => '',
                            'is_default' => 0,
            
                        ],
            
                    ]);
    }
}
