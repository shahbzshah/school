<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateSmCountriesTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('sm_countries')) {
            Schema::create('sm_countries', function (Blueprint $blueprint): void {
                $blueprint->collation = 'utf8_general_ci';
                $blueprint->charset = 'utf8';
                $blueprint->increments('id');
                $blueprint->string('code', 255)->nullable();
                $blueprint->string('name', 255)->nullable();
                $blueprint->string('native', 255)->nullable();
                $blueprint->string('phone', 255)->nullable();
                $blueprint->string('continent', 255)->nullable();
                $blueprint->string('capital', 255)->nullable();
                $blueprint->string('currency', 255)->nullable();
                $blueprint->string('languages', 255)->nullable()->charset('utf8')->collate('utf8_general_ci');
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
        Schema::dropIfExists('sm_countries');
    }
}
