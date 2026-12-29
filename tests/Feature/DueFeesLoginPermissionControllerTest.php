<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\User;
use App\Models\SmClass;
use App\Models\SmSection;
use App\Models\SmStudent;
use App\Models\SmParent;
use App\Models\StudentRecord;
use App\Models\DueFeesLoginPrevent;
use Modules\RolePermission\Entities\InfixRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Brian2694\Toastr\Facades\Toastr;

class DueFeesLoginPermissionControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $school_id = 1;
    protected $academic_id = 1;
    protected $class1;
    protected $class2;
    protected $section1;
    protected $section2;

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
        
        if (!function_exists('getAcademicId')) {
            $this->app->bind('getAcademicId', function () {
                return $this->academic_id;
            });
        }

        if (!function_exists('moduleStatusCheck')) {
            $this->app->bind('moduleStatusCheck', function () {
                return function ($module) {
                    return $module === 'University' ? false : true;
                };
            });
        }
        
        $this->createTestData();
    }

    protected function createTestData()
    {
        DB::table('infix_roles')->updateOrInsert(['id' => 2], [
            'name' => 'Student',
            'type' => 'System',
            'school_id' => $this->school_id,
            'active_status' => 1,
            'is_saas' => 0,
        ]);

        DB::table('infix_roles')->updateOrInsert(['id' => 3], [
            'name' => 'Parent',
            'type' => 'System',
            'school_id' => $this->school_id,
            'active_status' => 1,
            'is_saas' => 0,
        ]);

        $this->class1 = new SmClass();
        $this->class1->class_name = 'Class 1';
        $this->class1->school_id = $this->school_id;
        $this->class1->academic_id = $this->academic_id;
        $this->class1->active_status = 1;
        $this->class1->created_at = now();
        $this->class1->updated_at = now();
        $this->class1->save();

        $this->class2 = new SmClass();
        $this->class2->class_name = 'Class 2';
        $this->class2->school_id = $this->school_id;
        $this->class2->academic_id = $this->academic_id;
        $this->class2->active_status = 1;
        $this->class2->created_at = now();
        $this->class2->updated_at = now();
        $this->class2->save();

        $this->section1 = new SmSection();
        $this->section1->section_name = 'Section A';
        $this->section1->school_id = $this->school_id;
        $this->section1->active_status = 1;
        $this->section1->created_at = now();
        $this->section1->updated_at = now();
        $this->section1->save();

        $this->section2 = new SmSection();
        $this->section2->section_name = 'Section B';
        $this->section2->school_id = $this->school_id;
        $this->section2->active_status = 1;
        $this->section2->created_at = now();
        $this->section2->updated_at = now();
        $this->section2->save();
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

    protected function createParentManually($overrides = [])
    {
        $defaults = [
            'school_id' => $this->school_id,
            'active_status' => 1,
            'created_at' => now(),
            'updated_at' => now()
        ];

        $data = array_merge($defaults, $overrides);
        
        $parent = new SmParent();
        foreach ($data as $key => $value) {
            $parent->$key = $value;
        }
        $parent->save();
        
        return $parent;
    }

    public function test_index_returns_view_with_roles_and_classes()
    {
        $response = $this->get('/due_fees_login_permission');
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.feesCollection.due_fees_login_permission');
        $response->assertViewHas(['roles', 'classes']);
        
        $roles = $response->viewData('roles');
        $classes = $response->viewData('classes');
        
        $this->assertNotEmpty($roles);
        $this->assertNotEmpty($classes);
        
        $roleIds = $roles->pluck('id')->toArray();
        $this->assertContains(2, $roleIds);
        $this->assertContains(3, $roleIds);
        $this->assertCount(2, $roleIds);
    }

    public function test_search_without_filters_returns_all_active_students()
    {
        $studentUser = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 2
        ]);

        $parentUser = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 3
        ]);

        $parent = $this->createParentManually([
            'user_id' => $parentUser->id,
            'fathers_name' => 'Test Father'
        ]);

        $student = $this->createStudentWithNullForeignKeys([
            'user_id' => $studentUser->id,
            'school_id' => $this->school_id,
            'active_status' => 1,
            'parent_id' => $parent->id,
            'admission_no' => 'STU001',
            'roll_no' => '001',
            'first_name' => 'John',
            'last_name' => 'Doe'
        ]);

        $studentRecord = new StudentRecord();
        $studentRecord->student_id = $student->id;
        $studentRecord->class_id = $this->class1->id;
        $studentRecord->section_id = $this->section1->id;
        $studentRecord->school_id = $this->school_id;
        $studentRecord->academic_id = $this->academic_id;
        $studentRecord->is_promote = 0;
        $studentRecord->save();

        $response = $this->post('/due_fees_login_permission', []);
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.feesCollection.due_fees_login_permission');
        $response->assertViewHas(['roles', 'classes', 'students']);
        
        $students = $response->viewData('students');
        $this->assertCount(1, $students);
    }

    public function test_search_with_class_filter()
    {
        $studentUser1 = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 2
        ]);

        $studentUser2 = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 2
        ]);

        $parentUser = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 3
        ]);

        $parent = $this->createParentManually([
            'user_id' => $parentUser->id,
            'fathers_name' => 'Test Father'
        ]);

        $student1 = $this->createStudentWithNullForeignKeys([
            'user_id' => $studentUser1->id,
            'school_id' => $this->school_id,
            'active_status' => 1,
            'parent_id' => $parent->id
        ]);

        $student2 = $this->createStudentWithNullForeignKeys([
            'user_id' => $studentUser2->id,
            'school_id' => $this->school_id,
            'active_status' => 1,
            'parent_id' => $parent->id
        ]);

        $studentRecord1 = new StudentRecord();
        $studentRecord1->student_id = $student1->id;
        $studentRecord1->class_id = $this->class1->id;
        $studentRecord1->section_id = $this->section1->id;
        $studentRecord1->school_id = $this->school_id;
        $studentRecord1->academic_id = $this->academic_id;
        $studentRecord1->is_promote = 0;
        $studentRecord1->save();

        $studentRecord2 = new StudentRecord();
        $studentRecord2->student_id = $student2->id;
        $studentRecord2->class_id = $this->class2->id;
        $studentRecord2->section_id = $this->section1->id;
        $studentRecord2->school_id = $this->school_id;
        $studentRecord2->academic_id = $this->academic_id;
        $studentRecord2->is_promote = 0;
        $studentRecord2->save();

        $response = $this->post('/due_fees_login_permission', [
            'class_id' => $this->class1->id
        ]);
        
        $students = $response->viewData('students');
        $this->assertCount(1, $students);
        $this->assertEquals($student1->id, $students->first()->id);
    }

    public function test_search_with_section_filter()
    {
        $studentUser = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 2
        ]);

        $parentUser = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 3
        ]);

        $parent = $this->createParentManually([
            'user_id' => $parentUser->id,
            'fathers_name' => 'Test Father'
        ]);

        $student = $this->createStudentWithNullForeignKeys([
            'user_id' => $studentUser->id,
            'school_id' => $this->school_id,
            'active_status' => 1,
            'parent_id' => $parent->id
        ]);

        $studentRecord = new StudentRecord();
        $studentRecord->student_id = $student->id;
        $studentRecord->class_id = $this->class1->id;
        $studentRecord->section_id = $this->section2->id;
        $studentRecord->school_id = $this->school_id;
        $studentRecord->academic_id = $this->academic_id;
        $studentRecord->is_promote = 0;
        $studentRecord->save();

        $response = $this->post('/due_fees_login_permission', [
            'class_id' => $this->class1->id,
            'section_id' => $this->section2->id,
        ]);
        
        $students = $response->viewData('students');
        $this->assertCount(1, $students);
    }

    public function test_search_with_admission_number_filter()
    {
        $studentUser = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 2
        ]);

        $parentUser = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 3
        ]);

        $parent = $this->createParentManually([
            'user_id' => $parentUser->id,
            'fathers_name' => 'Test Father'
        ]);

        $student = $this->createStudentWithNullForeignKeys([
            'user_id' => $studentUser->id,
            'school_id' => $this->school_id,
            'active_status' => 1,
            'parent_id' => $parent->id,
            'admission_no' => 'ADM12345'
        ]);

        $studentRecord = new StudentRecord();
        $studentRecord->student_id = $student->id;
        $studentRecord->class_id = $this->class1->id;
        $studentRecord->section_id = $this->section1->id;
        $studentRecord->school_id = $this->school_id;
        $studentRecord->academic_id = $this->academic_id;
        $studentRecord->is_promote = 0;
        $studentRecord->save();

        $response = $this->post('/due_fees_login_permission', [
            'admission_no' => 'ADM12345'
        ]);
        
        $students = $response->viewData('students');
        $this->assertCount(1, $students);
    }

    public function test_search_with_name_filter()
    {
        $studentUser = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 2
        ]);

        $parentUser = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 3
        ]);

        $parent = $this->createParentManually([
            'user_id' => $parentUser->id,
            'fathers_name' => 'Test Father'
        ]);

        $student = $this->createStudentWithNullForeignKeys([
            'user_id' => $studentUser->id,
            'school_id' => $this->school_id,
            'active_status' => 1,
            'parent_id' => $parent->id,
            'full_name' => 'John Smith'
        ]);

        $studentRecord = new StudentRecord();
        $studentRecord->student_id = $student->id;
        $studentRecord->class_id = $this->class1->id;
        $studentRecord->section_id = $this->section1->id;
        $studentRecord->school_id = $this->school_id;
        $studentRecord->academic_id = $this->academic_id;
        $studentRecord->is_promote = 0;
        $studentRecord->save();

        $response = $this->post('/due_fees_login_permission', [
            'name' => 'John'
        ]);
        
        $students = $response->viewData('students');
        $this->assertCount(1, $students);
    }

    public function test_search_excludes_inactive_students()
    {
        $studentUser = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 2
        ]);

        $parentUser = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 3
        ]);

        $parent = $this->createParentManually([
            'user_id' => $parentUser->id,
            'fathers_name' => 'Test Father'
        ]);

        $student = $this->createStudentWithNullForeignKeys([
            'user_id' => $studentUser->id,
            'school_id' => $this->school_id,
            'active_status' => 0,
            'parent_id' => $parent->id
        ]);

        $class = new SmClass();
        $class->class_name = 'Class 2';
        $class->school_id = $this->school_id;
        $class->academic_id = $this->academic_id;
        $class->active_status = 1;
        $class->created_at = now();
        $class->updated_at = now();
        $class->save();

        $section = new SmSection();
        $section->section_name = 'Section A';
        $section->school_id = $this->school_id;
        $section->active_status = 1;
        $section->created_at = now();
        $section->updated_at = now();
        $section->save();

        $studentRecord = new StudentRecord();
        $studentRecord->student_id = $student->id;
        $studentRecord->class_id = $class->id;
        $studentRecord->section_id = $section->id;
        $studentRecord->school_id = $this->school_id;
        $studentRecord->academic_id = $this->academic_id;
        $studentRecord->is_promote = 0;
        $studentRecord->save();

        $response = $this->post('/due_fees_login_permission', []);
        
        $students = $response->viewData('students');
        $this->assertCount(0, $students);
    }

    public function test_search_excludes_promoted_students()
    {
        $studentUser = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 2
        ]);

        $parentUser = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 3
        ]);

        $parent = $this->createParentManually([
            'user_id' => $parentUser->id,
            'fathers_name' => 'Test Father'
        ]);

        $student = $this->createStudentWithNullForeignKeys([
            'user_id' => $studentUser->id,
            'school_id' => $this->school_id,
            'active_status' => 1,
            'parent_id' => $parent->id
        ]);

        $class = new SmClass();
        $class->class_name = 'Class 2';
        $class->school_id = $this->school_id;
        $class->academic_id = $this->academic_id;
        $class->active_status = 1;
        $class->created_at = now();
        $class->updated_at = now();
        $class->save();

        $section = new SmSection();
        $section->section_name = 'Section A';
        $section->school_id = $this->school_id;
        $section->active_status = 1;
        $section->created_at = now();
        $section->updated_at = now();
        $section->save();

        $studentRecord = new StudentRecord();
        $studentRecord->student_id = $student->id;
        $studentRecord->class_id = $class->id;
        $studentRecord->section_id = $section->id;
        $studentRecord->school_id = $this->school_id;
        $studentRecord->academic_id = $this->academic_id;
        $studentRecord->is_promote = 1;
        $studentRecord->save();

        $response = $this->post('/due_fees_login_permission', []);
        
        $students = $response->viewData('students');
        $this->assertCount(0, $students);
    }

    public function test_store_creates_due_fees_login_prevent_record_when_status_on()
    {
        $user = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 2
        ]);

        $response = $this->get('/due_fees_login_permission_store?id=' . $user->id . '&status=on');
        
        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'on',
            'users' => $user->id
        ]);
        
        $this->assertDatabaseHas('due_fees_login_prevents', [
            'user_id' => $user->id,
            'role_id' => $user->role_id,
            'school_id' => $user->school_id,
            'academic_id' => $this->academic_id
        ]);
    }

    public function test_store_removes_due_fees_login_prevent_record_when_status_off()
    {
        $user = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 2
        ]);

        $dueFeesPrevent = new DueFeesLoginPrevent();
        $dueFeesPrevent->user_id = $user->id;
        $dueFeesPrevent->role_id = $user->role_id;
        $dueFeesPrevent->school_id = $user->school_id;
        $dueFeesPrevent->academic_id = $this->academic_id;
        $dueFeesPrevent->save();

        $response = $this->get('/due_fees_login_permission_store?id=' . $user->id . '&status=off');
        
        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'off',
            'users' => $user->id
        ]);
        
        $this->assertDatabaseMissing('due_fees_login_prevents', [
            'user_id' => $user->id
        ]);
    }

    public function test_store_replaces_existing_due_fees_login_prevent_record()
    {
        $user = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 2
        ]);

        $existingRecord = new DueFeesLoginPrevent();
        $existingRecord->user_id = $user->id;
        $existingRecord->role_id = $user->role_id;
        $existingRecord->school_id = $user->school_id;
        $existingRecord->academic_id = $this->academic_id;
        $existingRecord->save();

        $originalId = $existingRecord->id;

        $response = $this->get('/due_fees_login_permission_store?id=' . $user->id . '&status=on');
        
        $response->assertStatus(200);
        
        $this->assertDatabaseMissing('due_fees_login_prevents', [
            'id' => $originalId
        ]);
        
        $this->assertDatabaseHas('due_fees_login_prevents', [
            'user_id' => $user->id,
            'role_id' => $user->role_id,
            'school_id' => $user->school_id,
            'academic_id' => $this->academic_id
        ]);
    }

    public function test_store_without_user_id()
    {
        $response = $this->get('/due_fees_login_permission_store?status=on');
        
        $response->assertStatus(302);
        $response->assertSessionHasErrors(['id']);
        
        $this->assertEquals(0, DueFeesLoginPrevent::count());
    }

    public function test_store_without_status()
    {
        $user = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 2
        ]);

        $response = $this->get('/due_fees_login_permission_store?id=' . $user->id);
        
        $response->assertStatus(302);
        $response->assertSessionHasErrors(['status']);
        
        $this->assertDatabaseMissing('due_fees_login_prevents', [
            'user_id' => $user->id
        ]);
    }

    public function test_store_with_null_status()
    {
        $user = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 2
        ]);

        $response = $this->get('/due_fees_login_permission_store?id=' . $user->id . '&status=');
        
        $response->assertStatus(302);
        $response->assertSessionHasErrors(['status']);
        
        $this->assertDatabaseMissing('due_fees_login_prevents', [
            'user_id' => $user->id
        ]);
    }

    public function test_search_with_empty_results()
    {
        $response = $this->post('/due_fees_login_permission', [
            'class_id' => 999
        ]);
        
        $response->assertStatus(200);
        $response->assertViewHas('students');
        
        $students = $response->viewData('students');
        $this->assertCount(0, $students);
    }

    public function test_search_with_multiple_filters_combined()
    {
        $studentUser = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 2
        ]);

        $parentUser = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 3
        ]);

        $parent = $this->createParentManually([
            'user_id' => $parentUser->id,
            'fathers_name' => 'Test Father'
        ]);

        $student = $this->createStudentWithNullForeignKeys([
            'user_id' => $studentUser->id,
            'school_id' => $this->school_id,
            'active_status' => 1,
            'parent_id' => $parent->id,
            'admission_no' => 'TEST123',
            'full_name' => 'Test Student'
        ]);

        $class = new SmClass();
        $class->class_name = 'Class 2';
        $class->school_id = $this->school_id;
        $class->academic_id = $this->academic_id;
        $class->active_status = 1;
        $class->created_at = now();
        $class->updated_at = now();
        $class->save();

        // Create sections manually
        $section = new SmSection();
        $section->section_name = 'Section A';
        $section->school_id = $this->school_id;
        $section->active_status = 1;
        $section->created_at = now();
        $section->updated_at = now();
        $section->save();


        $studentRecord = new StudentRecord();
        $studentRecord->student_id = $student->id;
        $studentRecord->class_id = $class->id;
        $studentRecord->section_id = $section->id;
        $studentRecord->school_id = $this->school_id;
        $studentRecord->academic_id = $this->academic_id;
        $studentRecord->is_promote = 0;
        $studentRecord->save();

        $response = $this->post('/due_fees_login_permission', [
            'class_id' => 1,
            'section_id' => 1,
            'admission_no' => 'TEST123',
            'name' => 'Test'
        ]);
        
        $students = $response->viewData('students');
        $this->assertCount(0, $students);
    }

    public function test_store_preserves_user_role_and_school_info()
    {
        $user = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 3
        ]);

        $response = $this->get('/due_fees_login_permission_store?id=' . $user->id . '&status=on');
        
        $this->assertDatabaseHas('due_fees_login_prevents', [
            'user_id' => $user->id,
            'role_id' => 3,
            'school_id' => $this->school_id,
            'academic_id' => $this->academic_id
        ]);
    }

    public function test_search_student_relations_are_loaded_correctly()
    {
        $studentUser = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 2
        ]);

        $parentUser = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 3,
            'full_name' => 'Parent Full Name'
        ]);

        $parent = $this->createParentManually([
            'user_id' => $parentUser->id,
            'fathers_name' => 'Father Name'
        ]);

        $student = $this->createStudentWithNullForeignKeys([
            'user_id' => $studentUser->id,
            'school_id' => $this->school_id,
            'active_status' => 1,
            'parent_id' => $parent->id
        ]);

        $class = new SmClass();
        $class->class_name = 'Class 2';
        $class->school_id = $this->school_id;
        $class->academic_id = $this->academic_id;
        $class->active_status = 1;
        $class->created_at = now();
        $class->updated_at = now();
        $class->save();

        $section = new SmSection();
        $section->section_name = 'Section A';
        $section->school_id = $this->school_id;
        $section->active_status = 1;
        $section->created_at = now();
        $section->updated_at = now();
        $section->save();

        $studentRecord = new StudentRecord();
        $studentRecord->student_id = $student->id;
        $studentRecord->class_id = $class->id;
        $studentRecord->section_id = $section->id;
        $studentRecord->school_id = $this->school_id;
        $studentRecord->academic_id = $this->academic_id;
        $studentRecord->is_promote = 0;
        $studentRecord->save();

        $response = $this->post('/due_fees_login_permission', []);
        
        $students = $response->viewData('students');
        $student = $students->first();
        
        $this->assertTrue($student->relationLoaded('studentRecords'));
        $this->assertTrue($student->relationLoaded('parents'));
    }
}
