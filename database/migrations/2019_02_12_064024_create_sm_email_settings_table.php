<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateSmEmailSettingsTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('sm_email_settings')) {
            Schema::create('sm_email_settings', function (Blueprint $blueprint): void {
                $blueprint->increments('id');
                $blueprint->string('email_engine_type')->nullable();
                $blueprint->string('from_name')->nullable();
                $blueprint->string('from_email')->nullable();
    
                $blueprint->string('mail_driver')->nullable();
                $blueprint->string('mail_host')->nullable();
                $blueprint->string('mail_port')->nullable();
                $blueprint->string('mail_username')->nullable();
                $blueprint->string('mail_password')->nullable();
                $blueprint->string('mail_encryption')->nullable();
    
                $blueprint->integer('school_id')->nullable()->default(1)->unsigned();
                $blueprint->foreign('school_id')->references('id')->on('sm_schools')->onDelete('cascade');
    
                $blueprint->integer('academic_id')->nullable()->unsigned();
                $blueprint->foreign('academic_id')->references('id')->on('sm_academic_years')->onDelete('cascade');
    
                $blueprint->tinyInteger('active_status')->default(1);
    
                $blueprint->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sm_email_settings');
    }
}
