<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateSmSocialMediaIconsTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('sm_social_media_icons')) {
            Schema::create('sm_social_media_icons', function (Blueprint $blueprint): void {
                $blueprint->bigIncrements('id');
                $blueprint->string('url')->nullable();
                $blueprint->string('icon')->nullable();
                $blueprint->tinyInteger('status')->default(0)->comment('1 active, 0 inactive');
                $blueprint->timestamps();
    
                $blueprint->integer('created_by')->nullable()->default(1)->unsigned();
    
                $blueprint->integer('updated_by')->nullable()->default(1)->unsigned();
    
                $blueprint->integer('school_id')->nullable()->default(1)->unsigned();
                $blueprint->foreign('school_id')->references('id')->on('sm_schools')->onDelete('cascade');
    
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sm_social_media_icons');
    }
}
