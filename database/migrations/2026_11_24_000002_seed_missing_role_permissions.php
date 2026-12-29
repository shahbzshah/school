<?php

use App\Support\PermissionSync;
use App\Support\RolePermissionFileSync;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sm_schools')
            || ! Schema::hasTable('permissions')
            || ! Schema::hasTable('assign_permissions')) {
            return;
        }

        if (! Schema::hasTable('seed_records') && ! DB::table('permissions')->exists()) {
            return;
        }

        foreach (DB::table('sm_schools')->orderBy('id')->pluck('id') as $school) {
            $schoolId = (int) $school;
            $hasPermissions = DB::table('permissions')->where('school_id', $schoolId)->exists();

            if (! $hasPermissions) {
                PermissionSync::seedDefaults(null, $schoolId);
            }

            $hasStudent = DB::table('assign_permissions')
                ->where('school_id', $schoolId)
                ->where('role_id', 2)
                ->exists();
            $hasTeacher = DB::table('assign_permissions')
                ->where('school_id', $schoolId)
                ->where('role_id', 4)
                ->exists();

            if (! $hasPermissions || ! $hasStudent || ! $hasTeacher) {
                RolePermissionFileSync::assign($schoolId);
            }
        }
    }

    public function down(): void
    {
        //
    }
};
