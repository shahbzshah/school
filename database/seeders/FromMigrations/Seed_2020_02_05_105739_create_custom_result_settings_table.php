<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use App\Models\CustomResultSetting;
use Illuminate\Support\Facades\Schema;
use Modules\RolePermission\Entities\InfixModuleInfo;

class Seed_2020_02_05_105739_create_custom_result_settings_table extends Seeder
{
    public function run(): void
    {
            
            
                    $store = new CustomResultSetting();
                    $store->merit_list_setting = 'total_mark';
                    $store->print_status = 'image';
                    $store->save();
                    $store = CustomResultSetting::first();
                    if (! $store) {
                        $store = new CustomResultSetting();
                        $store->merit_list_setting = 'total_mark';
                        $store->print_status = 'image';
                    }
            
                    $store->profile_image = 'image';
                    $store->header_background = 'header';
                    $store->body_background = 'body';
                    $store->save();
            
                    // $permission = InfixModuleInfo::find(5000);
                    // if (! $permission) {
                    //     $permission = new InfixModuleInfo();
                    //     $permission->id = 5000;
                    //     $permission->module_id = 9;
                    //     $permission->parent_id = 870;
                    //     $permission->type = '2';
                    //     $permission->is_saas = 0;
                    //     $permission->name = 'Position Setup';
                    //     $permission->route = 'exam-report-position';
                    //     $permission->lang_name = 'position_setup';
                    //     $permission->active_status = 1;
                    //     $permission->created_by = 1;
                    //     $permission->updated_by = 1;
                    //     $permission->school_id = 1;
                    //     $permission->save();
                    // }
    }
}
