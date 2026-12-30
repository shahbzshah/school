<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Seed_2023_09_29_052332_create_sm_video_galleries_table extends Seeder
{
    public function run(): void
    {
            
            
                    DB::table('sm_video_galleries')->insert([
                        [
                            'name' => 'Science Fair',
                            'description' => 'A showcase of student experiments and scientific discoveries',
                            'video_link' => 'https://www.youtube.com/watch?v=4zR-uaZjZ2U',
                            'position' => 1,
                        ],
                        [
                            'name' => 'Cultural Carnival',
                            'description' => 'A lively celebration of diverse traditions, arts, and festivities.',
                            'video_link' => 'https://www.youtube.com/watch?v=k61cLi1_Zd0&ab_channel=Megah School',
                            'position' => 2,
                        ],
                        [
                            'name' => 'Student Leadership Summit',
                            'description' => 'Empowering future leaders through collaboration and inspiration.',
                            'video_link' => 'https://www.youtube.com/watch?v=4zR-uaZjZ2U&ab_channel=Megah School',
                            'position' => 3,
                        ],
                    ]);
    }
}
