<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('speech_sliders')) {
            Schema::create('speech_sliders', function (Blueprint $blueprint): void {
                $blueprint->id();
                $blueprint->string('name')->nullable();
                $blueprint->string('designation')->nullable();
                $blueprint->string('title')->nullable();
                $blueprint->text('speech')->nullable();
                $blueprint->string('image')->nullable();
                $blueprint->integer('school_id')->nullable()->default(1)->unsigned();
                $blueprint->foreign('school_id')->references('id')->on('sm_schools')->onDelete('cascade');
                $blueprint->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('speech_sliders');
    }
};
