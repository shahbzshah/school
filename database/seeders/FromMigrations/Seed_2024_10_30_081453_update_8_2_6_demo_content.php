<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use App\Models\SmGeneralSettings;
use Illuminate\Support\Facades\Schema;
use Modules\RolePermission\Entities\Permission;

class Seed_2024_10_30_081453_update_8_2_6_demo_content extends Seeder
{
    public function run(): void
    {
        $generalSettings = SmGeneralSettings::first();

        if ($generalSettings) {
                    $generalSettings->software_version = '8.2.6';
                    $generalSettings->update();
                }

        Permission::where('route', 'accounts-report')->where('sidebar_menu', 'accounts_report')->update([
                    'parent_route' => null,
                ]);

    }
}
