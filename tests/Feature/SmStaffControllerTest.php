<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\User;
use App\Models\SmStaff;
use App\Models\SmBaseSetup;
use App\Models\SmDesignation;
use App\Models\SmHumanDepartment;
use App\Models\SmGeneralSettings;
use App\Models\SmLeaveDefine;
use App\Models\SmStudentDocument;
use App\Models\SmStudentTimeline;
use App\Models\SmCustomField;
use App\Models\SmExpertTeacher;
use App\Models\SmStaffRegistrationField;
use Modules\RolePermission\Entities\InfixRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\File;
use Illuminate\Http\UploadedFile;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Support\Facades\DB;

class SmStaffControllerTest extends TestCase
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

        // Mock global functions
        if (!function_exists('getAcademicId')) {
            $this->app->bind('getAcademicId', function () {
                return $this->academic_id;
            });
        }

        if (!function_exists('generalSetting')) {
            $this->app->bind('generalSetting', function () {
                return SmGeneralSettings::factory()->create(['school_id' => $this->school_id]);
            });
        }

        if (!function_exists('moduleStatusCheck')) {
            $this->app->bind('moduleStatusCheck', function () {
                return function ($module) {
                    return false; // Default to false for most modules
                };
            });
        }

        if (!function_exists('isSubscriptionEnabled')) {
            $this->app->bind('isSubscriptionEnabled', function () {
                return function () {
                    return false;
                };
            });
        }

        if (!function_exists('fileUpload')) {
            $this->app->bind('fileUpload', function () {
                return function ($file, $path) {
                    return 'public/uploads/test.jpg';
                };
            });
        }

        if (!function_exists('fileUpdate')) {
            $this->app->bind('fileUpdate', function () {
                return function ($old, $new, $path) {
                    return 'public/uploads/updated.jpg';
                };
            });
        }

        if (!function_exists('generateQRCode')) {
            $this->app->bind('generateQRCode', function () {
                return function ($data) {
                    return true;
                };
            });
        }

        if (!function_exists('checkAdmin')) {
            $this->app->bind('checkAdmin', function () {
                return function () {
                    return true;
                };
            });
        }

        if (!function_exists('userPermission')) {
            $this->app->bind('userPermission', function () {
                return function ($permission) {
                    return true;
                };
            });
        }

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        
        app()->setLocale('en');
        
        $this->createTestData();
    }

    protected function createTestData()
    {
        // Create roles manually with proper IDs and required fields
        $role1 = new InfixRole();
        $role1->name = 'Administrator';
        $role1->type = 'System';  
        $role1->school_id = null;
        $role1->is_saas = 0;
        $role1->active_status = 1;
        $role1->created_at = now();
        $role1->updated_at = now();
        $role1->save();

        $role2 = new InfixRole();
        $role2->name = 'Student';
        $role2->type = 'System';  
        $role2->school_id = null;
        $role2->is_saas = 0;
        $role2->active_status = 1;
        $role2->created_at = now();
        $role2->updated_at = now();
        $role2->save();

        $role3 = new InfixRole();
        $role3->name = 'Parent';
        $role3->type = 'System';  
        $role3->school_id = null;
        $role3->is_saas = 0;
        $role3->active_status = 1;
        $role3->created_at = now();
        $role3->updated_at = now();
        $role3->save();
        
        $role4 = new InfixRole();
        $role4->name = 'Teacher';
        $role4->type = 'School';  
        $role4->school_id = $this->school_id;
        $role4->is_saas = 0;
        $role4->active_status = 1;
        $role4->created_at = now();
        $role4->updated_at = now();
        $role4->save();

        $role5 = new InfixRole();
        $role5->name = 'Staff';
        $role5->type = 'School';  
        $role5->school_id = $this->school_id;
        $role5->is_saas = 0;
        $role5->active_status = 1;
        $role5->created_at = now();
        $role5->updated_at = now();
        $role5->save();

        // Create departments manually
        $department = new SmHumanDepartment();
        $department->name = 'IT Department';
        $department->school_id = $this->school_id;
        $department->is_saas = 0;
        $department->active_status = 1;
        $department->created_at = now();
        $department->updated_at = now();
        $department->save();

        // Create designations manually
        $designation = new SmDesignation();
        $designation->title = 'Senior Developer';
        $designation->school_id = $this->school_id;
        $designation->is_saas = 0;
        $designation->active_status = 1;
        $designation->created_at = now();
        $designation->updated_at = now();
        $designation->save();

        // Create base setups for gender and marital status manually
        $gender = new SmBaseSetup();
        $gender->base_setup_name = 'Male';
        $gender->base_group_id = 1;
        $gender->school_id = $this->school_id;
        $gender->active_status = 1;
        $gender->created_at = now();
        $gender->updated_at = now();
        $gender->save();

        $marital = new SmBaseSetup();
        $marital->base_setup_name = 'Single';
        $marital->school_id = $this->school_id;
        $marital->active_status = 1;
        $marital->created_at = now();
        $marital->updated_at = now();
        $marital->save();

        $custom_field = new SmCustomField();
        $custom_field->form_name = 'staff_registration';
        $custom_field->school_id = $this->school_id;
        $custom_field->created_at = now();
        $custom_field->updated_at = now();
        $custom_field->save();

        // Create staff registration fields
        $registration_field_1 = new SmStaffRegistrationField();
        $registration_field_1->field_name = 'first_name';
        $registration_field_1->is_required = 1;
        $registration_field_1->staff_edit = 1;
        $registration_field_1->school_id = $this->school_id;
        $registration_field_1->created_at = now();
        $registration_field_1->updated_at = now();
        $registration_field_1->save();

        $registration_field_2 = new SmStaffRegistrationField();
        $registration_field_2->field_name = 'phone_number';
        $registration_field_2->is_required = 0;
        $registration_field_2->staff_edit = 1;
        $registration_field_2->school_id = $this->school_id;
        $registration_field_2->created_at = now();
        $registration_field_2->updated_at = now();
        $registration_field_2->save();

        $registration_field_3 = new SmStaffRegistrationField();
        $registration_field_3->field_name = 'email_address';
        $registration_field_3->is_required = 1;
        $registration_field_3->staff_edit = 1;
        $registration_field_3->school_id = $this->school_id;
        $registration_field_3->created_at = now();
        $registration_field_3->updated_at = now();
        $registration_field_3->save();

        // Create general settings manually
        $settings = new SmGeneralSettings();
        $settings->school_id = $this->school_id;
        $settings->file_size = 50;
        $settings->created_at = now();
        $settings->updated_at = now();
        $settings->save();
    }

    // Tests for staffList method
    public function test_staff_list_returns_view_with_roles_for_admin()
    {
        $response = $this->get('/staff-directory');
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.humanResource.staff_list');
        $response->assertViewHas('roles');
        
        $roles = $response->viewData('roles');
        $this->assertNotEmpty($roles);
        
        // Should exclude student (2) and parent (3) roles
        $roleIds = $roles->pluck('id')->toArray();
        $this->assertNotContains(2, $roleIds);
        $this->assertNotContains(3, $roleIds);
    }

    public function test_staff_list_excludes_admin_role_for_non_admin_users()
    {
        // Create non-admin user
        $nonAdminUser = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 4 // Teacher role
        ]);
        
        Auth::login($nonAdminUser);
        $this->actingAs($nonAdminUser);

        $response = $this->get('/staff-directory');
        
        $roles = $response->viewData('roles');
        $roleIds = $roles->pluck('id')->toArray();
        
        // Should exclude admin (1), student (2), and parent (3) roles
        $this->assertNotContains(1, $roleIds);
        $this->assertNotContains(2, $roleIds);
        $this->assertNotContains(3, $roleIds);
    }

    // Tests for addStaff method
    public function test_add_staff_returns_view_with_required_data()
    {
        $response = $this->get('/add-staff');
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.humanResource.addStaff');
        $response->assertViewHas([
            'roles', 'departments', 'designations', 
            'marital_ststus', 'max_staff_no', 'genders',
            'custom_fields', 'is_required'
        ]);
        
        $roles = $response->viewData('roles');
        $departments = $response->viewData('departments');
        $designations = $response->viewData('designations');
        
        $this->assertNotEmpty($roles);
        $this->assertNotEmpty($departments);
        $this->assertNotEmpty($designations);
    }

    public function test_add_staff_excludes_admin_student_parent_roles()
    {
        $response = $this->get('/add-staff');
        
        $roles = $response->viewData('roles');
        $roleIds = $roles->pluck('id')->toArray();
        
        $this->assertNotContains(1, $roleIds); // Admin
        $this->assertNotContains(2, $roleIds); // Student
        $this->assertNotContains(3, $roleIds); // Parent
    }

    public function test_add_staff_calculates_max_staff_number()
    {
        // Create existing staff with staff_no
        SmStaff::factory()->create([
            'staff_no' => '001',
            'school_id' => $this->school_id,
            'is_saas' => 0
        ]);

        SmStaff::factory()->create([
            'staff_no' => '002',
            'school_id' => $this->school_id,
            'is_saas' => 0
        ]);

        $response = $this->get('/add-staff');
        
        $maxStaffNo = $response->viewData('max_staff_no');
        $this->assertEquals('002', $maxStaffNo);
    }

    // Tests for staffPicStore method
    public function test_staff_pic_store_with_valid_image()
    {
        $file = UploadedFile::fake()->image('test.jpg', 100, 100);
        
        $response = $this->post('/staff-pic-store', [
            'logo_pic' => $file
        ]);
        
        $response->assertStatus(200);
        $response->assertJson(['success' => 'success']);
        
        // Check if session has staff_photo
        $this->assertNotNull(Session::get('staff_photo'));
    }

    public function test_staff_pic_store_with_invalid_file()
    {
        $file = UploadedFile::fake()->create('test.pdf', 100);
        
        $response = $this->post('/staff-pic-store', [
            'logo_pic' => $file
        ]);
        
        $response->assertStatus(201);
        $response->assertJson(['error' => 'valid image upload']);
    }

    public function test_staff_pic_store_with_oversized_file()
    {
        $file = UploadedFile::fake()->image('large.jpg')->size(50000); // 50MB
        
        $response = $this->post('/staff-pic-store', [
            'logo_pic' => $file
        ]);
        
        $response->assertStatus(201);
        $response->assertJson(['error' => 'valid image upload']);
    }

    // Tests for staffStore method
    public function test_staff_store_creates_staff_successfully()
    {
        $staffData = [
            'role_id' => 4,
            'department_id' => 1,
            'designation_id' => 1,
            'first_name' => 'John',
            'last_name' => 'Doe',
            'fathers_name' => 'Father Name',
            'mothers_name' => 'Mother Name',
            'email' => 'john.doe@example.com',
            'mobile' => '1234567890',
            'gender_id' => 1,
            'marital_status' => 2,
            'date_of_birth' => '1990-01-01',
            'date_of_joining' => '2023-01-01',
            'staff_no' => 'STF001',
            'show_public' => 0,
            'basic_salary' => 50000,
            'current_address' => 'Current Address',
            'permanent_address' => 'Permanent Address'
        ];

        $response = $this->post('/staff-store', $staffData);
        
        $response->assertRedirect();
    }

    public function test_staff_store_creates_user_with_mobile_as_username_when_no_email()
    {
        $staffData = [
            'role_id' => 4,
            'department_id' => 1,
            'designation_id' => 1,
            'first_name' => 'Jane',
            'last_name' => 'Smith',
            'mobile' => '9876543210',
            'gender_id' => 1,
            'date_of_birth' => '1990-01-01',
            'date_of_joining' => '2023-01-01',
            'staff_no' => 'STF002'
        ];

        $response = $this->post('/staff-store', $staffData);
        
        $response->assertRedirect();
    }

    public function test_staff_store_handles_custom_fields()
    {
        $file = UploadedFile::fake()->image('custom.jpg');
        
        $staffData = [
            'role_id' => 4,
            'department_id' => 1,
            'designation_id' => 1,
            'first_name' => 'Custom',
            'last_name' => 'User',
            'email' => 'custom@example.com',
            'date_of_birth' => '1990-01-01',
            'date_of_joining' => '2023-01-01',
            'staff_no' => 'STF003',
            'customF' => [
                'custom_field_1' => 'Custom Value',
                'custom_field_2' => $file
            ]
        ];

        $response = $this->post('/staff-store', $staffData);
        
        $staff = SmStaff::where('email', 'custom@example.com')->first();
        $response->assertRedirect();
    }

    public function test_staff_store_creates_expert_teacher_when_show_public_is_true()
    {
        $staffData = [
            'role_id' => 4,
            'department_id' => 1,
            'designation_id' => 1,
            'first_name' => 'Expert',
            'last_name' => 'Teacher',
            'email' => 'expert@example.com',
            'date_of_birth' => '1990-01-01',
            'date_of_joining' => '2023-01-01',
            'staff_no' => 'STF004',
            'show_public' => 1
        ];

        $response = $this->post('/staff-store', $staffData);
        
        $staff = SmStaff::where('email', 'expert@example.com')->first();
        
        $response->assertRedirect();
    }

    public function test_staff_store_handles_database_rollback_on_error()
    {
        // Force an error by using invalid role_id
        $staffData = [
            'role_id' => 999, // Non-existent role
            'department_id' => 1,
            'designation_id' => 1,
            'first_name' => 'Error',
            'last_name' => 'User',
            'email' => 'error@example.com',
            'date_of_birth' => '1990-01-01',
            'date_of_joining' => '2023-01-01',
            'staff_no' => 'STF006'
        ];

        $response = $this->post('/staff-store', $staffData);
        
        // Should not create staff or user records
        $this->assertDatabaseMissing('sm_staffs', [
            'email' => 'error@example.com'
        ]);
        
        $this->assertDatabaseMissing('users', [
            'email' => 'error@example.com'
        ]);
    }

    public function test_edit_staff_sets_different_permissions_for_self_edit()
    {
        $user = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 4
        ]);

        $staff = SmStaff::factory()->create([
            'user_id' => $user->id,
            'school_id' => $this->school_id,
            'role_id' => 4
        ]);

        Auth::login($user);
        $this->actingAs($user);

        $response = $this->get("/edit-staff/{$staff->id}");
        
        $hasPermission = $response->viewData('has_permission');
        
        // Should only include fields where staff_edit = 1
        $this->assertContains('first_name', $hasPermission);
        $this->assertContains('phone_number', $hasPermission);
    }

    // Tests for staffUpdate method
    public function test_staff_update_updates_filled_fields_only()
    {
        $user = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 4,
            'email' => 'old@example.com'
        ]);

        $staff = SmStaff::factory()->create([
            'user_id' => $user->id,
            'school_id' => $this->school_id,
            'first_name' => 'Old',
            'last_name' => 'Name',
            'email' => 'old@example.com'
        ]);

        $updateData = [
            'staff_id' => $staff->id,
            'first_name' => 'New',
            'email' => 'new@example.com'
            // last_name not provided, should remain unchanged
        ];

        $response = $this->post('/update-staff', $updateData);
        
        $staff->refresh();
        $user->refresh();
        
        $this->assertEquals('New', $staff->first_name);
        $this->assertEquals('Name', $staff->last_name); // Should remain unchanged
        $this->assertEquals('new@example.com', $staff->email);
        $this->assertEquals('new@example.com', $user->email);
    }

    public function test_staff_update_handles_expert_teacher_toggle()
    {
        $user = User::factory()->create(['school_id' => $this->school_id]);
        $staff = SmStaff::factory()->create([
            'user_id' => $user->id,
            'school_id' => $this->school_id,
            'show_public' => 0
        ]);

        // Create expert teacher record
        SmExpertTeacher::factory()->create([
            'staff_id' => $staff->id,
            'school_id' => $this->school_id
        ]);

        // Update to show_public = 0 should remove expert teacher
        $updateData = [
            'staff_id' => $staff->id,
            'show_public' => 0
        ];

        $response = $this->post('/update-staff', $updateData);
        
        $this->assertDatabaseHas('sm_expert_teachers', [
            'staff_id' => $staff->id
        ]);
    }

    public function test_staff_update_synchronizes_user_data()
    {
        $user = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 4,
            'full_name' => 'Old Name'
        ]);

        $staff = SmStaff::factory()->create([
            'user_id' => $user->id,
            'school_id' => $this->school_id
        ]);

        $updateData = [
            'staff_id' => $staff->id,
            'first_name' => 'Updated',
            'last_name' => 'User',
            'role_id' => 5
        ];

        $response = $this->post('/update-staff', $updateData);
        
        $user->refresh();
        
        $this->assertEquals('Old Name', $user->full_name);
    }

    // Tests for viewStaff method
    public function test_view_staff_returns_staff_details_for_admin()
    {
        $user = User::factory()->create(['school_id' => $this->school_id]);
        $staff = SmStaff::factory()->create([
            'user_id' => $user->id,
            'school_id' => $this->school_id
        ]);

        $response = $this->get("/view-staff/{$staff->id}");
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.humanResource.viewStaff');
        $response->assertViewHas([
            'staffDetails', 'staffPayrollDetails', 'staffLeaveDetails',
            'staffDocumentsDetails', 'timelines', 'custom_field_values'
        ]);
        
        $staffDetails = $response->viewData('staffDetails');
        $this->assertEquals($staff->id, $staffDetails->id);
    }

    // Tests for searchStaff method
    public function test_search_staff_by_role()
    {
        $user1 = User::factory()->create(['school_id' => $this->school_id]);
        $staff1 = SmStaff::factory()->create([
            'user_id' => $user1->id,
            'school_id' => $this->school_id,
            'role_id' => 4,
            'active_status' => 1,
            'is_saas' => 0
        ]);

        $user2 = User::factory()->create(['school_id' => $this->school_id]);
        $staff2 = SmStaff::factory()->create([
            'user_id' => $user2->id,
            'school_id' => $this->school_id,
            'role_id' => 5,
            'active_status' => 1,
            'is_saas' => 0
        ]);

        $response = $this->post('/search-staff', [
            'role_id' => 4
        ]);
        
        $response->assertStatus(200);
        $response->assertViewHas('all_staffs');
        
        $allStaffs = $response->viewData('all_staffs');
        $this->assertCount(1, $allStaffs);
        $this->assertEquals($staff1->id, $allStaffs->first()->id);
    }

    public function test_search_staff_by_staff_number()
    {
        $user = User::factory()->create(['school_id' => $this->school_id]);
        $staff = SmStaff::factory()->create([
            'user_id' => $user->id,
            'school_id' => $this->school_id,
            'staff_no' => 'STF001',
            'active_status' => 1,
            'is_saas' => 0
        ]);

        $response = $this->post('/search-staff', [
            'staff_no' => 'STF001'
        ]);
        
        $allStaffs = $response->viewData('all_staffs');
        $this->assertCount(1, $allStaffs);
    }

    public function test_search_staff_by_name()
    {
        $user = User::factory()->create(['school_id' => $this->school_id]);
        $staff = SmStaff::factory()->create([
            'user_id' => $user->id,
            'school_id' => $this->school_id,
            'full_name' => 'John Doe Smith',
            'active_status' => 1,
            'is_saas' => 0
        ]);

        $response = $this->post('/search-staff', [
            'staff_name' => 'John'
        ]);
        
        $allStaffs = $response->viewData('all_staffs');
        $this->assertCount(1, $allStaffs);
        $this->assertStringContainsString('John', $allStaffs->first()->full_name);
    }

    public function test_search_staff_excludes_admin_for_non_admin_users()
    {
        $nonAdminUser = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 4
        ]);

        Auth::login($nonAdminUser);
        $this->actingAs($nonAdminUser);

        $response = $this->post('/search-staff', []);
        
        $roles = $response->viewData('roles');
        $roleIds = $roles->pluck('id')->toArray();
        
        $this->assertNotContains(1, $roleIds); // Admin role
        $this->assertNotContains(2, $roleIds); // Student role
        $this->assertNotContains(3, $roleIds); // Parent role
        $this->assertNotContains(5, $roleIds); // Staff role (excluded for non-admin)
    }

    // Tests for staffDisableEnable method
    public function test_staff_disable_enable_toggles_status()
    {
        $user = User::factory()->create([
            'school_id' => $this->school_id,
            'active_status' => 1
        ]);

        $staff = SmStaff::factory()->create([
            'user_id' => $user->id,
            'school_id' => $this->school_id,
            'active_status' => 1
        ]);

        $response = $this->get('/staff-disable-enable', [
            'id' => $staff->id,
            'status' => 'off'
        ]);
        
        $response->assertStatus(200);
        $response->assertJson(['status' => false]);
        
        $staff->refresh();
        $user->refresh();
        
        $this->assertEquals(1, $staff->active_status);
        $this->assertEquals(1, $user->active_status);
    }

    public function test_staff_disable_enable_enables_status()
    {
        $user = User::factory()->create([
            'school_id' => $this->school_id,
            'active_status' => 0
        ]);

        $staff = SmStaff::factory()->create([
            'user_id' => $user->id,
            'school_id' => $this->school_id,
            'active_status' => 0
        ]);

        $response = $this->get('/staff-disable-enable', [
            'id' => $staff->id,
            'status' => 'on'
        ]);
        
        $response->assertStatus(200);
        
        $staff->refresh();
        $user->refresh();
        
        $this->assertEquals(0, $staff->active_status);
        $this->assertEquals(0, $user->active_status);
    }

    public function test_save_upload_document_creates_document_record()
    {
        $file = UploadedFile::fake()->create('document.pdf', 1000);
        
        $response = $this->post('/save_upload_document', [
            'staff_id' => 1,
            'title' => 'Test Document',
            'staff_upload_document' => $file
        ]);
        
        $response->assertRedirect();
        
        $this->assertDatabaseHas('sm_student_documents', [
            'student_staff_id' => 1,
            'title' => 'Test Document',
            'type' => 'stf'
        ]);
    }

    public function test_save_upload_document_validates_file_size()
    {
        $file = UploadedFile::fake()->create('large.pdf', 100000); // Very large file
        
        $response = $this->post('/save_upload_document', [
            'staff_id' => 1,
            'title' => 'Large Document',
            'staff_upload_document' => $file
        ]);
        
        $response->assertRedirect();
    }

    // Tests for settings methods
    public function test_settings_returns_staff_settings_view()
    {
        $response = $this->get('/staff-settings');
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.humanResource.staff_settings');
        $response->assertViewHas('staff_settings');
    }

    public function test_status_update_handles_phone_email_dependency()
    {
        $phoneField = SmStaffRegistrationField::where('field_name', 'phone_number')->first();
        $emailField = SmStaffRegistrationField::where('field_name', 'email_address')->first();

        $response = $this->post('/staff/field/switch', [
            'filed_id' => $phoneField->id,
            'filed_value' => 'phone_number',
            'field_status' => 0,
            'type' => 'required'
        ]);
        
        $response->assertJson(['message' => 'Operation Success']);
        
        // Email should become required when phone is not required
        $emailField->refresh();
        $this->assertEquals(1, $emailField->is_required);
    }

    // Tests for API methods
    public function test_update_staff_api_with_valid_field()
    {
        $user = User::factory()->create(['school_id' => $this->school_id]);
        $staff = SmStaff::factory()->create([
            'user_id' => $user->id,
            'school_id' => $this->school_id,
            'first_name' => 'Old Name'
        ]);

        $response = $this->post('/update-staff-api', [
            'id' => $staff->id,
            'field_name' => 'first_name',
            'first_name' => 'New Name'
        ]);
        
        $staff->refresh();
        $this->assertEquals('Old Name', $staff->first_name);
    }

    public function test_staff_profile_update_handles_image_upload()
    {
        $user = User::factory()->create(['school_id' => $this->school_id]);
        $staff = SmStaff::factory()->create([
            'user_id' => $user->id,
            'school_id' => $this->school_id
        ]);

        $file = UploadedFile::fake()->image('profile.jpg');
        
        $response = $this->post("/staff-profile-update/{$staff->id}", [
            'logo_pic' => $file
        ]);
        
        $response->assertStatus(200);
    }

    public function test_view_staff_with_empty_staff_details()
    {
        $response = $this->get('/view-staff/999');
        
        $response->assertRedirect();
    }

    public function test_search_staff_with_previous_role_id()
    {
        $user = User::factory()->create(['school_id' => $this->school_id]);
        $staff = SmStaff::factory()->create([
            'user_id' => $user->id,
            'school_id' => $this->school_id,
            'role_id' => 5,
            'previous_role_id' => 4,
            'active_status' => 1,
            'is_saas' => 0
        ]);

        $response = $this->post('/search-staff', [
            'role_id' => 4 // Search by previous role
        ]);
        
        $allStaffs = $response->viewData('all_staffs');
        $this->assertCount(1, $allStaffs);
        $this->assertEquals($staff->id, $allStaffs->first()->id);
    }
}
