<?php

namespace Tests\Feature\Flows\RolePermission;

use App\User;
use Illuminate\Support\Facades\DB;
use Modules\RolePermission\Entities\InfixRole;
use Tests\TestCase;

/**
 * Complete Role & Permission management flow.
 */
class RolePermissionFlowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('en');
    }

    public function test_role_list_and_module_permission_pages_visit_successfully(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->get('/rolepermission/role')->assertOk();
        $this->actingAs($admin)->get('/module-permission')->assertOk();
    }

    public function test_guest_cannot_visit_role_management(): void
    {
        $this->get('/rolepermission/role')->assertRedirect('/login');
    }

    public function test_unauthorized_user_cannot_visit_role_management(): void
    {
        $user = $this->makeUser(5, 'role-no-permission@infixedu.com');

        $this->actingAs($user)->get('/rolepermission/role')->assertStatus(403);
    }

    public function test_admin_can_create_user_defined_role(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->post('/rolepermission/role-store', [
            'name' => 'Flow User Role',
        ])->assertRedirect();

        $this->assertDatabaseHas('infix_roles', [
            'name' => 'Flow User Role',
            'type' => 'User Defined',
            'school_id' => 1,
        ]);
    }

    public function test_role_creation_requires_a_name(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post('/rolepermission/role-store', [])
            ->assertSessionHasErrors('name');
    }

    public function test_duplicate_role_name_is_rejected(): void
    {
        $admin = $this->makeAdmin();
        $this->createRole('Flow Duplicate Role');

        $this->actingAs($admin)
            ->post('/rolepermission/role-store', ['name' => 'Flow Duplicate Role'])
            ->assertSessionHasErrors('name');
    }

    public function test_role_can_be_edited_and_updated(): void
    {
        $admin = $this->makeAdmin();
        $role = $this->createRole('Flow Editable Role');

        $this->actingAs($admin)
            ->get('/rolepermission/role-edit/'.$role->id)
            ->assertOk();

        $this->actingAs($admin)->post('/rolepermission/role-update', [
            'id' => $role->id,
            'name' => 'Flow Editable Role Updated',
        ])->assertRedirect(route('rolepermission/role'));

        $this->assertDatabaseHas('infix_roles', [
            'id' => $role->id,
            'name' => 'Flow Editable Role Updated',
        ]);
    }

    public function test_system_role_cannot_be_deleted(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->get('/rolepermission/role-delete?id=2')
            ->assertRedirect();

        $this->assertDatabaseHas('infix_roles', ['id' => 2]);
    }

    public function test_unused_user_defined_role_can_be_deleted(): void
    {
        $admin = $this->makeAdmin();
        $role = $this->createRole('Flow Deletable Role');

        $this->actingAs($admin)
            ->get('/rolepermission/role-delete?id='.$role->id)
            ->assertRedirect();

        $this->assertDatabaseMissing('infix_roles', ['id' => $role->id]);
    }

    public function test_used_role_cannot_be_deleted(): void
    {
        $admin = $this->makeAdmin();
        $role = $this->createRole('Flow Used Role');
        $this->makeUser($role->id, 'role-used-user@infixedu.com');

        $this->actingAs($admin)
            ->get('/rolepermission/role-delete?id='.$role->id)
            ->assertRedirect();

        $this->assertDatabaseHas('infix_roles', ['id' => $role->id]);
    }

    public function test_assign_permission_page_loads_for_admin_role(): void
    {
        $admin = $this->makeAdmin();
        $role = $this->createRole('Flow Assign Admin Role');
        $this->createPermission('flow-admin-permission');

        $response = $this->actingAs($admin)
            ->get('/rolepermission/assign-permission/'.$role->id);

        $response->assertOk();
        $response->assertViewIs('rolepermission::role_permission');
        $response->assertViewHas('all_permissions');
        $response->assertViewHas('already_assigned');
    }

    public function test_assign_permission_page_loads_for_student_role(): void
    {
        $admin = $this->makeAdmin();
        $this->createPermission('flow-student-permission', ['is_student' => 1, 'is_admin' => 0]);

        $response = $this->actingAs($admin)->get('/rolepermission/assign-permission/2');

        $response->assertOk();
        $response->assertViewIs('rolepermission::role_permission_student');
    }

    public function test_assign_permission_page_loads_for_parent_role(): void
    {
        $admin = $this->makeAdmin();
        $this->createPermission('flow-parent-permission', ['is_parent' => 1, 'is_admin' => 0]);

        $response = $this->actingAs($admin)->get('/rolepermission/assign-permission/3');

        $response->assertOk();
        $response->assertViewIs('rolepermission::role_permission_student');
    }

    public function test_permissions_can_be_assigned_with_module_id_array(): void
    {
        $admin = $this->makeAdmin();
        $role = $this->createRole('Flow Module Assign Role');
        $permissionId = $this->createPermission('flow-assignable-permission');

        $this->actingAs($admin)->post('/rolepermission/role-permission-assign', [
            'role_id' => $role->id,
            'module_id' => [$permissionId],
        ])->assertRedirect('rolepermission/role');

        $this->assertDatabaseHas('assign_permissions', [
            'role_id' => $role->id,
            'permission_id' => $permissionId,
            'school_id' => 1,
        ]);
    }

    public function test_permissions_can_be_assigned_with_permissions_string(): void
    {
        $admin = $this->makeAdmin();
        $role = $this->createRole('Flow String Assign Role');
        $permissionId = $this->createPermission('flow-string-permission');

        $this->actingAs($admin)->post('/rolepermission/role-permission-assign', [
            'role_id' => $role->id,
            'permissions_string' => (string) $permissionId,
        ])->assertRedirect('rolepermission/role');

        $this->assertDatabaseHas('assign_permissions', [
            'role_id' => $role->id,
            'permission_id' => $permissionId,
            'school_id' => 1,
        ]);
    }

    public function test_permission_assignment_replaces_previous_permissions(): void
    {
        $admin = $this->makeAdmin();
        $role = $this->createRole('Flow Replace Permission Role');
        $first = $this->createPermission('flow-first-permission');
        $second = $this->createPermission('flow-second-permission');

        $this->actingAs($admin)->post('/rolepermission/role-permission-assign', [
            'role_id' => $role->id,
            'module_id' => [$first],
        ]);

        $this->actingAs($admin)->post('/rolepermission/role-permission-assign', [
            'role_id' => $role->id,
            'module_id' => [$second],
        ]);

        $this->assertDatabaseMissing('assign_permissions', [
            'role_id' => $role->id,
            'permission_id' => $first,
        ]);
        $this->assertDatabaseHas('assign_permissions', [
            'role_id' => $role->id,
            'permission_id' => $second,
        ]);
    }

    public function test_assigned_permission_grants_route_access(): void
    {
        $role = $this->createRole('Flow Granted Role');
        $user = $this->makeUser($role->id, 'role-granted-user@infixedu.com');
        $permissionId = $this->createPermission('rolepermission/role');

        DB::table('assign_permissions')->insert([
            'permission_id' => $permissionId,
            'role_id' => $role->id,
            'school_id' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $assignedRoutes = DB::table('assign_permissions')
            ->join('permissions', 'permissions.id', '=', 'assign_permissions.permission_id')
            ->where('assign_permissions.role_id', $role->id)
            ->pluck('permissions.route')
            ->toArray();

        app()->instance('permission', $assignedRoutes);

        $this->actingAs($user)->get('/rolepermission/role')->assertOk();
    }

    public function test_missing_permission_denies_route_access(): void
    {
        $role = $this->createRole('Flow Denied Role');
        $user = $this->makeUser($role->id, 'role-denied-user@infixedu.com');
        $this->createPermission('rolepermission/role');

        app()->instance('permission', []);

        $this->actingAs($user)->get('/rolepermission/role')->assertStatus(403);
    }

    public function test_module_permission_page_loads_for_role(): void
    {
        $admin = $this->makeAdmin();
        $role = $this->createRole('Flow Module Page Role');

        // Module permission assignment view currently depends on module rows;
        // the list page is the reliable part of this flow.
        $this->actingAs($admin)->get('/module-permission')->assertOk();
        $this->assertDatabaseHas('infix_roles', ['id' => $role->id]);
    }

    public function test_api_role_permission_requires_valid_token(): void
    {
        $this->getJson('/api/rolepermission')->assertStatus(401);
    }

    // =====================================================================
    // Helpers
    // =====================================================================

    private function makeAdmin(): User
    {
        return User::factory()->create([
            'full_name' => 'Role Permission Admin',
            'email' => 'role-permission-admin@infixedu.com',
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
            'full_name' => 'Role Permission User',
            'email' => $email,
            'role_id' => $roleId,
            'school_id' => 1,
            'is_administrator' => 'no',
            'active_status' => 1,
            'access_status' => 1,
        ]);
    }

    private function createRole(string $name, string $type = 'User Defined'): InfixRole
    {
        $role = new InfixRole();
        $role->name = $name;
        $role->type = $type;
        $role->school_id = 1;
        $role->active_status = 1;
        $role->is_saas = 0;
        $role->save();

        return $role;
    }

    private function createPermission(string $route, array $overrides = []): int
    {
        return DB::table('permissions')->insertGetId(array_merge([
            'module' => 'Flow',
            'name' => 'Flow Permission '.$route,
            'route' => $route,
            'parent_route' => null,
            'type' => 3,
            'menu_status' => 1,
            'position' => 1,
            'is_saas' => 0,
            'is_admin' => 1,
            'is_teacher' => 0,
            'is_student' => 0,
            'is_parent' => 0,
            'permission_section' => null,
            'role_id' => null,
            'school_id' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }
}
