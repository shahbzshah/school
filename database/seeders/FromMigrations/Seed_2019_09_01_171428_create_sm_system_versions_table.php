<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use App\Models\SmSystemVersion;
use Illuminate\Support\Facades\Schema;

class Seed_2019_09_01_171428_create_sm_system_versions_table extends Seeder
{
    public function run(): void
    {
            
            
                    $smSystemVersion = new SmSystemVersion();
                    $smSystemVersion->version_name = '3.2';
                    $smSystemVersion->title = 'Upgrade System Integration';
                    $smSystemVersion->features = 'features 1, features 2';
                    $smSystemVersion->save();
    }
}
