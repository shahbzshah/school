<?php

use App\Models\SmNotificationSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSmNotificationSettingsTable extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sm_notification_settings')) {
            Schema::create('sm_notification_settings', function (Blueprint $blueprint): void {
                $blueprint->id();
                $blueprint->string('event')->nullable();
                $blueprint->string('destination')->nullable()->comment('E=email, S=SMS, W=web, A=app');
                $blueprint->string('recipient')->nullable();
                $blueprint->string('subject')->nullable();
                $blueprint->longText('template')->nullable();
                $blueprint->integer('school_id')->nullable()->default(1)->unsigned();
                $blueprint->foreign('school_id')->references('id')->on('sm_schools')->onDelete('cascade');
                $blueprint->string('shortcode')->nullable();
                $blueprint->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sm_notification_settings');
    }
}
