<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateColorThemeTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('color_theme')) {
            Schema::create('color_theme', function (Blueprint $blueprint): void {
                $blueprint->id();
                $blueprint->foreignId('color_id')->nullable();
                $blueprint->string('value')->nullable();
                $blueprint->foreign('color_id')->on('colors')->references('id')->onDelete('cascade');
                $blueprint->foreignId('theme_id')->nullable();
                $blueprint->foreign('theme_id')->on('themes')->references('id')->onDelete('cascade');
                $blueprint->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('color_theme', function (Blueprint $blueprint): void {
            $blueprint->dropForeign('color_theme_color_id_foreign');
            $blueprint->dropForeign('color_theme_theme_id_foreign');
        });
        Schema::dropIfExists('color_theme');
    }
}
