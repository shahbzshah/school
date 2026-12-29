<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateSmNewsPagesTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('sm_news_pages')) {
            Schema::create('sm_news_pages', function (Blueprint $blueprint): void {
                $blueprint->increments('id');
                $blueprint->timestamps();
                $blueprint->string('title')->nullable();
                $blueprint->text('description')->nullable();
                $blueprint->string('main_title')->nullable();
                $blueprint->text('main_description')->nullable();
                $blueprint->string('image')->nullable();
                $blueprint->string('main_image')->nullable();
                $blueprint->string('button_text')->nullable();
                $blueprint->string('button_url')->nullable();
                $blueprint->tinyInteger('active_status')->default(1);
    
                $blueprint->integer('created_by')->nullable()->default(1)->unsigned();
                $blueprint->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
    
                $blueprint->integer('updated_by')->nullable()->default(1)->unsigned();
                $blueprint->foreign('updated_by')->references('id')->on('users')->onDelete('cascade');
    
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
        Schema::dropIfExists('sm_news_pages');
    }
}
