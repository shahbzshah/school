<?php

use App\Models\CustomResultSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\RolePermission\Entities\InfixModuleInfo;

class CreateCustomResultSettingsTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('custom_result_settings')) {
            Schema::create('custom_result_settings', function (Blueprint $blueprint): void {
                $blueprint->increments('id');
                $blueprint->integer('exam_type_id')->nullable();
                $blueprint->float('exam_percentage')->nullable();
                $blueprint->string('merit_list_setting')->nullable();
    
                $blueprint->string('print_status')->nullable();
                $blueprint->string('profile_image')->nullable();
                $blueprint->string('header_background')->nullable();
                $blueprint->string('body_background')->nullable();
    
                $blueprint->integer('academic_year')->nullable();
                $blueprint->integer('school_id')->nullable()->default(1)->unsigned();
                $blueprint->foreign('school_id')->references('id')->on('sm_schools')->onDelete('cascade');
                $blueprint->integer('academic_id')->nullable()->unsigned();
                $blueprint->foreign('academic_id')->references('id')->on('sm_academic_years')->onDelete('cascade');
                $blueprint->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('custom_result_settings');
    }
}
