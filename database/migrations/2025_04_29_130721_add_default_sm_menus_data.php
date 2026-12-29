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
        if (! Schema::hasTable('sm_menus')) {
            Schema::create('sm_menus', function (Blueprint $table) {
                $table->id();
                $table->string('name')->nullable();
                $table->string('module')->nullable();
                $table->string('route')->nullable();
                $table->string('lang_name')->nullable();
                $table->unsignedBigInteger('section_id')->nullable();
                $table->string('icon')->nullable();
                $table->tinyInteger('status')->nullable();
                $table->tinyInteger('is_saas')->nullable();
                $table->unsignedBigInteger('role_id')->nullable();
                $table->tinyInteger('is_alumni')->nullable();
                $table->tinyInteger('menu_status')->nullable();
                $table->tinyInteger('permission_section')->nullable();
                $table->integer('position')->nullable();
                $table->integer('default_position')->nullable();
                $table->unsignedBigInteger('parent')->nullable();
                $table->unsignedBigInteger('parent_id')->nullable();
                $table->unsignedBigInteger('school_id')->nullable();
                $table->string('alternate_module')->nullable();
                $table->unsignedBigInteger('permission_id')->nullable();
                $table->tinyInteger('ignore')->default(0);
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('default_menus')) {
            Schema::create('default_menus', function (Blueprint $table) {
                $table->id();
                $table->string('name')->nullable();
                $table->string('module')->nullable();
                $table->string('route')->nullable();
                $table->string('lang_name')->nullable();
                $table->unsignedBigInteger('section_id')->nullable();
                $table->string('icon')->nullable();
                $table->tinyInteger('status')->nullable();
                $table->tinyInteger('is_saas')->nullable();
                $table->unsignedBigInteger('role_id')->nullable();
                $table->tinyInteger('is_alumni')->nullable();
                $table->tinyInteger('menu_status')->nullable();
                $table->tinyInteger('permission_section')->nullable();
                $table->integer('position')->nullable();
                $table->integer('default_position')->nullable();
                $table->unsignedBigInteger('parent')->nullable();
                $table->unsignedBigInteger('parent_id')->nullable();
                $table->unsignedBigInteger('school_id')->nullable();
                $table->string('alternate_module')->nullable();
                $table->unsignedBigInteger('permission_id')->nullable();
                $table->tinyInteger('ignore')->default(0);
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
