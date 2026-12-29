<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Clean up the parent (role_id = 3) Online Exam submenus:
     *  - the "Online Exam" child duplicated the parent label -> rename to "Active Exams"
     *  - the result child pointed at the module translation namespace which is not
     *    loaded when the OnlineExam module is disabled -> use the core lang key.
     */
    public function up(): void
    {
        if (! Schema::hasTable('sm_menus')) {
            return;
        }

        DB::table('sm_menus')
            ->where('route', 'parent_online_examination')
            ->update([
                'name' => 'Active Exams',
                'lang_name' => 'exam.active_exams',
                'updated_at' => now(),
            ]);

        DB::table('sm_menus')
            ->where('route', 'parent_online_examination_result')
            ->update([
                'name' => 'Exam Result',
                'lang_name' => 'exam.online_exam_result',
                'updated_at' => now(),
            ]);

        foreach (DB::table('sm_menus')->pluck('school_id')->unique() as $schoolId) {
            if (function_exists('clearPermissionMenuCache')) {
                clearPermissionMenuCache((int) $schoolId);
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('sm_menus')) {
            return;
        }

        DB::table('sm_menus')
            ->where('route', 'parent_online_examination')
            ->update(['lang_name' => 'exam.online_exam']);

        DB::table('sm_menus')
            ->where('route', 'parent_online_examination_result')
            ->update(['lang_name' => 'onlineexam::onlineExam.online_exam_result']);
    }
};
