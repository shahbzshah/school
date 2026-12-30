<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class KenyaMenuLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_adds_mpesa_messaging_and_cbc_menus_with_permissions(): void
    {
        $sectionId = DB::table('sm_menus')->insertGetId([
            'name' => 'Settings Section',
            'route' => 'settings_section',
            'role_id' => 1,
            'menu_status' => 1,
            'permission_section' => 1,
            'position' => 9,
            'school_id' => 1,
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $generalId = DB::table('sm_menus')->insertGetId([
            'name' => 'General Settings',
            'route' => 'general_settings',
            'lang_name' => 'common.general_settings',
            'role_id' => 1,
            'menu_status' => 1,
            'permission_section' => 0,
            'position' => 2,
            'parent' => $sectionId,
            'parent_id' => $sectionId,
            'school_id' => 1,
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migration = require database_path('migrations/2026_12_30_000003_add_kenya_menu_links.php');
        $migration->up();

        foreach (['mpesa.settings' => 'M-Pesa Settings', 'messaging.settings' => 'Messaging Settings', 'cbc.settings' => 'CBC Settings'] as $route => $name) {
            $menu = DB::table('sm_menus')->where('school_id', 1)->where('role_id', 1)->where('route', $route)->first();
            $this->assertNotNull($menu, 'Menu missing: '.$route);
            $this->assertSame($name, $menu->name);
            $this->assertSame($generalId, (int) $menu->parent_id);
            $this->assertSame($generalId, (int) $menu->parent);
            $this->assertSame(1, (int) $menu->menu_status);

            $permission = DB::table('permissions')->where('school_id', 1)->where('route', $route)->first();
            $this->assertNotNull($permission, 'Permission missing: '.$route);
            $this->assertTrue(DB::table('assign_permissions')
                ->where('school_id', 1)
                ->where('role_id', 5)
                ->where('permission_id', $permission->id)
                ->exists());
        }

        // Running again does not duplicate rows.
        $migration->up();
        $this->assertSame(3, DB::table('sm_menus')->where('school_id', 1)->whereIn('route', ['mpesa.settings', 'messaging.settings', 'cbc.settings'])->count());
        $this->assertSame(3, DB::table('permissions')->where('school_id', 1)->whereIn('route', ['mpesa.settings', 'messaging.settings', 'cbc.settings'])->count());
    }
}
