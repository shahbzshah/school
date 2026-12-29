<?php

use App\Models\SmsTemplate;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateBehaviourRecordSettingsTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('behaviour_record_settings')) {
            Schema::create('behaviour_record_settings', function (Blueprint $blueprint): void {
                $blueprint->id();
                $blueprint->integer('student_comment')->nullable();
                $blueprint->integer('parent_comment')->nullable();
                $blueprint->integer('student_view')->nullable();
                $blueprint->integer('parent_view')->nullable();
    
                $blueprint->integer('school_id')->default(1)->unsigned();
    
                $blueprint->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('behaviour_record_settings');
    }
}
