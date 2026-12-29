<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use App\Models\MaintenanceSetting;
use Illuminate\Support\Facades\Schema;

class Seed_2023_05_24_081000_create_maintenance_settings_table extends Seeder
{
    public function run(): void
    {
            
            
                    $maintenanceSetting = new MaintenanceSetting();
                    $maintenanceSetting->save();
    }
}
