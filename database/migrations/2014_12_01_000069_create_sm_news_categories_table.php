<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateSmNewsCategoriesTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('sm_news_categories')) {
            Schema::create('sm_news_categories', function (Blueprint $blueprint): void {
                $blueprint->increments('id');
                $blueprint->string('category_name');
                $blueprint->string('type')->default('news');
                $blueprint->timestamps();
    
                $blueprint->unsignedBigInteger('school_id')->default(1)->unsigned();
                // $table->foreign('school_id')->references('id')->on('sm_schools')->onDelete('cascade');
    
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sm_news_categories');
    }
}
