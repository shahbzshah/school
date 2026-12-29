<?php

use App\Models\SmMarksGrade;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSmMarksGradesTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('sm_marks_grades')) {
            Schema::create('sm_marks_grades', function (Blueprint $blueprint): void {
                $blueprint->increments('id');
                $blueprint->string('grade_name')->nullable();
                $blueprint->float('gpa')->nullable();
                $blueprint->float('from')->nullable();
                $blueprint->float('up')->nullable();
                $blueprint->float('percent_from')->nullable();
                $blueprint->float('percent_upto')->nullable();
                $blueprint->text('description')->nullable();
                $blueprint->tinyInteger('active_status')->default(1);
                $blueprint->timestamps();
                $blueprint->integer('created_by')->nullable()->default(1)->unsigned();
    
                $blueprint->integer('updated_by')->nullable()->default(1)->unsigned();
    
                $blueprint->integer('school_id')->nullable()->default(1)->unsigned();
                $blueprint->foreign('school_id')->references('id')->on('sm_schools')->onDelete('cascade');
    
                $blueprint->integer('academic_id')->nullable()->unsigned();
                $blueprint->foreign('academic_id')->references('id')->on('sm_academic_years')->onDelete('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sm_marks_grades');
    }
}
