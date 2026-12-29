<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\StudentRecord;
use App\Models\SmClass;
use App\Models\SmSection;
use App\Models\SmStudent;
use App\Models\SmStaff;
use App\Models\SmParent;
use App\User;
use Modules\RolePermission\Entities\InfixRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Brian2694\Toastr\Facades\Toastr;

class SmLoginAccessControlControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $school_id = 1;
    protected $academic_id = 1;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create test user and authenticate
        $this->user = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 1 // Admin role
        ]);
        
        Auth::login($this->user);
        $this->actingAs($this->user);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');
        
        // Create required test data
        $this->createTestData();
    }

    protected function createTestData()
    {
        // Create classes and sections
        SmClass::factory()->create(['id' => 1, 'class_name' => 'Class 1', 'school_id' => $this->school_id]);
        SmClass::factory()->create(['id' => 2, 'class_name' => 'Class 2', 'school_id' => $this->school_id]);
        
        SmSection::factory()->create(['id' => 1, 'section_name' => 'Section A', 'school_id' => $this->school_id]);
        SmSection::factory()->create(['id' => 2, 'section_name' => 'Section B', 'school_id' => $this->school_id]);

        // Create roles (excluding admin role id=1 and parent role id=3)
        $role1 = new InfixRole();
        $role1->name = 'Student';
        $role1->type = 'System';  
        $role1->school_id = null;
        $role1->is_saas = 0;
        $role1->save();
        
        $role2 = new InfixRole();
        $role2->name = 'Teacher';
        $role2->type = 'School';  
        $role2->school_id = $this->school_id;
        $role2->is_saas = 0;
        $role2->save();

        $role3 = new InfixRole();
        $role3->name = 'Staff';
        $role3->type = 'School';  
        $role3->school_id = $this->school_id;
        $role3->is_saas = 0;
        $role3->save();
    }

    protected function createStudentWithNullForeignKeys($overrides = [])
    {
        $defaults = [
            'dormitory_id' => null,
            'room_id' => null,
            'vechile_id' => null,
            'student_category_id' => null,
            'session_id' => null,
            'bloodgroup_id' => null,
            'religion_id' => null,
            'gender_id' => null,
        ];
        
        return SmStudent::factory()->create(array_merge($defaults, $overrides));
    }

    // Tests for loginAccessControl method
    public function test_login_access_control_returns_view_with_data()
    {
        $response = $this->get('/login-access-control');
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.systemSettings.login_access_control');
        $response->assertViewHas(['roles', 'classes']);
        
        $viewData = $response->viewData('roles');
        $this->assertNotEmpty($viewData);
    }

    public function test_login_access_control_excludes_admin_and_parent_roles()
    {
        $response = $this->get('/login-access-control');
        
        $roles = $response->viewData('roles');
        $roleIds = $roles->pluck('id')->toArray();
        
        $this->assertNotContains(1, $roleIds); // Admin role excluded
        $this->assertNotContains(3, $roleIds); // Parent role excluded
    }

    // Tests for searchUser method - Validation
    public function test_search_user_requires_role_field()
    {
        $response = $this->post('/login-access-control', [
            // Missing 'role' field
            'class' => 1,
            'section' => 1
        ]);
        
        $response->assertSessionHasErrors(['role']);
    }

    public function test_search_user_with_valid_role_field()
    {
        $response = $this->post('/login-access-control', [
            'role' => 2, // Student role
            'class' => 1
        ]);
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.systemSettings.login_access_control');
    }

    // Tests for searchUser method - Student role (role = 2)
    public function test_search_user_for_students_without_university_module()
    {
        // Create student users
        $studentUser1 = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 2,
            'access_status' => 1
        ]);
        
        $studentUser2 = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 2,
            'access_status' => 0
        ]);

        // Create parent users
        $parentUser1 = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 3
        ]);

        // Create parents
        $parent1 = SmParent::factory()->create([
            'user_id' => $parentUser1->id,
            'school_id' => $this->school_id
        ]);

        // Create students with null foreign keys
        $student1 = $this->createStudentWithNullForeignKeys([
            'user_id' => $studentUser1->id,
            'school_id' => $this->school_id,
            'active_status' => 1,
            'class_id' => 1,
            'section_id' => 1,
            'parent_id' => $parent1->id,
            'academic_id' => $this->academic_id,
        ]);

        $student2 = $this->createStudentWithNullForeignKeys([
            'user_id' => $studentUser2->id,
            'school_id' => $this->school_id,
            'active_status' => 1,
            'class_id' => 1,
            'section_id' => 1,
            'parent_id' => $parent1->id,
            'academic_id' => $this->academic_id,
        ]);

        // Create student records manually
        $studentRecord1 = new \App\Models\StudentRecord();
        $studentRecord1->student_id = $student1->id;
        $studentRecord1->class_id = 1;
        $studentRecord1->section_id = 1;
        $studentRecord1->school_id = $this->school_id;
        $studentRecord1->academic_id = $this->academic_id;
        $studentRecord1->is_promote = 0;
        $studentRecord1->save();

        $studentRecord2 = new \App\Models\StudentRecord();
        $studentRecord2->student_id = $student2->id;
        $studentRecord2->class_id = 1;
        $studentRecord2->section_id = 1;
        $studentRecord2->school_id = $this->school_id;
        $studentRecord2->academic_id = $this->academic_id;
        $studentRecord2->is_promote = 0;
        $studentRecord2->save();

        $response = $this->post('/login-access-control', [
            'role' => 2,
            'class' => 1,
            'section' => 1
        ]);
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.systemSettings.login_access_control');
        $response->assertViewHas(['students', 'role', 'roles', 'classes', 'class', 'section']);
        
        $students = $response->viewData('students');
        $this->assertCount(2, $students);
    }

    public function test_search_user_for_students_with_class_filter_only()
    {
        $studentUser = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 2
        ]);

        $parentUser = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 3
        ]);

        $parent = SmParent::factory()->create([
            'user_id' => $parentUser->id,
            'school_id' => $this->school_id
        ]);

        $student = $this->createStudentWithNullForeignKeys([
            'user_id' => $studentUser->id,
            'school_id' => $this->school_id,
            'active_status' => 1,
            'class_id' => 1,
            'section_id' => 1,
            'parent_id' => $parent->id,
            'academic_id' => $this->academic_id,
        ]);

        $studentRecord = new \App\Models\StudentRecord();
        $studentRecord->student_id = $student->id;
        $studentRecord->class_id = 1;
        $studentRecord->section_id = 1;
        $studentRecord->school_id = $this->school_id;
        $studentRecord->academic_id = $this->academic_id;
        $studentRecord->is_promote = 0;
        $studentRecord->save();

        $response = $this->post('/login-access-control', [
            'role' => 2,
            'class' => 1
            // No section specified
        ]);
        
        $response->assertStatus(200);
        $response->assertViewHas('students');
    }

    public function test_search_user_for_students_with_shift_filter()
    {
        $studentUser = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 2
        ]);

        $parentUser = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 3
        ]);

        $parent = SmParent::factory()->create([
            'user_id' => $parentUser->id,
            'school_id' => $this->school_id
        ]);

        $student = $this->createStudentWithNullForeignKeys([
            'user_id' => $studentUser->id,
            'school_id' => $this->school_id,
            'active_status' => 1,
            'class_id' => 1,
            'section_id' => 1,
            'parent_id' => $parent->id,
            'academic_id' => $this->academic_id,
        ]);

        $studentRecord = new \App\Models\StudentRecord();
        $studentRecord->student_id = $student->id;
        $studentRecord->class_id = 1;
        $studentRecord->section_id = 1;
        $studentRecord->school_id = $this->school_id;
        $studentRecord->academic_id = $this->academic_id;
        $studentRecord->is_promote = 0;
        $studentRecord->save();

        $response = $this->post('/login-access-control', [
            'role' => 2,
            'class' => 1,
            'section' => 1,
            'shift' => 1
        ]);
        
        $response->assertStatus(200);
        $response->assertViewHas(['shift_id']);
        $this->assertEquals(1, $response->viewData('shift_id'));
    }

    // Tests for searchUser method - Parent role (role = 3)
    public function test_search_user_for_parents()
    {
        // Create parent users
        $parentUser1 = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 3
        ]);
        
        $parentUser2 = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 3
        ]);

        // Create parents
        SmParent::factory()->create([
            'user_id' => $parentUser1->id,
            'school_id' => $this->school_id,
            'active_status' => 1
        ]);

        SmParent::factory()->create([
            'user_id' => $parentUser2->id,
            'school_id' => $this->school_id,
            'active_status' => 1
        ]);

        $response = $this->post('/login-access-control', [
            'role' => '3' // Parent role as string
        ]);
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.systemSettings.login_access_control');
        $response->assertViewHas(['parents', 'role', 'roles', 'classes']);
        
        $parents = $response->viewData('parents');
        $this->assertCount(2, $parents);
        $this->assertEquals('3', $response->viewData('role'));
    }

    public function test_search_user_for_parents_excludes_inactive()
    {
        $parentUser = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 3
        ]);

        SmParent::factory()->create([
            'user_id' => $parentUser->id,
            'school_id' => $this->school_id,
            'active_status' => 0 // Inactive parent
        ]);

        $response = $this->post('/login-access-control', [
            'role' => '3'
        ]);
        
        $parents = $response->viewData('parents');
        $this->assertCount(0, $parents);
    }

    // Tests for searchUser method - Staff role
    public function test_search_user_for_staff_with_role_id()
    {
        $staffUser1 = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 4
        ]);
        
        $staffUser2 = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 4
        ]);

        SmStaff::factory()->create([
            'user_id' => $staffUser1->id,
            'school_id' => $this->school_id,
            'role_id' => 4
        ]);

        SmStaff::factory()->create([
            'user_id' => $staffUser2->id,
            'school_id' => $this->school_id,
            'role_id' => 4
        ]);

        $response = $this->post('/login-access-control', [
            'role' => 4 // Teacher role
        ]);
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.systemSettings.login_access_control');
        $response->assertViewHas(['staffs', 'role', 'roles', 'classes']);
        
        $staffs = $response->viewData('staffs');
        $this->assertCount(2, $staffs);
    }

    public function test_search_user_for_staff_with_previous_role_id()
    {
        $staffUser = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 5
        ]);

        SmStaff::factory()->create([
            'user_id' => $staffUser->id,
            'school_id' => $this->school_id,
            'role_id' => 5,
            'previous_role_id' => 4 // Previously was teacher
        ]);

        $response = $this->post('/login-access-control', [
            'role' => 4 // Searching for teacher role
        ]);
        
        $staffs = $response->viewData('staffs');
        $this->assertCount(1, $staffs);
    }

    // Tests for loginAccessPermission method
    public function test_login_access_permission_enable_access()
    {
        $user = User::factory()->create([
            'school_id' => $this->school_id,
            'access_status' => 0
        ]);

        $response = $this->get('/login-access-permission?id=' . $user->id . '&status=on');
        
        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'on',
            'users' => 1
        ]);
        
        $user->refresh();
        $this->assertEquals(1, $user->access_status);
    }

    public function test_login_access_permission_disable_access()
    {
        $user = User::factory()->create([
            'school_id' => $this->school_id,
            'access_status' => 1
        ]);

        $response = $this->get('/login-access-permission?id=' . $user->id . '&status=off');
        
        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'off',
            'users' => 0
        ]);
        
        $user->refresh();
        $this->assertEquals(0, $user->access_status);
    }

    // Tests for loginPasswordDefault method
    public function test_login_password_default_success()
    {
        $user = User::factory()->create([
            'school_id' => $this->school_id,
            'password' => Hash::make('oldpassword')
        ]);

        $response = $this->get('/login-password-reset?id=' . $user->id);
        
        $response->assertStatus(200);
        $response->assertJson([
            'op' => true,
            'msg' => 'Success'
        ]);
        
        $user->refresh();
        $this->assertTrue(Hash::check('123456', $user->password));
    }

    // Tests for edge cases and error handling
    public function test_search_user_for_students_with_no_class_specified()
    {
        $response = $this->post('/login-access-control', [
            'role' => 2
            // No class specified
        ]);
        
        $response->assertStatus(200);
        $response->assertViewHas('students');
    }

    public function test_search_user_for_students_with_inactive_status()
    {
        $studentUser = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 2
        ]);

        $parentUser = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 3
        ]);

        $parent = SmParent::factory()->create([
            'user_id' => $parentUser->id,
            'school_id' => $this->school_id
        ]);

        $this->createStudentWithNullForeignKeys([
            'user_id' => $studentUser->id,
            'school_id' => $this->school_id,
            'active_status' => 0, // Inactive student
            'class_id' => 1,
            'section_id' => 1,
            'parent_id' => $parent->id,
            'academic_id' => $this->academic_id,
        ]);

        $response = $this->post('/login-access-control', [
            'role' => 2,
            'class' => 1
        ]);
        
        $students = $response->viewData('students');
        $this->assertCount(0, $students); // Should exclude inactive students
    }

    public function test_login_access_permission_handles_null_status()
    {
        $user = User::factory()->create([
            'school_id' => $this->school_id,
            'access_status' => 1
        ]);

        $response = $this->get('/login-access-permission?id=' . $user->id);
        
        $response->assertStatus(200);
        $user->refresh();
        $this->assertEquals(0, $user->access_status); // Should default to 0
    }

    public function test_roles_query_filters_correctly()
    {
        $response = $this->get('/login-access-control');
        
        $roles = $response->viewData('roles');
        
        // Should include roles that belong to current school or are System type
        // Should exclude admin (id=1) and parent (id=3) roles
        foreach ($roles as $role) {
            $this->assertNotEquals(1, $role->id);
            $this->assertNotEquals(3, $role->id);
        }
    }

    public function test_search_user_returns_correct_view_data_structure()
    {
        $response = $this->post('/login-access-control', [
            'role' => 2,
            'class' => 1,
            'section' => 1
        ]);
        
        $response->assertViewHas([
            'role',
            'roles', 
            'classes',
            'class',
            'section',
            'students'
        ]);
        
        $this->assertEquals(2, $response->viewData('role'));
    }
}