<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\ParentRegistration\Entities\SmStudentField;
use Modules\RolePermission\Entities\InfixModuleStudentParentInfo;

class AddColumToInfixModuleStudentParentInfos extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('infix_module_student_parent_infos', function (Blueprint $blueprint): void {
            if (! Schema::hasColumn('infix_module_student_parent_infos', 'admin_section')) {
                $blueprint->string('admin_section')->nullable();
            }
        });
        Schema::table('sm_student_registration_fields', function (Blueprint $blueprint): void {
            if (! Schema::hasColumn($blueprint->getTable(), 'admin_section')) {
                $blueprint->string('admin_section')->nullable();
            }
        });
        if (Schema::hasTable('sm_student_fields')) {
            Schema::table('sm_student_fields', function (Blueprint $blueprint): void {
                if (! Schema::hasColumn($blueprint->getTable(), 'admin_section')) {
                    $blueprint->string('admin_section')->nullable();
                }
            });

            if (class_exists(SmStudentField::class)) {
                SmStudentField::whereIn('field_name', ['route', 'vehicle'])->update([
                    'admin_section' => 'transport',
                ]);
                SmStudentField::whereIn('field_name', ['dormitory_name', 'room_number'])->update([
                    'admin_section' => 'dormitory',
                ]);
                SmStudentField::whereIn('field_name', ['custom_field'])->update([
                    'admin_section' => 'custom_field',
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('infix_module_student_parent_infos', function (Blueprint $blueprint): void {
            //
        });
    }
}
