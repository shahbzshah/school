<?php

use App\Models\SmSchool;
use App\Models\SmStudentRegistrationField;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Modules\RolePermission\Entities\InfixModuleInfo;

class CreateSmStudentRegistrationFieldsTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('sm_student_registration_fields')) {
            Schema::create('sm_student_registration_fields', function (Blueprint $blueprint): void {
                $blueprint->id();
                $blueprint->string('field_name')->nullable();
                $blueprint->string('label_name')->nullable();
                $blueprint->tinyInteger('is_show')->nullable()->default(1);
                $blueprint->tinyInteger('active_status')->nullable()->default(1);
                $blueprint->tinyInteger('is_required')->nullable()->default(0);
                $blueprint->tinyInteger('student_edit')->nullable()->default(0);
                $blueprint->tinyInteger('parent_edit')->nullable()->default(0);
                $blueprint->tinyInteger('staff_edit')->nullable()->default(0);
                $blueprint->tinyInteger('type')->nullable()->comment('1=student,2=staff');
                $blueprint->tinyInteger('is_system_required')->nullable()->default('0');
                $blueprint->tinyInteger('required_type')->nullable()->comment('1=switch on,2=off');
    
                $blueprint->integer('position')->nullable();
                $blueprint->integer('created_by')->nullable()->default(1)->unsigned();
                $blueprint->integer('updated_by')->nullable()->default(1)->unsigned();
    
                $blueprint->integer('school_id')->nullable()->default(1)->unsigned();
                $blueprint->foreign('school_id')->references('id')->on('sm_schools')->onDelete('cascade');
    
                $blueprint->integer('academic_id')->nullable()->unsigned();
                $blueprint->foreign('academic_id')->references('id')->on('sm_academic_years')->onDelete('set null');
    
                $blueprint->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sm_student_registration_fields');
    }
}
