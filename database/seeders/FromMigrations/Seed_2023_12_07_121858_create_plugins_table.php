<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use App\Models\Plugin;
use Illuminate\Support\Facades\Schema;

class Seed_2023_12_07_121858_create_plugins_table extends Seeder
{
    public function run(): void
    {
            
            
                    $defaults = ['tawk', 'messenger'];
                    foreach ($defaults as $default) {
                        $plugin = new Plugin();
                        $plugin->name = $default;
                        $plugin->school_id = 1;
                        $plugin->save();
                    }
    }
}
