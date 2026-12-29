<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use App\Models\SmGeneralSettings;
use Illuminate\Support\Facades\Schema;
use Modules\RolePermission\Entities\Permission;

class Seed_2025_04_29_130722_update_v9_0_0_demo_content extends Seeder
{
    public function run(): void
    {
        $generalSettings = SmGeneralSettings::first();

        if ($generalSettings) {
                    $generalSettings->software_version = '9.0.0';
                    $generalSettings->update();
                }

        Permission::where('route', 'accounts-report')->where('sidebar_menu', 'accounts_report')->update([
                    'parent_route' => null,
                ]);

    }
}
