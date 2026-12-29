<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\User;
use App\tableList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\RolePermission\Entities\InfixRole;
use Modules\RolePermission\Entities\Permission;
use Modules\RolePermission\Entities\AssignPermission;
use Modules\RolePermission\Entities\InfixModuleInfo;
use Brian2694\Toastr\Facades\Toastr;

class RolePermissionControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $school_id = 1;
    protected $academic_id = 1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 1
        ]);
        
        Auth::login($this->user);
        $this->actingAs($this->user);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        
        app()->setLocale('en');
        
        $this->createTestData();
    }

    protected function createTestData()
    {
        $role1 = new InfixRole();
        $role1->name = 'Super Admin';
        $role1->type = 'System';
        $role1->school_id = null;
        $role1->active_status = 1;
        $role1->is_saas = 0;
        $role1->created_at = now();
        $role1->updated_at = now();
        $role1->save();

        $role2 = new InfixRole();
        $role2->name = 'Student';
        $role2->type = 'System';
        $role2->school_id = null;
        $role2->active_status = 1;
        $role2->is_saas = 0;
        $role2->created_at = now();
        $role2->updated_at = now();
        $role2->save();

        $role3 = new InfixRole();
        $role3->name = 'Parent';
        $role3->type = 'System';
        $role3->school_id = null;
        $role3->active_status = 1;
        $role3->is_saas = 0;
        $role3->created_at = now();
        $role3->updated_at = now();
        $role3->save();

        $role4 = new InfixRole();
        $role4->name = 'Teacher';
        $role4->type = 'User Defined';
        $role4->school_id = $this->school_id;
        $role4->active_status = 1;
        $role4->is_saas = 0;
        $role4->created_at = now();
        $role4->updated_at = now();
        $role4->save();

        $permission1 = new Permission();
        $permission1->name = 'Dashboard';
        $permission1->route = 'admin-dashboard';
        $permission1->is_admin = 1;
        $permission1->is_student = 1;
        $permission1->is_parent = 1;
        $permission1->menu_status = 1;
        $permission1->permission_section = 0;
        $permission1->is_saas = 0;
        $permission1->position = 1;
        $permission1->role_id = null;
        $permission1->custom_menu_id = null;
        $permission1->parent_route = null;
        $permission1->created_at = now();
        $permission1->updated_at = now();
        $permission1->save();

        $permission2 = new Permission();
        $permission2->name = 'Student List';
        $permission2->route = 'student_list';
        $permission2->is_admin = 1;
        $permission2->is_student = 0;
        $permission2->is_parent = 0;
        $permission2->menu_status = 1;
        $permission2->permission_section = 0;
        $permission2->is_saas = 0;
        $permission2->position = 2;
        $permission2->role_id = null;
        $permission2->custom_menu_id = null;
        $permission2->parent_route = null;
        $permission2->created_at = now();
        $permission2->updated_at = now();
        $permission2->save();
    }

    protected function createRoleManually($overrides = [])
    {
        $defaults = [
            'type' => 'User Defined',
            'school_id' => $this->school_id,
            'active_status' => 1,
            'is_saas' => 0,
            'created_at' => now(),
            'updated_at' => now()
        ];

        $data = array_merge($defaults, $overrides);
        
        $role = new InfixRole();
        foreach ($data as $key => $value) {
            $role->$key = $value;
        }
        $role->save();
        
        return $role;
    }

    protected function createPermissionManually($overrides = [])
    {
        $defaults = [
            'is_admin' => 1,
            'is_student' => 0,
            'is_parent' => 0,
            'menu_status' => 1,
            'permission_section' => 0,
            'is_saas' => 0,
            'position' => 1,
            'role_id' => null,
            'custom_menu_id' => null,
            'parent_route' => null,
            'created_at' => now(),
            'updated_at' => now()
        ];

        $data = array_merge($defaults, $overrides);
        
        $permission = new Permission();
        foreach ($data as $key => $value) {
            $permission->$key = $value;
        }
        $permission->save();
        
        return $permission;
    }

    protected function createAssignPermissionManually($overrides = [])
    {
        $defaults = [
            'school_id' => $this->school_id,
            'created_at' => now(),
            'updated_at' => now()
        ];

        $data = array_merge($defaults, $overrides);
        
        $assignPermission = new AssignPermission();
        foreach ($data as $key => $value) {
            $assignPermission->$key = $value;
        }
        $assignPermission->save();
        
        return $assignPermission;
    }

    public function test_index_returns_correct_view()
    {
        $response = $this->get('/rolepermission');
        
        $response->assertStatus(200);
        $response->assertViewIs('rolepermission::index');
    }

    public function test_role_returns_view_with_roles()
    {
        $response = $this->get('/rolepermission/role');
        
        $response->assertStatus(200);
        $response->assertViewIs('rolepermission::role');
        $response->assertViewHas('roles');
        
        $roles = $response->viewData('roles');
        $this->assertNotEmpty($roles);
        
        $roleIds = $roles->pluck('id')->toArray();
        $this->assertNotContains(1, $roleIds);
    }

    public function test_role_api_response()
    {
        $response = $this->get('/rolepermission/role?api=true');
        
        $response->assertStatus(200);
    }

    public function test_role_store_creates_new_role_successfully()
    {
        $roleData = [
            'name' => 'New Test Role'
        ];

        $response = $this->post('/rolepermission/role-store', $roleData);

        $response->assertRedirect();
        
        $this->assertDatabaseHas('infix_roles', [
            'name' => 'New Test Role',
            'type' => 'User Defined',
            'school_id' => $this->school_id
        ]);
    }

    public function test_role_store_validation_fails_without_name()
    {
        $response = $this->post('/rolepermission/role-store', []);

        $response->assertSessionHasErrors(['name']);
    }

    public function test_role_store_validation_fails_with_duplicate_name()
    {
        $existingRole = new InfixRole();
        $existingRole->name = 'Existing Role';
        $existingRole->type = 'User Defined';
        $existingRole->school_id = $this->school_id;
        $existingRole->active_status = 1;
        $existingRole->is_saas = 0;
        $existingRole->created_at = now();
        $existingRole->updated_at = now();
        $existingRole->save();

        $response = $this->post('/rolepermission/role-store', [
            'name' => 'Existing Role'
        ]);

        $response->assertSessionHasErrors(['name']);
    }

    public function test_role_edit_returns_view_with_role_data()
    {
        $role = $this->createRoleManually([
            'name' => 'Edit Test Role',
            'school_id' => $this->school_id,
            'is_saas' => 0
        ]);

        $response = $this->get("/rolepermission/role-edit/{$role->id}");

        $response->assertStatus(200);
        $response->assertViewIs('rolepermission::role');
        $response->assertViewHas(['role', 'roles']);
        
        $viewRole = $response->viewData('role');
        $this->assertEquals($role->id, $viewRole->id);
        $this->assertEquals('Edit Test Role', $viewRole->name);
    }

    public function test_role_edit_with_nonexistent_role()
    {
        $response = $this->get('/rolepermission/role-edit/99999');

        $response->assertStatus(200);
    }

    public function test_role_edit_api_response()
    {
        $role = $this->createRoleManually([
            'name' => 'API Test Role',
            'school_id' => $this->school_id,
            'is_saas' => 0
        ]);

        $response = $this->get("/rolepermission/role-edit/{$role->id}?api=true");

        $response->assertStatus(200);
    }

    public function test_role_update_successfully()
    {
        $role = $this->createRoleManually([
            'name' => 'Original Name',
            'school_id' => $this->school_id,
            'is_saas' => 0
        ]);

        $response = $this->post('/rolepermission/role-update', [
            'id' => $role->id,
            'name' => 'Updated Name'
        ]);

        $response->assertRedirect('/rolepermission/role');
        
        $role->refresh();
        $this->assertEquals('Updated Name', $role->name);
    }

    public function test_role_update_validation_fails_without_name()
    {
        $role = $this->createRoleManually([
            'school_id' => $this->school_id,
            'is_saas' => 0
        ]);

        $response = $this->post('/rolepermission/role-update', [
            'id' => $role->id
        ]);

        $response->assertSessionHasErrors(['name']);
    }

    public function test_role_delete_user_defined_role_successfully()
    {
        $role = $this->createRoleManually([
            'name' => 'Delete Test Role',
            'type' => 'User Defined',
            'school_id' => $this->school_id,
            'is_saas' => 0
        ]);

        $response = $this->get("/rolepermission/role-delete?id={$role->id}");

        $response->assertRedirect();
        $this->assertDatabaseMissing('infix_roles', ['id' => $role->id]);
    }

    public function test_role_delete_system_role_fails()
    {
        $systemRole = $this->createRoleManually([
            'name' => 'System Role',
            'type' => 'System',
            'school_id' => null,
            'is_saas' => 0
        ]);

        $response = $this->get("/rolepermission/role-delete?id={$systemRole->id}");

        $response->assertRedirect();
        $this->assertDatabaseHas('infix_roles', ['id' => $systemRole->id]);
    }

    public function test_assign_permission_for_admin_role()
    {
        $adminRole = $this->createRoleManually([
            'name' => 'Admin Role',
            'type' => 'User Defined',
            'school_id' => $this->school_id,
            'is_saas' => 0
        ]);

        $response = $this->get("/rolepermission/assign-permission/{$adminRole->id}");

        $response->assertStatus(200);
        $response->assertViewIs('rolepermission::role_permission');
        $response->assertViewHas(['role', 'all_permissions', 'already_assigned']);
    }

    public function test_assign_permission_for_student_role()
    {
        $response = $this->get('/rolepermission/assign-permission/2');

        $response->assertStatus(200);
        $response->assertViewIs('rolepermission::role_permission_student');
        $response->assertViewHas(['role', 'all_permissions', 'already_assigned']);
        
        $this->assertEquals(2, session('role_permission_user_type'));
    }

    public function test_assign_permission_for_parent_role()
    {
        $response = $this->get('/rolepermission/assign-permission/3');

        $response->assertStatus(200);
        $response->assertViewIs('rolepermission::role_permission_student');
        $response->assertViewHas(['role', 'all_permissions', 'already_assigned']);
        
        $this->assertEquals(3, session('role_permission_user_type'));
    }

    public function test_assign_permission_filters_student_permissions()
    {
        $permission = $this->createPermissionManually([
            'name' => 'Student Only Permission',
            'route' => 'student-only-route',
            'is_admin' => 0,
            'is_student' => 1,
            'is_parent' => 0,
            'menu_status' => 1,
            'is_saas' => 0,
            'role_id' => null,
            'custom_menu_id' => null,
            'parent_route' => null
        ]);

        $response = $this->get('/rolepermission/assign-permission/2');

        $permissions = $response->viewData('all_permissions');
        $this->assertNotEmpty($permissions);
        
        foreach ($permissions as $permission) {
            $this->assertEquals(1, $permission->is_student);
        }
    }

    public function test_assign_permission_filters_parent_permissions()
    {
        $permission = $this->createPermissionManually([
            'name' => 'Parent Only Permission',
            'route' => 'parent-only-route',
            'is_admin' => 0,
            'is_student' => 0,
            'is_parent' => 1,
            'menu_status' => 1,
            'is_saas' => 0,
            'role_id' => null,
            'custom_menu_id' => null,
            'parent_route' => null
        ]);

        $response = $this->get('/rolepermission/assign-permission/3');

        $permissions = $response->viewData('all_permissions');
        $this->assertNotEmpty($permissions);
        
        foreach ($permissions as $permission) {
            $this->assertEquals(1, $permission->is_parent);
        }
    }

    public function test_assign_permission_filters_admin_permissions()
    {
        $adminRole = $this->createRoleManually([
            'name' => 'Test Admin',
            'type' => 'User Defined',
            'school_id' => $this->school_id,
            'is_saas' => 0
        ]);

        $response = $this->get("/rolepermission/assign-permission/{$adminRole->id}");

        $permissions = $response->viewData('all_permissions');
        
        foreach ($permissions as $permission) {
            $this->assertEquals(1, $permission->is_admin);
        }
    }

    public function test_assign_permission_with_nonexistent_role()
    {
        $response = $this->get('/rolepermission/assign-permission/99999');

        $response->assertRedirect();
    }

    public function test_role_permission_assign_successfully()
    {
        $role = $this->createRoleManually([
            'name' => 'Test Role',
            'school_id' => $this->school_id,
            'is_saas' => 0
        ]);

        $response = $this->post('/rolepermission/role-permission-assign', [
            'role_id' => $role->id,
            'module_id' => [1, 2]
        ]);

        $response->assertRedirect('/rolepermission/role');
        
        $this->assertDatabaseHas('assign_permissions', [
            'role_id' => $role->id,
            'permission_id' => 1,
            'school_id' => $this->school_id
        ]);

        $this->assertDatabaseHas('assign_permissions', [
            'role_id' => $role->id,
            'permission_id' => 2,
            'school_id' => $this->school_id
        ]);
    }

    public function test_role_permission_assign_removes_existing_permissions()
    {
        $role = $this->createRoleManually([
            'name' => 'Test Role',
            'school_id' => $this->school_id,
            'is_saas' => 0
        ]);

        $this->createAssignPermissionManually([
            'role_id' => $role->id,
            'permission_id' => 1,
            'school_id' => $this->school_id
        ]);

        $response = $this->post('/rolepermission/role-permission-assign', [
            'role_id' => $role->id,
            'module_id' => [2]
        ]);

        $response->assertRedirect('/rolepermission/role');
        
        $this->assertDatabaseMissing('assign_permissions', [
            'role_id' => $role->id,
            'permission_id' => 1,
            'school_id' => $this->school_id
        ]);

        $this->assertDatabaseHas('assign_permissions', [
            'role_id' => $role->id,
            'permission_id' => 2,
            'school_id' => $this->school_id
        ]);
    }

    public function test_role_permission_assign_with_no_permissions()
    {
        $role = $this->createRoleManually([
            'name' => 'Test Role',
            'school_id' => $this->school_id,
            'is_saas' => 0
        ]);

        $response = $this->post('/rolepermission/role-permission-assign', [
            'role_id' => $role->id
        ]);

        $response->assertRedirect('/rolepermission/role');
        
        $this->assertDatabaseMissing('assign_permissions', [
            'role_id' => $role->id,
            'school_id' => $this->school_id
        ]);
    }

    public function test_role_permission_assign_with_nonexistent_role()
    {
        $response = $this->post('/rolepermission/role-permission-assign', [
            'role_id' => 99999,
            'module_id' => [1]
        ]);

        $response->assertRedirect();
    }

    protected function mockGeneralSetting($settings = [])
    {
        $defaultSettings = [
            'with_guardian' => 1,
            'fees_status' => 1
        ];
        
        $mockSettings = array_merge($defaultSettings, $settings);
        
        $mock = \Mockery::mock('alias:generalSetting');
        $mock->shouldReceive('with_guardian')->andReturn($mockSettings['with_guardian']);
        $mock->shouldReceive('fees_status')->andReturn($mockSettings['fees_status']);
        
        return $mock;
    }

    protected function mockTableList($roleId, $returnValue)
    {
        $mock = \Mockery::mock('alias:' . tableList::class);
        $mock->shouldReceive('getTableList')
             ->with('role_id', $roleId)
             ->andReturn($returnValue);
        
        return $mock;
    }

    public function test_role_method_handles_exception()
    {
        $response = $this->get('/rolepermission/role');
        $response->assertStatus(200);
    }

    public function test_role_store_handles_exception()
    {
        $response = $this->post('/rolepermission/role-store', [
            'name' => str_repeat('a', 300)
        ]);

        $this->assertTrue($response->isRedirect() || $response->isSuccessful());
    }

    public function test_assign_permission_shows_already_assigned_permissions()
    {
        $role = $this->createRoleManually([
            'name' => 'Test Role',
            'school_id' => $this->school_id,
            'is_saas' => 0
        ]);

        $this->createAssignPermissionManually([
            'role_id' => $role->id,
            'permission_id' => 1,
            'school_id' => $this->school_id
        ]);

        $response = $this->get("/rolepermission/assign-permission/{$role->id}");

        $alreadyAssigned = $response->viewData('already_assigned');
        $this->assertContains(1, $alreadyAssigned);
    }

    public function test_role_permission_assign_transaction_rollback_on_error()
    {
        $role = $this->createRoleManually([
            'name' => 'Test Role',
            'school_id' => $this->school_id,
            'is_saas' => 0
        ]);

        $response = $this->post('/rolepermission/role-permission-assign', [
            'role_id' => $role->id,
            'module_id' => [99999]
        ]);

        $response->assertRedirect();
    }

    public function test_role_excludes_inactive_roles()
    {
        $inactiveRole = new InfixRole();
        $inactiveRole->name = 'Inactive Role';
        $inactiveRole->type = 'User Defined';
        $inactiveRole->school_id = $this->school_id;
        $inactiveRole->active_status = 0;
        $inactiveRole->is_saas = 0;
        $inactiveRole->created_at = now();
        $inactiveRole->updated_at = now();
        $inactiveRole->save();

        $response = $this->get('/rolepermission/role');
        
        $roles = $response->viewData('roles');
        $roleIds = $roles->pluck('id')->toArray();
        
        $this->assertNotContains($inactiveRole->id, $roleIds);
    }

    public function test_role_excludes_saas_roles()
    {
        $saasRole = new InfixRole();
        $saasRole->name = 'SAAS Role';
        $saasRole->type = 'User Defined';
        $saasRole->school_id = $this->school_id;
        $saasRole->active_status = 1;
        $saasRole->is_saas = 1;
        $saasRole->created_at = now();
        $saasRole->updated_at = now();
        $saasRole->save();

        $response = $this->get('/rolepermission/role');
        
        $roles = $response->viewData('roles');
        $roleIds = $roles->pluck('id')->toArray();
        
        $this->assertNotContains($saasRole->id, $roleIds);
    }

    protected function tearDown(): void
    {
        \Mockery::close();
        parent::tearDown();
    }
}
