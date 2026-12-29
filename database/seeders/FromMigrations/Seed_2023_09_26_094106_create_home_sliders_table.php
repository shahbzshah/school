<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Seed_2023_09_26_094106_create_home_sliders_table extends Seeder
{
    public function run(): void
    {
            
            
                    DB::table('home_sliders')->insert([
                        [
                            'image' => 'public/uploads/theme/edulia/home_slider/banner1.jpeg',
                            'link' => 'home',
                        ],
                        [
                            'image' => 'public/uploads/theme/edulia/home_slider/banner2.jpeg',
                            'link' => 'home',
                        ],
                        [
                            'image' => 'public/uploads/theme/edulia/home_slider/banner3.jpeg',
                            'link' => 'home',
                        ],
                    ]);
    }
}
