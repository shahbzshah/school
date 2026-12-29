<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('sm_menus')) {
            return;
        }

        $general_settings = DB::table('sm_menus')->where('route', 'general_settings')->where('school_id', 1)->first();
        $academics = DB::table('sm_menus')->where('route', 'academics')->where('school_id', 1)->first();
        $menu = [
            [
                'name' => 'Shifts',
                'route' => 'shift.index',
                'module' => '',
                'lang_name' => 'common.shifts',
                'icon' => '',
                'is_alumni' => 1,
                'is_saas' => 1,
                'status' => 1,
                'menu_status' => 1,
                'permission_section' => 0,
                'position' => 10,
                'default_position' => 10,
                'parent_id' => $academics->id ?? null,
                'parent' => $academics->id ?? null,
                'school_id' => 1,
                'permission_id' => null,
                'role_id' => 1,
                'alternate_module' => '',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Shift Setting',
                'route' => 'shift.setting',
                'module' => '',
                'lang_name' => 'common.shift_setting',
                'icon' => '',
                'is_alumni' => 1,
                'is_saas' => 1,
                'status' => 1,
                'menu_status' => 1,
                'permission_section' => 0,
                'position' => 25,
                'default_position' => 25,
                'parent_id' => $general_settings->id ?? null,
                'parent' => $general_settings->id ?? null,
                'school_id' => 1,
                'permission_id' => null,
                'role_id' => 1,
                'alternate_module' => '',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        $this->insertIfMissing('sm_menus', $menu);

        if (Schema::hasTable('default_menus')) {
            $this->insertIfMissing('default_menus', $menu);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('sm_menus')) {
            DB::table('sm_menus')->whereIn('route', ['shifts.index', 'shift.index', 'shift.setting'])->delete();
        }
        if (Schema::hasTable('default_menus')) {
            DB::table('default_menus')->whereIn('route', ['shifts.index', 'shift.index', 'shift.setting'])->delete();
        }
    }

    private function insertIfMissing(string $table, array $menus): void
    {
        foreach ($menus as $menu) {
            $exists = DB::table($table)
                ->where('route', $menu['route'])
                ->where('school_id', 1)
                ->where('role_id', 1)
                ->exists();

            if (! $exists) {
                DB::table($table)->insert($menu);
            }
        }
    }
};
