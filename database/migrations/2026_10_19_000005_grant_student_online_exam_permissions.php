<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Grant the student (role_id = 2) and parent (role_id = 3) roles access to
     * the core Online Exam routes so the "Online Exam" menu appears in the
     * student / parent panels and the user can attend exams and view results.
     *
     * These core routes work with or without the OnlineExam module, so the
     * permissions are required regardless of the module status.
     */
    private const ROLE_ROUTES = [
        2 => ['student_online_exam', 'student_view_result'],
        3 => ['parent_online_examination', 'parent_online_examination_result'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('assign_permissions')) {
            return;
        }

        $now = now();

        foreach (self::ROLE_ROUTES as $roleId => $routes) {
            $permissions = DB::table('permissions')
                ->whereIn('route', $routes)
                ->get(['id', 'school_id']);

            foreach ($permissions as $permission) {
                $exists = DB::table('assign_permissions')
                    ->where('permission_id', $permission->id)
                    ->where('role_id', $roleId)
                    ->where('school_id', $permission->school_id)
                    ->exists();

                if ($exists) {
                    continue;
                }

                DB::table('assign_permissions')->insertOrIgnore([
                    'permission_id' => $permission->id,
                    'role_id' => $roleId,
                    'status' => 1,
                    'menu_status' => 1,
                    'created_by' => 1,
                    'updated_by' => 1,
                    'school_id' => $permission->school_id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                if (function_exists('clearPermissionMenuCache')) {
                    clearPermissionMenuCache((int) $permission->school_id);
                }
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('assign_permissions')) {
            return;
        }

        foreach (self::ROLE_ROUTES as $roleId => $routes) {
            $permissionIds = DB::table('permissions')
                ->whereIn('route', $routes)
                ->pluck('id');

            DB::table('assign_permissions')
                ->where('role_id', $roleId)
                ->whereIn('permission_id', $permissionIds)
                ->delete();
        }
    }
};
