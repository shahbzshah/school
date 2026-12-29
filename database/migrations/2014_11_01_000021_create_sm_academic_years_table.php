<?php

use App\Models\SmAcademicYear;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSmAcademicYearsTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('sm_academic_years')) {
            Schema::create('sm_academic_years', function (Blueprint $blueprint): void {
                $blueprint->increments('id');
                $blueprint->string('year', 200);
                $blueprint->string('title', 200);
                $blueprint->date('starting_date');
                $blueprint->date('ending_date');
                $blueprint->string('copy_with_academic_year')->nullable();
                $blueprint->tinyInteger('active_status')->default(1);
                $blueprint->string('created_at')->nullable();
                $blueprint->string('updated_at')->nullable();
                $blueprint->integer('created_by')->nullable()->default(1)->unsigned();
                $blueprint->integer('updated_by')->nullable()->default(1)->unsigned();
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
        // \Schema::dropIfExists('sm_academic_years');
    }
}
