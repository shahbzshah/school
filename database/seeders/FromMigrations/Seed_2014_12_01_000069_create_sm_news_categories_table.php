<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Seed_2014_12_01_000069_create_sm_news_categories_table extends Seeder
{
    public function run(): void
    {
            
            
                    DB::table('sm_news_categories')->insert([
                        [
                            'category_name' => 'International',    //      1
                            'school_id' => '1',
                            'type' => 'news',
                        ],
                        [
                            'category_name' => 'Our history',   //      3
                            'school_id' => '1',
                            'type' => 'history',
                        ],
                        [
                            'category_name' => 'Our mission and vision',   //      3
                            'school_id' => '1',
                            'type' => 'mission',
                        ],
                        [
                            'category_name' => 'National',   //      2
                            'school_id' => '1',
                            'type' => 'news',
            
                        ],
                        [
                            'category_name' => 'Sports',   //      3
                            'school_id' => '1',
                            'type' => 'news',
                        ],
                    ]);
    }
}
