<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSmHeaderMenuManagersTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('sm_header_menu_managers')) {
            Schema::create('sm_header_menu_managers', function (Blueprint $blueprint): void {
                $blueprint->id();
                $blueprint->string('type');
                $blueprint->unsignedBigInteger('element_id')->nullable();
                $blueprint->string('title')->nullable();
                $blueprint->string('link')->nullable();
                $blueprint->unsignedBigInteger('parent_id')->nullable();
                $blueprint->unsignedInteger('position')->default(0);
                $blueprint->boolean('show')->default(0);
                $blueprint->boolean('is_newtab')->default(0);
                $blueprint->string('theme')->default('default');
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
        Schema::dropIfExists('sm_header_menu_managers');
    }
}
