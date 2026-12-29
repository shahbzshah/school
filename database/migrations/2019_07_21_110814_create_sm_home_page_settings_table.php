<?php

use App\Models\SmHomePageSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSmHomePageSettingsTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('sm_home_page_settings')) {
            Schema::create('sm_home_page_settings', function (Blueprint $blueprint): void {
                $blueprint->increments('id');
                $blueprint->string('title', 255)->nullable();
                $blueprint->string('long_title', 255)->nullable();
                $blueprint->text('short_description')->nullable();
                $blueprint->string('link_label', 255)->nullable();
                $blueprint->string('link_url', 255)->nullable();
                $blueprint->string('image', 255)->nullable();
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
        Schema::dropIfExists('sm_home_page_settings');
    }
}
