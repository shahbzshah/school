<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $permissions = [
        'general_settings' => ['name' => 'General Settings', 'position' => 2, 'parent_route' => 'settings_section'],
        'payment-method-settings' => ['name' => 'Payment Method Settings', 'position' => 16, 'parent_route' => 'general_settings'],
        'sms-settings' => ['name' => 'SMS Settings', 'position' => 18, 'parent_route' => 'general_settings'],
        'mpesa.settings' => ['name' => 'M-Pesa Settings', 'position' => 17, 'parent_route' => 'general_settings'],
        'messaging.settings' => ['name' => 'Messaging Settings', 'position' => 18, 'parent_route' => 'general_settings'],
        'cbc.settings' => ['name' => 'CBC Settings', 'position' => 19, 'parent_route' => 'general_settings'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('assign_permissions')) {
            return;
        }

        $schoolIds = Schema::hasTable('sm_schools')
            ? DB::table('sm_schools')->orderBy('id')->pluck('id')->all()
            : [1];

        if (empty($schoolIds)) {
            $schoolIds = [1];
        }

        foreach ($schoolIds as $schoolId) {
            foreach ($this->permissions as $route => $meta) {
                $permissionId = $this->ensurePermission((int) $schoolId, $route, $meta);
                if ($permissionId) {
                    $this->assignRole5((int) $schoolId, $permissionId);
                }
            }

            if (function_exists('clearPermissionMenuCache')) {
                clearPermissionMenuCache((int) $schoolId);
            }
        }
    }

    public function down(): void
    {
        // Keep the permission rows and role assignments; removing them would hide the submenu again.
    }

    private function ensurePermission(int $schoolId, string $route, array $meta): ?int
    {
        $existing = DB::table('permissions')
            ->where('route', $route)
            ->where('school_id', $schoolId)
            ->first();

        if ($existing) {
            return (int) $existing->id;
        }

        $row = [
            'module' => null,
            'sidebar_menu' => null,
            'old_id' => null,
            'section_id' => 1,
            'parent_id' => 0,
            'name' => $meta['name'],
            'route' => $route,
            'parent_route' => $meta['parent_route'],
            'type' => 1,
            'lang_name' => null,
            'icon' => null,
            'svg' => null,
            'status' => 1,
            'menu_status' => 1,
            'position' => $meta['position'],
            'is_saas' => 0,
            'relate_to_child' => 0,
            'is_menu' => 1,
            'is_admin' => 1,
            'is_teacher' => 0,
            'is_student' => 0,
            'is_parent' => 0,
            'is_alumni' => 0,
            'created_by' => 1,
            'updated_by' => 1,
            'permission_section' => 0,
            'alternate_module' => null,
            'user_id' => null,
            'role_id' => null,
            'school_id' => $schoolId,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        $columns = Schema::getColumnListing('permissions');
        $row = array_intersect_key($row, array_flip($columns));

        return (int) DB::table('permissions')->insertGetId($row);
    }

    private function assignRole5(int $schoolId, int $permissionId): void
    {
        $exists = DB::table('assign_permissions')
            ->where('permission_id', $permissionId)
            ->where('role_id', 5)
            ->where('school_id', $schoolId)
            ->exists();

        if ($exists) {
            return;
        }

        $row = [
            'permission_id' => $permissionId,
            'role_id' => 5,
            'status' => 1,
            'menu_status' => 1,
            'saas_schools' => null,
            'created_by' => 1,
            'updated_by' => 1,
            'school_id' => $schoolId,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        $columns = Schema::getColumnListing('assign_permissions');
        DB::table('assign_permissions')->insert(array_intersect_key($row, array_flip($columns)));
    }
};
