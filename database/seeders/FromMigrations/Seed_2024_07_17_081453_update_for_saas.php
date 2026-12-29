<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use App\Models\SmGeneralSettings;
use App\Models\SmNotificationSetting;
use Illuminate\Support\Facades\Schema;
use Modules\RolePermission\Entities\Permission;

class Seed_2024_07_17_081453_update_for_saas extends Seeder
{
    public function run(): void
    {
        $generalSettings = SmGeneralSettings::first();

        if ($generalSettings) {
                    $generalSettings->software_version = '8.2.3';
                    $generalSettings->update();
                }

        $permissions = Permission::whereIn('route', ['pagebuilder.footer', 'pagebuilder.header'])->get();

        foreach ($permissions as $permission) {
                    $needsUpdate = false;
        
                    if ($permission->status === 0) {
                        $permission->status = 1;
                        $needsUpdate = true;
                    }
        
                    if ($permission->menu_status === 0) {
                        $permission->menu_status = 1;
                        $needsUpdate = true;
                    }
        
                    if ($needsUpdate) {
                        $permission->save();
                    }
                }

    }
}
