<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSmExamSignaturesTable extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sm_exam_signatures')) {
            Schema::create('sm_exam_signatures', function (Blueprint $blueprint): void {
                $blueprint->id();
                $blueprint->string('title');
                $blueprint->text('signature');
                $blueprint->tinyInteger('active_status')->default(1);
    
                $blueprint->integer('school_id')->nullable()->default(1)->unsigned();
                $blueprint->foreign('school_id')->references('id')->on('sm_schools')->onDelete('cascade');
    
                $blueprint->integer('academic_id')->nullable()->unsigned();
                $blueprint->foreign('academic_id')->references('id')->on('sm_academic_years')->onDelete('cascade');
                $blueprint->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sm_exam_signatures');
    }
}
