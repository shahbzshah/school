<?php

use App\Models\SchoolModule;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Modules\ExamPlan\Entities\AdmitCardSetting;
use Modules\RolePermission\Entities\InfixModuleInfo;
use Modules\RolePermission\Entities\InfixModuleStudentParentInfo;
use Modules\RolePermission\Entities\InfixPermissionAssign;

class CreateAdmitCardSettingsTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('admit_card_settings')) {
            Schema::create('admit_card_settings', function (Blueprint $blueprint): void {
                $blueprint->id();
                $blueprint->boolean('student_photo')->nullable();
                $blueprint->boolean('student_name')->nullable();
                $blueprint->boolean('admission_no')->nullable();
                $blueprint->boolean('class_section')->nullable();
                $blueprint->boolean('exam_name')->nullable();
                $blueprint->boolean('academic_year')->nullable();
                $blueprint->boolean('principal_signature')->nullable();
                $blueprint->boolean('class_teacher_signature')->nullable();
                $blueprint->boolean('gaurdian_name')->nullable();
                $blueprint->boolean('school_address')->nullable();
                $blueprint->boolean('student_download')->nullable();
                $blueprint->boolean('parent_download')->nullable();
                $blueprint->boolean('student_notification')->nullable();
                $blueprint->boolean('parent_notification')->nullable();
                $blueprint->string('principal_signature_photo')->nullable();
                $blueprint->string('teacher_signature_photo')->nullable();
                $blueprint->integer('school_id')->nullable()->default(1)->unsigned();
                $blueprint->integer('academic_id')->nullable()->default(1)->unsigned();
                $blueprint->integer('admit_layout')->default(1);
                $blueprint->string('admit_sub_title')->nullable();
                $blueprint->text('description')->nullable();
                $blueprint->timestamps();
            });
        }
        $column = 'ExamPlan';
        if (! Schema::hasColumn('sm_general_settings', $column)) {
            Schema::table('sm_general_settings', function (Blueprint $blueprint) use ($column): void {
                $blueprint->integer($column)->default(0);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('admit_card_settings');
    }
}
