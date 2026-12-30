<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sm_general_settings') && ! Schema::hasColumn('sm_general_settings', 'curriculum')) {
            Schema::table('sm_general_settings', function (Blueprint $table): void {
                $table->string('curriculum', 20)->default('844')->after('result_type');
            });
        }

        if (! Schema::hasTable('sm_cbc_levels')) {
            Schema::create('sm_cbc_levels', function (Blueprint $table): void {
                $table->increments('id');
                $table->integer('school_id')->unsigned()->default(1);
                $table->string('name', 60);
                $table->string('code', 20);
                $table->string('education_level', 30)->default('primary');
                $table->integer('sort_order')->default(0);
                $table->tinyInteger('active_status')->default(1);
                $table->timestamps();

                $table->unique(['school_id', 'code'], 'sm_cbc_levels_school_code');
                $table->foreign('school_id')->references('id')->on('sm_schools')->onDelete('cascade');
            });
        }

        if (! Schema::hasTable('sm_cbc_learning_areas')) {
            Schema::create('sm_cbc_learning_areas', function (Blueprint $table): void {
                $table->increments('id');
                $table->integer('school_id')->unsigned()->default(1);
                $table->integer('level_id')->unsigned();
                $table->string('name', 120);
                $table->string('code', 30);
                $table->tinyInteger('active_status')->default(1);
                $table->timestamps();

                $table->index(['school_id', 'level_id'], 'sm_cbc_areas_school_level');
                $table->unique(['school_id', 'level_id', 'code'], 'sm_cbc_areas_unique');
                $table->foreign('school_id')->references('id')->on('sm_schools')->onDelete('cascade');
                $table->foreign('level_id')->references('id')->on('sm_cbc_levels')->onDelete('cascade');
            });
        }

        if (! Schema::hasTable('sm_cbc_assessments')) {
            Schema::create('sm_cbc_assessments', function (Blueprint $table): void {
                $table->increments('id');
                $table->integer('school_id')->unsigned()->default(1);
                $table->integer('academic_id')->unsigned()->nullable();
                $table->integer('student_id')->unsigned();
                $table->integer('level_id')->unsigned();
                $table->integer('learning_area_id')->unsigned();
                $table->string('term', 40);
                $table->string('strand', 120)->nullable();
                $table->string('rating', 4);
                $table->text('comment')->nullable();
                $table->date('assessed_on')->nullable();
                $table->timestamps();

                $table->index(['school_id', 'student_id', 'term'], 'sm_cbc_assess_student_term');
                $table->unique(['school_id', 'student_id', 'learning_area_id', 'term'], 'sm_cbc_assess_unique');
                $table->foreign('school_id')->references('id')->on('sm_schools')->onDelete('cascade');
                $table->foreign('level_id')->references('id')->on('sm_cbc_levels')->onDelete('cascade');
                $table->foreign('learning_area_id')->references('id')->on('sm_cbc_learning_areas')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sm_cbc_assessments');
        Schema::dropIfExists('sm_cbc_learning_areas');
        Schema::dropIfExists('sm_cbc_levels');

        if (Schema::hasTable('sm_general_settings') && Schema::hasColumn('sm_general_settings', 'curriculum')) {
            Schema::table('sm_general_settings', function (Blueprint $table): void {
                $table->dropColumn('curriculum');
            });
        }
    }
};
