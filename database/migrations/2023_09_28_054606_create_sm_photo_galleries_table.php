<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('sm_photo_galleries')) {
            Schema::create('sm_photo_galleries', function (Blueprint $blueprint): void {
                $blueprint->id();
                $blueprint->integer('parent_id')->nullable();
                $blueprint->string('name')->nullable();
                $blueprint->text('description')->nullable();
                $blueprint->string('feature_image')->nullable();
                $blueprint->string('gallery_image')->nullable();
                $blueprint->boolean('is_publish')->default(true);
                $blueprint->integer('position')->default(0);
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
        Schema::dropIfExists('sm_photo_galleries');
    }
};
