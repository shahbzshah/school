<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Seed_2019_04_30_181622_create_continents_table extends Seeder
{
    public function run(): void
    {
            
            
                    DB::statement("INSERT INTO continents (code, name) VALUES
                        ('AF', 'Africa'),
                        ('AN', 'Antarctica'),
                        ('AS', 'Asia'),
                        ('EU', 'Europe'),
                        ('NA', 'North America'),
                        ('OC', 'Oceania'),
                        ('SA', 'South America')");
    }
}
