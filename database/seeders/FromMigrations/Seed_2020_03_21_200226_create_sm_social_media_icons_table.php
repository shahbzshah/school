<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Seed_2020_03_21_200226_create_sm_social_media_icons_table extends Seeder
{
    public function run(): void
    {
            
            
                    DB::table('sm_social_media_icons')->insert([
                        [
                            'url' => 'https://www.facebook.com/Spondonit',
                            'icon' => 'fa fa-facebook',
                            'status' => 1,
                        ],
                        [
                            'url' => 'https://www.facebook.com/Spondonit',
                            'icon' => 'fa fa-twitter',
                            'status' => 1,
                        ],
                        [
                            'url' => 'https://www.facebook.com/Spondonit',
                            'icon' => 'fa fa-dribbble',
                            'status' => 1,
                        ],
                        [
                            'url' => 'https://www.facebook.com/Spondonit',
                            'icon' => 'fa fa-linkedin',
                            'status' => 1,
                        ],
                    ]);
    }
}
