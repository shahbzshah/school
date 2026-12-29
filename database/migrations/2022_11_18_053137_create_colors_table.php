<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateColorsTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('colors')) {
            Schema::create('colors', function (Blueprint $blueprint): void {
                $blueprint->id();
                $blueprint->string('name')->nullable();
                $blueprint->boolean('is_color')->nullable()->default(true);
                $blueprint->boolean('status')->nullable()->default(true);
                $blueprint->string('default_value')->nullable();
                $blueprint->string('lawn_green')->nullable();
                $blueprint->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('colors');
    }
}
