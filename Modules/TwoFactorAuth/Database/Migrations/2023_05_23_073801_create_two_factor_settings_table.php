<?php

use App\Models\SmSchool;
use App\Models\SmsTemplate;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\TwoFactorAuth\Entities\TwoFactorSetting;

class CreateTwoFactorSettingsTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {

        if (! Schema::hasTable('two_factor_settings')) {
            Schema::create('two_factor_settings', function (Blueprint $blueprint): void {
                $blueprint->id();
                $blueprint->boolean('via_sms')->default(0);
                $blueprint->boolean('via_email')->default(1);
                $blueprint->tinyInteger('for_student')->default(2);
                $blueprint->tinyInteger('for_parent')->default(3);
                $blueprint->tinyInteger('for_teacher')->default(4);
                $blueprint->tinyInteger('for_staff')->default(6);
                $blueprint->tinyInteger('for_admin')->default(1);
                $blueprint->float('expired_time')->default(300);
                $blueprint->integer('school_id')->default(1)->unsigned();
                $blueprint->foreign('school_id')->references('id')->on('sm_schools')->onDelete('cascade');
                $blueprint->timestamps();
            });
        }


        Schema::table('sm_general_settings', function (Blueprint $blueprint): void {
            if (! Schema::hasColumn('sm_general_settings', 'two_factor')) {
                $blueprint->boolean('two_factor')->nullable()->default(0);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('two_factor_settings');
    }
}
