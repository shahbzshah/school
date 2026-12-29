<?php

use App\Models\SmCalendarSetting;
use App\Models\SmSchool;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sm_calendar_settings')) {
            Schema::create('sm_calendar_settings', function (Blueprint $blueprint): void {
                $blueprint->id();
                $blueprint->string('menu_name');
                $blueprint->tinyInteger('status')->default(0);
                $blueprint->string('font_color');
                $blueprint->string('bg_color');
    
                $blueprint->integer('school_id')->nullable()->default(1)->unsigned();
                $blueprint->foreign('school_id')->references('id')->on('sm_schools')->onDelete('cascade');
                $blueprint->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sm_calendar_settings');
    }
};
