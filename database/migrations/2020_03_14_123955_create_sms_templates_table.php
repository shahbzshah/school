<?php

use App\Models\SmSchool;
use App\Models\SmsTemplate;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSmsTemplatesTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('sms_templates')) {
            Schema::create('sms_templates', function (Blueprint $blueprint): void {
                $blueprint->id();
                $blueprint->string('type')->comment('email, sms');
                $blueprint->text('purpose')->nullable();
                $blueprint->text('subject');
                $blueprint->longText('body');
                $blueprint->string('module')->nullable();
                $blueprint->text('variable')->nullable();
                $blueprint->integer('status')->default(1)->comment('Enable & Disable');
                $blueprint->integer('school_id')->nullable()->default(1)->unsigned();
                $blueprint->foreign('school_id')->references('id')->on('sm_schools')->onDelete('cascade');
                $blueprint->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sms_templates');
    }
}
