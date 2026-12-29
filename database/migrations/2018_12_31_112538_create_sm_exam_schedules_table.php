<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSmExamSchedulesTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('sm_exam_schedules')) {
            Schema::create('sm_exam_schedules', function (Blueprint $blueprint): void {
                $blueprint->increments('id');
                $blueprint->date('date')->nullable();
                $blueprint->tinyInteger('active_status')->default(1);
                $blueprint->timestamps();
    
                $blueprint->integer('exam_period_id')->nullable()->unsigned();
                $blueprint->foreign('exam_period_id')->references('id')->on('sm_class_times')->onDelete('cascade');
    
                $blueprint->integer('room_id')->nullable()->unsigned();
                // $table->foreign('room_id')->references('id')->on('sm_class_rooms')->onDelete('cascade');
    
                $blueprint->integer('subject_id')->nullable()->unsigned();
                $blueprint->foreign('subject_id')->references('id')->on('sm_subjects')->onDelete('cascade');
    
                $blueprint->integer('exam_term_id')->nullable()->unsigned();
                $blueprint->foreign('exam_term_id')->references('id')->on('sm_exam_types')->onDelete('cascade');
    
                $blueprint->integer('exam_id')->nullable()->unsigned();
                $blueprint->foreign('exam_id')->references('id')->on('sm_exams')->onDelete('cascade');
    
                $blueprint->integer('class_id')->nullable()->unsigned();
                $blueprint->foreign('class_id')->references('id')->on('sm_classes')->onDelete('cascade');
    
                $blueprint->integer('section_id')->nullable()->unsigned();
                $blueprint->foreign('section_id')->references('id')->on('sm_sections')->onDelete('cascade');
    
                $blueprint->time('start_time')->nullable();
                $blueprint->time('end_time')->nullable();
                $blueprint->integer('teacher_id')->nullable()->unsigned();
                $blueprint->foreign('teacher_id')->references('id')->on('sm_staffs')->onDelete('cascade');
    
                $blueprint->integer('created_by')->nullable()->default(1)->unsigned();
    
                $blueprint->integer('updated_by')->nullable()->default(1)->unsigned();
    
                $blueprint->integer('school_id')->nullable()->default(1)->unsigned();
                $blueprint->foreign('school_id')->references('id')->on('sm_schools')->onDelete('cascade');
    
                $blueprint->integer('academic_id')->nullable()->default(1)->unsigned();
                $blueprint->foreign('academic_id')->references('id')->on('sm_academic_years')->onDelete('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sm_exam_schedules');
    }
}
