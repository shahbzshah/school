<?php

use App\Models\InfixModuleManager;
use App\Models\SmGeneralSettings;
use App\Models\SmNotificationSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\RolePermission\Entities\Permission;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('sm_general_settings', 'is_custom_saas')) {
            Schema::table('sm_general_settings', function (Blueprint $blueprint): void {
                $blueprint->integer('is_custom_saas')->default(0);
            });
        }
        Schema::table('sm_notification_settings', function (Blueprint $blueprint): void {
            if (Schema::hasColumn('sm_notification_settings', 'shortcode')) {
                $blueprint->text('shortcode')->change();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
