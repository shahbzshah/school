<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ensure the Wallet menu + actions are reachable by the Student (2) and
     * Parent (3) roles. These permissions exist (wallet.my-wallet, add-wallet,
     * refund-wallet) but were never written to assign_permissions, so
     * userPermission() returned false and the sidebar menu / "Add Balance"
     * (recharge) button stayed hidden in the student/parent panel.
     *
     * Idempotent: only inserts missing rows.
     */
    private const ROUTES = ['wallet.my-wallet', 'add-wallet', 'refund-wallet'];

    public function up(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('assign_permissions')) {
            return;
        }

        $permissions = DB::table('permissions')
            ->whereIn('route', self::ROUTES)
            ->get(['id', 'route', 'school_id']);

        $now = now();

        foreach ($permissions as $permission) {
            foreach ([2, 3] as $roleId) {
                $exists = DB::table('assign_permissions')
                    ->where('role_id', $roleId)
                    ->where('permission_id', $permission->id)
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
            }
        }

        if (function_exists('clearPermissionMenuCache')) {
            clearPermissionMenuCache();
        }
    }

    public function down(): void
    {
        // Non-destructive: leave the role grants in place.
    }
};
