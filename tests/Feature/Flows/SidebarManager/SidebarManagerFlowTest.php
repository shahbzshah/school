<?php

namespace Tests\Feature\Flows\SidebarManager;

use App\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\MenuManage\Entities\SmMenu;
use Tests\TestCase;

/**
 * Complete Sidebar Manager / Menu Manager flow (module: MenuManage).
 *
 * Page under test: /menumanage
 *
 * This file is self-contained and does not modify any existing test file or
 * application code.
 */
class SidebarManagerFlowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('en');
    }

    // =====================================================================
    // Page visit and access
    // =====================================================================

    public function test_sidebar_manager_page_visits_successfully(): void
    {
        $admin = $this->makeSuperAdmin();

        $response = $this->actingAs($admin)->get('/menumanage');

        $response->assertOk();
        $response->assertViewIs('menumanage::index');
        $response->assertViewHas('role_name', 'staff');
        $response->assertViewHas('sidebar_menus');
        $response->assertViewHas('unused_menus');
        $response->assertViewHas('permission_sections');
    }

    public function test_settings_page_visits_successfully(): void
    {
        $admin = $this->makeSuperAdmin();

        $response = $this->actingAs($admin)->get('/menumanage/settings');

        $response->assertOk();
        $response->assertViewIs('menumanage::settings');
    }

    public function test_guest_cannot_visit_sidebar_manager(): void
    {
        $this->get('/menumanage')->assertRedirect('/login');
    }

    public function test_guest_cannot_visit_sidebar_manager_settings(): void
    {
        $this->get('/menumanage/settings')->assertRedirect('/login');
    }

    public function test_user_without_permission_cannot_visit_sidebar_manager(): void
    {
        $staff = $this->makeUser(5, 'sidebar-no-permission@infixedu.com');

        $this->actingAs($staff)->get('/menumanage')->assertStatus(403);
    }

    public function test_user_with_permission_can_visit_sidebar_manager(): void
    {
        $staff = $this->makeUser(5, 'sidebar-with-permission@infixedu.com');

        app()->instance('permission', ['menumanage.index', 'menumanage.settings']);

        $this->actingAs($staff)->get('/menumanage')->assertOk();
    }

    // =====================================================================
    // Role selection
    // =====================================================================

    public function test_staff_role_is_default_for_administrator(): void
    {
        $admin = $this->makeSuperAdmin();

        $this->actingAs($admin)
            ->get('/menumanage')
            ->assertViewHas('role_name', 'staff');
    }

    public function test_student_role_is_default_for_student_user(): void
    {
        $student = $this->makeUser(2, 'sidebar-student@infixedu.com');
        app()->instance('permission', ['menumanage.index']);

        $this->actingAs($student)
            ->get('/menumanage')
            ->assertOk()
            ->assertViewHas('role_name', 'student');
    }

    public function test_parent_role_is_default_for_parent_user(): void
    {
        $parent = $this->makeUser(3, 'sidebar-parent@infixedu.com');
        app()->instance('permission', ['menumanage.index']);

        $this->actingAs($parent)
            ->get('/menumanage')
            ->assertOk()
            ->assertViewHas('role_name', 'parent');
    }

    public function test_role_name_can_be_selected_with_query_parameter(): void
    {
        $admin = $this->makeSuperAdmin();

        $this->actingAs($admin)
            ->get('/menumanage?role_name=parent')
            ->assertOk()
            ->assertViewHas('role_name', 'parent');
    }

    // =====================================================================
    // Section management
    // =====================================================================

    public function test_section_can_be_created(): void
    {
        $admin = $this->makeSuperAdmin();

        $response = $this->actingAs($admin)->post('/sidebar-manager/section/store', [
            'name' => 'Flow Created Section',
            'role_name' => 'staff',
        ]);

        $response->assertRedirect(route('menumanage.index', ['role_name' => 'staff']));

        $this->assertDatabaseHas('sm_menus', [
            'name' => 'Flow Created Section',
            'route' => Str::slug(Str::lower('Flow Created Section'), '_'),
            'role_id' => 1,
            'school_id' => 1,
            'menu_status' => 1,
            'permission_section' => 1,
        ]);
    }

    public function test_section_creation_requires_a_name(): void
    {
        $admin = $this->makeSuperAdmin();

        $response = $this->actingAs($admin)->post('/sidebar-manager/section/store', [
            'name' => '',
            'role_name' => 'staff',
        ]);

        $response->assertSessionHasErrors('name');
        $this->assertDatabaseMissing('sm_menus', [
            'role_id' => 1,
            'school_id' => 1,
            'permission_section' => 1,
            'name' => '',
        ]);
    }

    public function test_section_can_be_opened_for_editing(): void
    {
        $admin = $this->makeSuperAdmin();
        $section = $this->seedSection('Flow Edit Form Section');

        $response = $this->actingAs($admin)
            ->get('/sidebar-manager/section-edit-form/'.$section->id.'?role_name=staff');

        $response->assertOk();
        $response->assertViewIs('menumanage::index');
        $response->assertViewHas('editPermissionSection', function ($edit) use ($section) {
            return $edit && $edit->id === $section->id;
        });
    }

    public function test_section_can_be_updated(): void
    {
        $admin = $this->makeSuperAdmin();
        $section = $this->seedSection('Flow Update Old');

        $response = $this->actingAs($admin)->post('/sidebar-manager/section-update', [
            'id' => $section->id,
            'name' => 'Flow Update New',
            'role_name' => 'staff',
        ]);

        $response->assertRedirect(route('menumanage.index', ['role_name' => 'staff']));
        $this->assertDatabaseHas('sm_menus', [
            'id' => $section->id,
            'name' => 'Flow Update New',
            'lang_name' => 'Flow Update New',
        ]);
    }

    public function test_section_can_be_sorted(): void
    {
        $admin = $this->makeSuperAdmin();
        $first = $this->seedSection('Flow Sort First', 1);
        $second = $this->seedSection('Flow Sort Second', 2);

        $response = $this->actingAs($admin)->post('/sidebar-manager/section/sort-section', [
            'ids' => [$second->id, $first->id],
            'role_name' => 'staff',
        ]);

        $response->assertOk();
        $this->assertSame(1, SmMenu::find($second->id)->position);
        $this->assertSame(2, SmMenu::find($first->id)->position);
    }

    public function test_section_can_be_removed_and_child_menus_are_hidden(): void
    {
        $admin = $this->makeSuperAdmin();
        // Section id 1 is the protected default section in the application.
        $this->seedSection('Flow Reserved Section');
        $section = $this->seedSection('Flow Remove Section');
        $child = $this->seedMenu('Flow Remove Child', $section, 1);

        $response = $this->actingAs($admin)->post('/sidebar-manager/remove-section', [
            'id' => $section->id,
            'role_name' => 'staff',
        ]);

        $response->assertOk()->assertJson(['msg' => 'Success']);
        $this->assertDatabaseMissing('sm_menus', ['id' => $section->id]);
        $this->assertSame(0, SmMenu::find($child->id)->menu_status);
    }

    // =====================================================================
    // Menu management
    // =====================================================================

    public function test_menu_can_be_reordered_and_json_fragments_are_returned(): void
    {
        $admin = $this->makeSuperAdmin();
        $section = $this->seedSection('Flow Order Section');
        $first = $this->seedMenu('Flow Order One', $section, 1);
        $second = $this->seedMenu('Flow Order Two', $section, 2);

        $response = $this->actingAs($admin)->post('/sidebar-manager/section/menu-update', [
            'order' => json_encode([['id' => $second->id], ['id' => $first->id]]),
            'ids' => [$first->id, $second->id],
            'menu_status' => 1,
            'section' => $section->id,
            'role_name' => 'staff',
        ]);

        $response->assertOk()
            ->assertJson(['msg' => 'Success'])
            ->assertJsonStructure(['msg', 'available_list', 'menus', 'live_preview']);

        $this->assertSame(1, SmMenu::find($second->id)->position);
        $this->assertSame(2, SmMenu::find($first->id)->position);
    }

    public function test_menu_status_can_be_enabled_and_disabled(): void
    {
        $admin = $this->makeSuperAdmin();
        $section = $this->seedSection('Flow Status Section');
        $enabled = $this->seedMenu('Flow Status Enabled', $section, 1);
        $disabled = $this->seedMenu('Flow Status Disabled', $section, 2);

        $response = $this->actingAs($admin)->post('/sidebar-manager/section/menu-update', [
            'order' => json_encode([['id' => $enabled->id]]),
            'ids' => [$enabled->id],
            'unused_ids' => [$disabled->id],
            'menu_status' => 1,
            'section' => $section->id,
            'role_name' => 'staff',
        ]);

        $response->assertOk()->assertJson(['msg' => 'Success']);
        $this->assertSame(1, SmMenu::find($enabled->id)->menu_status);
        $this->assertSame(0, SmMenu::find($disabled->id)->menu_status);
    }

    public function test_menu_can_be_removed_from_sidebar(): void
    {
        $admin = $this->makeSuperAdmin();
        $section = $this->seedSection('Flow Menu Remove Section');
        $menu = $this->seedMenu('Flow Remove Parent Menu', $section, 1);
        $child = $this->seedMenu('Flow Remove Child Menu', $section, 1);
        $child->parent_id = $menu->id;
        $child->parent = $menu->id;
        $child->save();

        $response = $this->actingAs($admin)->post('/sidebar-manager/menu-remove', [
            'id' => $menu->id,
            'role_name' => 'staff',
        ]);

        $response->assertOk()
            ->assertJson(['msg' => 'Success'])
            ->assertJsonStructure(['msg', 'available_list', 'menus', 'live_preview']);

        $this->assertSame(0, SmMenu::find($menu->id)->menu_status);
        $this->assertSame(0, SmMenu::find($child->id)->menu_status);
    }

    // =====================================================================
    // Reset flows
    // =====================================================================

    public function test_reset_menu_restores_default_menus_and_removes_custom_menus(): void
    {
        $admin = $this->makeSuperAdmin();

        $this->seedDefaultMenu([
            'name' => 'Flow Default Dashboard',
            'route' => 'flow_default_dashboard',
            'lang_name' => 'Flow Default Dashboard',
            'position' => 1,
        ]);

        $this->seedSection('Flow Custom Section', 5);

        $response = $this->actingAs($admin)->get('/menumanage/reset-menu?role_name=staff');
        $response->assertRedirect();

        $this->assertDatabaseHas('sm_menus', ['route' => 'flow_default_dashboard', 'role_id' => 1, 'school_id' => 1]);
        $this->assertDatabaseMissing('sm_menus', ['route' => 'flow-custom-section']);
    }

    public function test_reset_menu_skips_disabled_modules(): void
    {
        $admin = $this->makeSuperAdmin();

        $this->seedDefaultMenu([
            'name' => 'Flow Disabled Module Menu',
            'route' => 'flow_disabled_module_menu',
            'lang_name' => 'Flow Disabled Module Menu',
            'module' => 'Forum',
            'position' => 1,
        ]);

        $response = $this->actingAs($admin)->get('/menumanage/reset-menu?role_name=staff');
        $response->assertRedirect();

        $this->assertDatabaseMissing('sm_menus', ['route' => 'flow_disabled_module_menu']);
    }

    // =====================================================================
    // Role-based sidebar settings
    // =====================================================================

    public function test_role_based_sidebar_setting_can_be_enabled(): void
    {
        $admin = $this->makeSuperAdmin();

        $response = $this->actingAs($admin)->post('/menumanage/settings', [
            'role_based_sidebar' => [1 => 1],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_general_settings', [
            'school_id' => 1,
            'role_based_sidebar' => 1,
        ]);
    }

    public function test_role_based_sidebar_setting_can_be_disabled(): void
    {
        $admin = $this->makeSuperAdmin();

        $response = $this->actingAs($admin)->post('/menumanage/settings', [
            'role_based_sidebar' => [1 => 0],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_general_settings', [
            'school_id' => 1,
            'role_based_sidebar' => 0,
        ]);
    }

    // =====================================================================
    // Cache and school isolation
    // =====================================================================

    public function test_menu_changes_invalidate_permission_menu_cache(): void
    {
        $admin = $this->makeSuperAdmin();
        $section = $this->seedSection('Flow Cache Section');

        $cacheKey = permissionMenuCacheVersionKey(1);
        $before = (int) Cache::get($cacheKey, 1);

        $this->actingAs($admin)->post('/sidebar-manager/section-update', [
            'id' => $section->id,
            'name' => 'Flow Cache Section Updated',
            'role_name' => 'staff',
        ])->assertRedirect();

        $after = (int) Cache::get($cacheKey, 1);

        $this->assertGreaterThan($before, $after);
    }

    public function test_user_cannot_remove_another_schools_menu(): void
    {
        $admin = $this->makeSuperAdmin();
        $foreignSection = SmMenu::create([
            'name' => 'Flow Foreign Section',
            'route' => 'flow_foreign_section',
            'lang_name' => 'Flow Foreign Section',
            'role_id' => 1,
            'school_id' => 2,
            'menu_status' => 1,
            'permission_section' => 1,
            'position' => 1,
        ]);

        $this->actingAs($admin)->post('/sidebar-manager/remove-section', [
            'id' => $foreignSection->id,
            'role_name' => 'staff',
        ])->assertOk();

        $this->assertDatabaseHas('sm_menus', ['id' => $foreignSection->id, 'school_id' => 2]);
    }

    // =====================================================================
    // API stub
    // =====================================================================

    public function test_api_menumanage_requires_a_valid_token(): void
    {
        $this->getJson('/api/menumanage')->assertStatus(401);
    }

    public function test_api_menumanage_returns_authenticated_user_with_valid_token(): void
    {
        $admin = $this->makeSuperAdmin();
        $token = $admin->createToken('SidebarManagerFlowTest')->accessToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/menumanage')
            ->assertOk()
            ->assertJson(['id' => $admin->id]);
    }

    // =====================================================================
    // Helpers
    // =====================================================================

    private function makeSuperAdmin(): User
    {
        return User::factory()->create([
            'full_name' => 'Sidebar Flow Admin',
            'email' => 'sidebar-flow-admin@infixedu.com',
            'role_id' => 1,
            'school_id' => 1,
            'is_administrator' => 'yes',
            'active_status' => 1,
            'access_status' => 1,
        ]);
    }

    private function makeUser(int $roleId, string $email): User
    {
        return User::factory()->create([
            'full_name' => 'Sidebar Flow Role '.$roleId,
            'email' => $email,
            'role_id' => $roleId,
            'school_id' => 1,
            'is_administrator' => 'no',
            'active_status' => 1,
            'access_status' => 1,
        ]);
    }

    private function seedSection(string $name, int $position = 1, array $attributes = []): SmMenu
    {
        return SmMenu::create(array_merge([
            'name' => $name,
            'route' => Str::slug($name),
            'lang_name' => $name,
            'role_id' => 1,
            'school_id' => 1,
            'menu_status' => 1,
            'permission_section' => 1,
            'position' => $position,
            'parent_id' => null,
            'parent' => null,
            'ignore' => 0,
        ], $attributes));
    }

    private function seedMenu(string $name, SmMenu $section, int $position = 1, array $attributes = []): SmMenu
    {
        return SmMenu::create(array_merge([
            'name' => $name,
            'route' => Str::slug($name),
            'lang_name' => $name,
            'role_id' => 1,
            'school_id' => 1,
            'menu_status' => 1,
            'permission_section' => 0,
            'position' => $position,
            'parent_id' => $section->id,
            'parent' => $section->id,
            'ignore' => 0,
        ], $attributes));
    }

    private function seedDefaultMenu(array $attributes = []): void
    {
        DB::table('default_menus')->insert(array_merge([
            'name' => 'Flow Default Menu',
            'route' => 'flow_default_menu',
            'lang_name' => 'Flow Default Menu',
            'module' => null,
            'role_id' => 1,
            'school_id' => 1,
            'position' => 1,
            'menu_status' => 1,
            'permission_section' => 1,
            'parent_id' => null,
            'parent' => null,
            'ignore' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ], $attributes));
    }
}
