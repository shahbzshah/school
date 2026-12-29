<?php

use App\Models\SmNews;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSmNewsTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('sm_news')) {
            Schema::create('sm_news', function (Blueprint $blueprint): void {
                $blueprint->increments('id');
                $blueprint->string('news_title');
                $blueprint->integer('view_count')->nullable();
                $blueprint->integer('active_status')->nullable();
                $blueprint->string('image')->nullable();
                $blueprint->string('image_thumb')->nullable();
                $blueprint->longText('news_body')->nullable();
                $blueprint->date('publish_date')->nullable();
                $blueprint->tinyInteger('status')->default(1)->nullable();
                $blueprint->tinyInteger('is_global')->default(1)->nullable();
                $blueprint->tinyInteger('auto_approve')->default(0)->nullable();
                $blueprint->tinyInteger('is_comment')->default(0)->nullable();
                $blueprint->string('order')->nullable();
                $blueprint->timestamps();
    
                $blueprint->integer('category_id')->nullable()->unsigned();
                $blueprint->foreign('category_id')->references('id')->on('sm_news_categories')->onDelete('cascade');
    
                $blueprint->integer('created_by')->nullable()->default(1)->unsigned();
    
                $blueprint->integer('updated_by')->nullable()->default(1)->unsigned();
    
                $blueprint->integer('school_id')->nullable()->default(1)->unsigned();
    
                $blueprint->integer('academic_id')->nullable()->default(1)->unsigned();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sm_news');
    }
}
