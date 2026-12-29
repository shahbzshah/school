<?php

use App\Models\FrontendExamResult;
use App\Models\SmSchool;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('frontend_exam_results')) {
            Schema::create('frontend_exam_results', function (Blueprint $blueprint): void {
                $blueprint->id();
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
    
                $blueprint->integer('updated_by')->nullable()->default(1)->unsigned();
    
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
        Schema::dropIfExists('frontend_exam_results');
    }
};
