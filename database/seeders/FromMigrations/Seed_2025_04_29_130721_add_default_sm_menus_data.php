<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Seed_2025_04_29_130721_add_default_sm_menus_data extends Seeder
{
    public function run(): void
    {
        if (Schema::hasTable('sm_menus')) {
                    $menuFile = base_path('Modules/MenuManage/Resources/var/menus.sql');
                    if (file_exists($menuFile)) {
                        DB::table('sm_menus')->truncate();
                        if (DB::getDriverName() === 'mysql') {
                            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
                            DB::unprepared(file_get_contents($menuFile));
                            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
                        }
                    }
                }

        if (Schema::hasTable('default_menus')) {
                    $defaultMenuFile = base_path('Modules/MenuManage/Resources/var/default_menus.sql');
                    if (file_exists($defaultMenuFile)) {
                        DB::table('default_menus')->truncate();
                        if (DB::getDriverName() === 'mysql') {
                            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
                            DB::unprepared(file_get_contents($defaultMenuFile));
                            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
                        }
                    }
                }

    }
}
