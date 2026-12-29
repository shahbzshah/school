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
        if (! Schema::hasTable('sm_form_downloads')) {
            Schema::create('sm_form_downloads', function (Blueprint $blueprint): void {
                $blueprint->id();
                $blueprint->string('title')->nullable();
                $blueprint->string('short_description', 200)->nullable();
                $blueprint->date('publish_date')->nullable();
                $blueprint->string('link')->nullable();
                $blueprint->string('file')->nullable();
                $blueprint->tinyInteger('show_public')->default(1);
                $blueprint->timestamps();
    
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
        Schema::dropIfExists('sm_form_downloads');
    }
};
