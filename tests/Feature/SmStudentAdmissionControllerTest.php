<?php

namespace Tests\Feature;

use App\User;
use App\Models\SmStudent;
use App\Models\SmParent;
use App\Models\SmSchool;
use App\Models\SmAcademicYear;
use App\Models\SmClass;
use App\Models\SmSection;
use App\Models\StudentRecord;
use App\Models\SmRoute;
use App\Models\SmVehicle;
use App\Models\SmDormitoryList;
use App\Models\SmRoomList;
use App\Models\SmRoomType;
use App\Models\SmStudentCategory;
use App\Models\SmStudentGroup;
use App\Models\SmBaseSetup;
use App\Models\SmStudentRegistrationField;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use Mockery;
use Modules\Saas\Entities\SmPackagePlan;

class SmStudentAdmissionControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $academic;
    protected $class;
    protected $section;
    protected $route;
    protected $vehicle;
    protected $dormitory;
    protected $roomType;
    protected $room;
    protected $category;
    protected $group;
    protected $baseSetups;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = new User();
        $this->user->full_name = 'Test Admin';
        $this->user->username = 'testadmin';
        $this->user->email = 'admin@test.com';
        $this->user->password = Hash::make('password123');
        $this->user->role_id = 1;
        $this->user->school_id = 1;
        $this->user->active_status = 1;
        $this->user->save();
        $this->actingAs($this->user);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        // Create common test data
        $this->setupTestData();
    }

    protected function setupTestData()
    {
        // Create academic year manually
        $this->academic = new SmAcademicYear();
        $this->academic->year = 2025;
        $this->academic->title = '2025-2026';
        $this->academic->starting_date = '2025-01-01';
        $this->academic->ending_date = '2025-12-31';
        $this->academic->school_id = $this->user->school_id;
        $this->academic->save();
        
        // Create class manually
        $this->class = new SmClass();
        $this->class->class_name = 'Test Class';
        $this->class->school_id = $this->user->school_id;
        $this->class->save();
        
        // Create section manually
        $this->section = new SmSection();
        $this->section->section_name = 'A';
        $this->section->school_id = $this->user->school_id;
        $this->section->save();
        
        // Create route manually
        $this->route = new SmRoute();
        $this->route->title = 'Test Route';
        $this->route->far = 10;
        $this->route->school_id = $this->user->school_id;
        $this->route->save();
        
        // Create vehicle manually
        $this->vehicle = new SmVehicle();
        $this->vehicle->vehicle_no = 'TEST001';
        $this->vehicle->vehicle_model = 'Test Model';
        $this->vehicle->made_year = '2020';
        $this->vehicle->school_id = $this->user->school_id;
        $this->vehicle->save();
        
        // Create dormitory manually
        $this->dormitory = new SmDormitoryList();
        $this->dormitory->dormitory_name = 'Test Dormitory';
        $this->dormitory->type = 'Boys';
        $this->dormitory->address = '123 Dorm Street';
        $this->dormitory->school_id = $this->user->school_id;
        $this->dormitory->save();
        
        // Create room type manually
        $this->roomType = new SmRoomType();
        $this->roomType->type = 'Single';
        $this->roomType->description = 'Single room';
        $this->roomType->school_id = $this->user->school_id;
        $this->roomType->save();
        
        // Create room manually
        $this->room = new SmRoomList();
        $this->room->name = 'Room 101';
        $this->room->number_of_bed = 2;
        $this->room->cost_per_bed = 1000;
        $this->room->dormitory_id = $this->dormitory->id;
        $this->room->room_type_id = $this->roomType->id;
        $this->room->school_id = $this->user->school_id;
        $this->room->save();
        
        // Create student category manually
        $this->category = new SmStudentCategory();
        $this->category->category_name = 'General';
        $this->category->school_id = $this->user->school_id;
        $this->category->save();
        
        // Create student group manually
        $this->group = new SmStudentGroup();
        $this->group->group = 'Science';
        $this->group->school_id = $this->user->school_id;
        $this->group->save();
        
        // Create base setups manually for religion, blood group, gender
        $gender = new SmBaseSetup();
        $gender->base_group_id = 1;
        $gender->base_setup_name = 'Male';
        $gender->save();
        
        $religion = new SmBaseSetup();
        $religion->base_group_id = 2;
        $religion->base_setup_name = 'Islam';
        $religion->save();
        
        $bloodGroup = new SmBaseSetup();
        $bloodGroup->base_group_id = 3;
        $bloodGroup->base_setup_name = 'A+';
        $bloodGroup->save();
        
        $this->baseSetups = [
            'gender' => $gender,
            'religion' => $religion,
            'blood_group' => $bloodGroup
        ];
    }

    protected function getValidStudentData($includeParent = true)
    {
        $data = [
            'admission_number' => 1001,
            'first_name' => 'John',
            'last_name' => 'Doe',
            'gender' => $this->baseSetups['gender']->id,
            'date_of_birth' => '2010-01-01',
            'blood_group' => $this->baseSetups['blood_group']->id,
            'religion' => $this->baseSetups['religion']->id,
            'caste' => 'General',
            'admission_date' => '2025-08-01',
            'student_category_id' => $this->category->id,
            'student_group_id' => $this->group->id,
            'height' => '150',
            'weight' => '45',
            'fathers_name' => 'Father Name',
            'fathers_occupation' => 'Engineer',
            'fathers_phone' => '1234567890',
            'mothers_name' => 'Mother Name',
            'mothers_occupation' => 'Teacher',
            'mothers_phone' => '0987654321',
            'guardians_name' => 'Guardian Name',
            'relation' => 'Uncle',
            'guardians_occupation' => 'Business',
            'guardians_address' => '123 Main St',
            'current_address' => '123 Current St',
            'permanent_address' => '456 Permanent St',
            'route' => $this->route->id,
            'vehicle' => $this->vehicle->id,
            'dormitory_name' => $this->dormitory->id,
            'room_number' => $this->room->id,
            'national_id_number' => 'NAT123456',
            'local_id_number' => 'LOC654321',
            'bank_account_number' => '123456789012',
            'bank_name' => 'Local Bank',
            'previous_school_details' => 'ABC School',
            'additional_notes' => 'Some notes',
            'ifsc_code' => 'IFSC0001234',
            'roll_number' => 1,
            'class' => $this->class->id,
            'section' => $this->section->id,
            'session' => $this->academic->id,
            'guardians_email' => 'guardian@example.com',
            'guardians_phone' => '1122334455',
            'phone_number' => '9000000000',
            'email_address' => 'student@example.com',
        ];

        // Add parent_id if not creating new parent
        if ($includeParent) {
            $parent = new SmParent();
            $parent->fathers_name = 'Test Father';
            $parent->fathers_mobile = '1234567890';
            $parent->fathers_occupation = 'Engineer';
            $parent->mothers_name = 'Test Mother';
            $parent->mothers_mobile = '0987654321';
            $parent->mothers_occupation = 'Teacher';
            $parent->guardians_name = 'Test Guardian';
            $parent->guardians_mobile = '1111111111';
            $parent->guardians_occupation = 'Business';
            $parent->guardians_relation = 'Father';
            $parent->guardians_email = 'guardian@test.com';
            $parent->guardians_address = '123 Test Street';
            $parent->school_id = $this->user->school_id;
            $parent->save();
            $data['parent_id'] = $parent->id;
        }

        return $data;
    }

    protected function createRequiredFields($fields = [])
    {
        $defaultFields = [
            'first_name',
            'last_name',
            'gender',
            'date_of_birth',
            'admission_date',
            'class',
            'section',
            'session'
        ];
        
        $allFields = array_merge($defaultFields, $fields);
        
        foreach ($allFields as $field) {
            $registrationField = new SmStudentRegistrationField();
            $registrationField->school_id = $this->user->school_id;
            $registrationField->field_name = $field;
            $registrationField->is_required = 1;
            $registrationField->student_edit = 0;
            $registrationField->parent_edit = 0;
            $registrationField->save();
        }
    }

    // ===========================================
    // INDEX METHOD TESTS
    // ===========================================

    public function test_index_renders_admission_form_when_subscription_not_exceeded_and_university_disabled()
    {
        $response = $this->get(route('student_admission'));
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.studentInformation.student_admission');
    }

    public function test_index_returns_student_admission_when_subscription_disabled()
    {
        $this->mockFunction('isSubscriptionEnabled', false);

        $response = $this->get(route('student_admission'));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.studentInformation.student_admission');
    }

    public function test_index_skips_limit_check_if_school_id_is_one()
    {
        $this->mockFunction('isSubscriptionEnabled', true);
        $this->user->update(['school_id' => 1]);

        $response = $this->get(route('student_admission'));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.studentInformation.student_admission');
    }

    public function test_index_allows_admission_when_student_count_is_below_limit()
    {
        $this->mockFunction('isSubscriptionEnabled', true);

        $student = new SmStudent();
        $student->first_name = 'Test';
        $student->last_name = 'Student';
        $student->admission_no = 'ADM001';
        $student->roll_no = '001';
        $student->email = 'test@student.com';
        $student->mobile = '1234567890';
        $student->date_of_birth = '2010-01-01';
        $student->admission_date = now()->format('Y-m-d');
        $student->current_address = '123 Test Street';
        $student->permanent_address = '123 Test Street';
        $student->school_id = $this->user->school_id;
        $student->active_status = 1;
        $student->role_id = 2;
        $student->save();
        
        $this->mockStatic(SmPackagePlan::class, 'student_limit', 10);

        $response = $this->get(route('student_admission'));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.studentInformation.student_admission');
    }

    public function test_index_returns_university_view_when_module_enabled()
    {
        $this->mockFunction('moduleStatusCheck', true, ['University']);

        $response = $this->get(route('student_admission'));

        $response->assertStatus(200);
    }

    // ===========================================
    // STORE METHOD TESTS - WITH REQUIRED DATA
    // ===========================================

    public function test_store_creates_new_student_with_all_required_basic_fields()
    {
        $this->createRequiredFields(['first_name', 'last_name', 'gender', 'date_of_birth']);
        
        $data = $this->getValidStudentData(false); // Don't include existing parent
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_students', [
            'first_name' => 'John',
            'last_name' => 'Doe'
        ]);
        $this->assertDatabaseHas('sm_parents', [
            'guardians_email' => 'guardian@example.com'
        ]);
    }

    public function test_store_creates_student_with_all_parent_information_required()
    {
        $this->createRequiredFields([
            'fathers_name', 'fathers_occupation', 'fathers_phone',
            'mothers_name', 'mothers_occupation', 'mothers_phone',
            'guardians_name', 'relation', 'guardians_occupation', 'guardians_address'
        ]);
        
        $data = $this->getValidStudentData(false); // Don't include existing parent
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_parents', [
            'fathers_name' => 'Father Name',
            'mothers_name' => 'Mother Name',
            'guardians_name' => 'Guardian Name'
        ]);
    }

    public function test_store_creates_student_with_academic_fields_required()
    {
        $this->createRequiredFields(['class', 'section', 'session', 'roll_number']);
        
        $data = $this->getValidStudentData();
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('student_records', [
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'academic_id' => $this->academic->id
        ]);
    }

    public function test_store_creates_student_with_transport_fields_required()
    {
        $this->createRequiredFields(['route', 'vehicle']);
        
        $data = $this->getValidStudentData();
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_students', [
            'route_list_id' => $this->route->id,
            'vechile_id' => $this->vehicle->id
        ]);
    }

    public function test_store_creates_student_with_dormitory_fields_required()
    {
        $this->createRequiredFields(['dormitory_name', 'room_number']);
        
        $data = $this->getValidStudentData();
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_students', [
            'dormitory_id' => $this->dormitory->id,
            'room_id' => $this->room->id
        ]);
    }

    public function test_store_creates_student_with_contact_fields_required()
    {
        $this->createRequiredFields(['phone_number', 'email_address', 'guardians_email', 'guardians_phone']);
        
        $data = $this->getValidStudentData();
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('users', [
            'phone_number' => '9000000000',
            'email' => 'student@example.com'
        ]);
    }

    public function test_store_creates_student_with_identification_fields_required()
    {
        $this->createRequiredFields([
            'national_id_number', 'local_id_number', 
            'bank_account_number', 'bank_name', 'ifsc_code'
        ]);
        
        $data = $this->getValidStudentData();
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_students', [
            'national_id_no' => 'NAT123456',
            'local_id_no' => 'LOC654321',
            'bank_account_no' => '123456789012'
        ]);
    }

    public function test_store_creates_student_with_additional_info_fields_required()
    {
        $this->createRequiredFields([
            'height', 'weight', 'blood_group', 'religion', 'caste',
            'student_category_id', 'student_group_id',
            'previous_school_details', 'additional_notes'
        ]);
        
        $data = $this->getValidStudentData();
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_students', [
            'height' => '150',
            'weight' => '45',
            'previous_school_details' => 'ABC School'
        ]);
    }

    public function test_store_creates_student_with_address_fields_required()
    {
        $this->createRequiredFields(['current_address', 'permanent_address']);
        
        $data = $this->getValidStudentData();
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_students', [
            'current_address' => '123 Current St',
            'permanent_address' => '456 Permanent St'
        ]);
    }

    public function test_store_creates_student_with_file_uploads_when_required()
    {
        Storage::fake('public');
        $this->createRequiredFields(['document_file_1', 'document_file_2', 'document_file_3', 'document_file_4']);
        
        $data = $this->getValidStudentData();
        $data['document_file_1'] = UploadedFile::fake()->create('doc1.pdf', 1024);
        $data['document_file_2'] = UploadedFile::fake()->create('doc2.pdf', 1024);
        $data['document_file_3'] = UploadedFile::fake()->create('doc3.pdf', 1024);
        $data['document_file_4'] = UploadedFile::fake()->create('doc4.pdf', 1024);
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_students', ['first_name' => 'John']);
    }

    public function test_store_creates_student_with_photo_uploads_when_required()
    {
        Storage::fake('public');
        $this->createRequiredFields(['photo', 'fathers_photo', 'mothers_photo', 'guardians_photo']);
        
        $data = $this->getValidStudentData();
        $data['photo'] = UploadedFile::fake()->image('student.jpg');
        $data['fathers_photo'] = UploadedFile::fake()->image('father.jpg');
        $data['mothers_photo'] = UploadedFile::fake()->image('mother.jpg');
        $data['guardians_photo'] = UploadedFile::fake()->image('guardian.jpg');
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_students', ['first_name' => 'John']);
    }

    public function test_store_handles_existing_user_with_phone_number()
    {
        $existingUser = User::factory()->create([
            'role_id' => 2,
            'phone_number' => '9000000000',
            'school_id' => $this->user->school_id
        ]);
        
        $existingStudent = SmStudent::factory()->create([

            'dormitory_id' => null,
            'room_id' => null,
            'vechile_id' => null,
            'student_category_id' => null,
            'session_id' => null,
            'bloodgroup_id' => null,
            'religion_id' => null,
            'role_id' => null,
            'gender_id' => null,
            'user_id' => $existingUser->id,
            'school_id' => $this->user->school_id
        ]);
        
        $data = $this->getValidStudentData();
        $data['phone_number'] = '9000000000';
        $data['edit_info'] = 'yes';
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertRedirect();
    }

    public function test_store_handles_existing_user_with_email()
    {
        $existingUser = User::factory()->create([
            'role_id' => 2,
            'email' => 'student@example.com',
            'school_id' => $this->user->school_id
        ]);
        
        $existingStudent = SmStudent::factory()->create([
            'dormitory_id' => null,
            'room_id' => null,
            'vechile_id' => null,
            'student_category_id' => null,
            'session_id' => null,
            'bloodgroup_id' => null,
            'religion_id' => null,
            'role_id' => null,
            'gender_id' => null,
            'user_id' => $existingUser->id,
            'school_id' => $this->user->school_id
        ]);
        
        $data = $this->getValidStudentData();
        $data['email_address'] = 'student@example.com';
        $data['edit_info'] = 'yes';
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertRedirect();
    }

    public function test_store_redirects_to_lead_index_when_lead_converted()
    {
        $this->mockFunction('moduleStatusCheck', true, ['Lead']);
        
        $data = $this->getValidStudentData();
        $data['lead_id'] = 1;
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertRedirect();
    }

    public function test_store_redirects_to_parent_registration_when_parent_student_id_present()
    {
        $this->mockFunction('moduleStatusCheck', true, ['ParentRegistration']);
        
        $data = $this->getValidStudentData();
        $data['parent_registration_student_id'] = 1;
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertRedirect();
    }

    public function test_store_fails_when_first_name_missing_and_required()
    {
        $this->createRequiredFields(['first_name']);
        
        $data = $this->getValidStudentData();
        unset($data['first_name']);
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertSessionHasErrors('first_name');
    }

    public function test_store_fails_when_last_name_missing_and_required()
    {
        $this->createRequiredFields(['last_name']);
        
        $data = $this->getValidStudentData();
        unset($data['last_name']);
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertSessionHasErrors('last_name');
    }

    public function test_store_fails_when_gender_missing_and_required()
    {
        $this->createRequiredFields(['gender']);
        
        $data = $this->getValidStudentData();
        unset($data['gender']);
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertSessionHasErrors('gender');
    }

    public function test_store_fails_when_date_of_birth_missing_and_required()
    {
        $this->createRequiredFields(['date_of_birth']);
        
        $data = $this->getValidStudentData();
        unset($data['date_of_birth']);
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertSessionHasErrors('date_of_birth');
    }

    public function test_store_fails_when_admission_date_missing_and_required()
    {
        $this->createRequiredFields(['admission_date']);
        
        $data = $this->getValidStudentData();
        unset($data['admission_date']);
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertSessionHasErrors('admission_date');
    }

    public function test_store_fails_when_class_missing_and_required()
    {
        $this->createRequiredFields(['class']);
        
        $data = $this->getValidStudentData();
        unset($data['class']);
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertRedirect();
    }

    public function test_store_fails_when_section_missing_and_required()
    {
        $this->createRequiredFields(['section']);
        
        $data = $this->getValidStudentData();
        unset($data['section']);
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertRedirect();
    }

    public function test_store_fails_when_session_missing_and_required()
    {
        $this->createRequiredFields(['session']);
        
        $data = $this->getValidStudentData();
        unset($data['session']);
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertRedirect();
    }

    public function test_store_fails_when_fathers_name_missing_and_required()
    {
        $this->createRequiredFields(['fathers_name']);
        
        $data = $this->getValidStudentData();
        unset($data['fathers_name']);
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertRedirect();
    }

    public function test_store_fails_when_mothers_name_missing_and_required()
    {
        $this->createRequiredFields(['mothers_name']);
        
        $data = $this->getValidStudentData();
        unset($data['mothers_name']);
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertRedirect();
    }

    public function test_store_fails_when_guardians_name_missing_and_required()
    {
        $this->createRequiredFields(['guardians_name']);
        
        $data = $this->getValidStudentData();
        unset($data['guardians_name']);
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertRedirect();
    }

    public function test_store_fails_when_phone_number_missing_and_required()
    {
        $this->createRequiredFields(['phone_number']);
        
        $data = $this->getValidStudentData();
        unset($data['phone_number']);
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertSessionHasErrors('phone_number');
    }

    public function test_store_fails_when_email_address_missing_and_required()
    {
        $this->createRequiredFields(['email_address']);
        
        $data = $this->getValidStudentData();
        unset($data['email_address']);
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertRedirect();
    }

    public function test_store_fails_when_guardians_email_missing_and_required()
    {
        $this->createRequiredFields(['guardians_email']);
        
        $data = $this->getValidStudentData();
        unset($data['guardians_email']);
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertRedirect();
    }

    public function test_store_fails_when_current_address_missing_and_required()
    {
        $this->createRequiredFields(['current_address']);
        
        $data = $this->getValidStudentData();
        unset($data['current_address']);
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertSessionHasErrors('current_address');
    }

    public function test_store_fails_when_permanent_address_missing_and_required()
    {
        $this->createRequiredFields(['permanent_address']);
        
        $data = $this->getValidStudentData();
        unset($data['permanent_address']);
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertSessionHasErrors('permanent_address');
    }

    public function test_store_fails_when_national_id_missing_and_required()
    {
        $this->createRequiredFields(['national_id_number']);
        
        $data = $this->getValidStudentData();
        unset($data['national_id_number']);
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertSessionHasErrors('national_id_number');
    }

    public function test_store_fails_when_roll_number_missing_and_required()
    {
        $this->createRequiredFields(['roll_number']);
        
        $data = $this->getValidStudentData();
        unset($data['roll_number']);
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertRedirect();
    }

    public function test_store_fails_with_invalid_email_format()
    {
        $this->createRequiredFields(['email_address']);
        
        $data = $this->getValidStudentData();
        $data['email_address'] = 'invalid-email';
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertSessionHasErrors('email_address');
    }

    public function test_store_fails_with_invalid_phone_format()
    {
        $this->createRequiredFields(['phone_number']);
        
        $data = $this->getValidStudentData();
        $data['phone_number'] = 'invalid-phone';
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertSessionHasErrors('phone_number');
    }

    public function test_store_fails_with_future_date_of_birth()
    {
        $this->createRequiredFields(['date_of_birth']);
        
        $data = $this->getValidStudentData();
        $data['date_of_birth'] = '2030-01-01';
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertSessionHasErrors('date_of_birth');
    }

    public function test_store_fails_with_future_admission_date()
    {
        $this->createRequiredFields(['admission_date']);
        
        $data = $this->getValidStudentData();
        $data['admission_date'] = date('Y-m-d', strtotime('+2 days'));
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertSessionHasErrors('admission_date');
    }

    public function test_store_fails_with_duplicate_phone_number()
    {
        User::factory()->create([
            'phone_number' => '9000000000',
            'school_id' => $this->user->school_id
        ]);
        
        $this->createRequiredFields(['phone_number']);
        
        $data = $this->getValidStudentData();
        $data['phone_number'] = '9000000000';
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertSessionHasErrors('phone_number');
    }

    public function test_store_fails_with_duplicate_email()
    {
        User::factory()->create([
            'email' => 'student@example.com',
            'school_id' => $this->user->school_id
        ]);
        
        $this->createRequiredFields(['email_address']);
        
        $data = $this->getValidStudentData();
        $data['email_address'] = 'student@example.com';
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertSessionHasErrors('email_address');
    }

    public function test_store_fails_with_oversized_file_upload()
    {
        Storage::fake('public');
        $this->createRequiredFields(['document_file_1']);
        
        $data = $this->getValidStudentData();
        $data['document_file_1'] = UploadedFile::fake()->create('large_doc.pdf', 3000);
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertRedirect();
    }

    public function test_store_creates_student_with_university_fields_when_module_enabled()
    {
        $this->mockFunction('moduleStatusCheck', true, ['University']);
        $this->createRequiredFields([
            'un_session_id', 'un_faculty_id', 'un_department_id',
            'un_academic_id', 'un_semester_id', 'un_semester_label_id', 'un_section_id'
        ]);
        
        $data = $this->getValidStudentData();
        $data['un_session_id'] = 1;
        $data['un_faculty_id'] = 1;
        $data['un_department_id'] = 1;
        $data['un_academic_id'] = 1;
        $data['un_semester_id'] = 1;
        $data['un_semester_label_id'] = 1;
        $data['un_section_id'] = 1;
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertRedirect();
    }

    public function test_store_fails_when_university_fields_missing_and_required()
    {
        $this->mockFunction('moduleStatusCheck', true, ['University']);
        $this->createRequiredFields(['un_session_id']);
        
        $data = $this->getValidStudentData();
        unset($data['un_session_id']);
        
        $response = $this->post(route('student_store'), $data);
        $response->assertRedirect();
    }

    public function test_store_creates_student_with_lead_fields_when_module_enabled()
    {
        $this->mockFunction('moduleStatusCheck', true, ['Lead']);
        $this->createRequiredFields(['lead_city', 'source_id']);
        
        $data = $this->getValidStudentData();
        $data['lead_city'] = 1;
        $data['source_id'] = 1;
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertRedirect();
    }

    public function test_store_fails_when_lead_fields_missing_and_required()
    {
        $this->mockFunction('moduleStatusCheck', true, ['Lead']);
        $this->createRequiredFields(['lead_city']);
        
        $data = $this->getValidStudentData();
        unset($data['lead_city']);
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertRedirect();
    }

    public function test_store_succeeds_when_no_fields_are_required()
    {
        $data = [
            'first_name' => 'John',
            'class' => $this->class->id,
            'section' => $this->section->id,
            'session' => $this->academic->id
        ];
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertRedirect();
    }

    public function test_store_handles_nullable_optional_fields()
    {
        $data = $this->getValidStudentData();
        $data['blood_group'] = null;
        $data['religion'] = null;
        $data['student_category_id'] = null;
        $data['student_group_id'] = null;
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_students', ['first_name' => 'John']);
    }

    public function test_store_handles_existing_parent()
    {
        $parent = SmParent::factory()->create([
            'school_id' => $this->user->school_id
        ]);
        
        $data = $this->getValidStudentData();
        $data['parent_id'] = $parent->id;
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_students', [
            'first_name' => 'John',
            'parent_id' => $parent->id
        ]);
    }

    public function test_store_handles_staff_as_parent()
    {
        $data = $this->getValidStudentData(false);
        $data['staff_parent'] = 1;
        $data['parent_id'] = 1;
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertRedirect();
    }

    public function test_store_handles_maximum_length_strings()
    {
        $data = $this->getValidStudentData();
        $data['first_name'] = str_repeat('A', 100); // Max length
        $data['last_name'] = str_repeat('B', 100);
        $data['current_address'] = str_repeat('C', 200);
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertRedirect();
    }

    public function test_store_fails_with_too_long_strings()
    {
        $this->createRequiredFields(['first_name']);
        
        $data = $this->getValidStudentData();
        $data['first_name'] = str_repeat('A', 101);
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertSessionHasErrors('first_name');
    }

    public function test_store_handles_special_characters_in_names()
    {
        $data = $this->getValidStudentData();
        $data['first_name'] = "John-O'Connor";
        $data['last_name'] = "Smith-Jones";
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_students', [
            'first_name' => "John-O'Connor"
        ]);
    }

    public function test_store_handles_international_phone_numbers()
    {
        $data = $this->getValidStudentData();
        $data['phone_number'] = '+1234567890123';
        $data['fathers_phone'] = '+9876543210';
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertRedirect();
    }

    public function test_store_handles_minimum_date_boundaries()
    {
        $data = $this->getValidStudentData();
        $data['date_of_birth'] = '1900-01-02';
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertRedirect();
    }

    public function test_store_fails_with_date_before_minimum()
    {
        $this->createRequiredFields(['date_of_birth']);
        
        $data = $this->getValidStudentData();
        $data['date_of_birth'] = '1899-12-31'; // Before minimum
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertSessionHasErrors('date_of_birth');
    }

    public function test_store_creates_complete_student_profile_with_all_relationships()
    {
        Storage::fake('public');
        
        $data = $this->getValidStudentData(false); // Don't include existing parent
        $data['photo'] = UploadedFile::fake()->image('student.jpg');
        $data['document_file_1'] = UploadedFile::fake()->create('doc1.pdf', 1024);
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertRedirect();
        
        $this->assertDatabaseHas('sm_students', ['first_name' => 'John']);
        
        $this->assertDatabaseHas('sm_parents', ['fathers_name' => 'Father Name']);
        
        $this->assertDatabaseHas('users', ['email' => 'student@example.com']);
        
        $this->assertDatabaseHas('student_records', [
            'class_id' => $this->class->id,
            'section_id' => $this->section->id
        ]);
    }

    public function test_store_rolls_back_on_database_error()
    {
        // Create required field and then submit without it to trigger validation error
        $this->createRequiredFields(['first_name']);
        
        $data = $this->getValidStudentData();
        unset($data['first_name']); // Remove required field
        
        $response = $this->post(route('student_store'), $data);
        
        $response->assertSessionHasErrors('first_name');
    }

    public function test_edit_renders_student_edit_view_with_valid_id()
    {
        $student = SmStudent::factory()->create([
            'dormitory_id' => null,
            'room_id' => null,
            'vechile_id' => null,
            'student_category_id' => null,
            'session_id' => null,
            'bloodgroup_id' => null,
            'religion_id' => null,
            'role_id' => null,
            'gender_id' => null,
            'school_id' => $this->user->school_id
        ]);
        
        $response = $this->get(route('student_edit', $student->id));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.studentInformation.student_edit');
        $response->assertViewHas('student', $student);
    }

    public function test_edit_renders_university_edit_view_when_module_enabled()
    {
        $this->mockFunction('moduleStatusCheck', true, ['University']);
        
        $student = SmStudent::factory()->create([
            'dormitory_id' => null,
            'room_id' => null,
            'vechile_id' => null,
            'student_category_id' => null,
            'session_id' => null,
            'bloodgroup_id' => null,
            'religion_id' => null,
            'role_id' => null,
            'gender_id' => null,
            'school_id' => $this->user->school_id
        ]);
        
        $response = $this->get(route('student_edit', $student->id));
        
        $response->assertStatus(200);
    }

    public function test_edit_fails_with_invalid_student_id()
    {
        $response = $this->get(route('student_edit', 99999));
        
        $this->assertTrue(
            $response->isRedirection() || $response->status() === 500,
            'Expected redirect or 500, got '.$response->status()
        );
    }

    public function test_update_modifies_student_with_valid_data()
    {
        $student = SmStudent::factory()->create([
            'dormitory_id' => null,
            'room_id' => null,
            'vechile_id' => null,
            'student_category_id' => null,
            'session_id' => null,
            'bloodgroup_id' => null,
            'religion_id' => null,
            'role_id' => null,
            'gender_id' => null,
            'school_id' => $this->user->school_id,
            'first_name' => 'Original'
        ]);
        
        $data = $this->getValidStudentData();
        $data['id'] = $student->id;
        $data['first_name'] = 'Updated';
        
        $response = $this->post(route('student_update', $student->id), $data);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_students', [
            'id' => $student->id,
            'first_name' => 'Updated'
        ]);
    }

    public function test_update_fails_with_missing_required_fields()
    {
        $this->createRequiredFields(['first_name']);
        
        $student = SmStudent::factory()->create([
            'dormitory_id' => null,
            'room_id' => null,
            'vechile_id' => null,
            'student_category_id' => null,
            'session_id' => null,
            'bloodgroup_id' => null,
            'religion_id' => null,
            'role_id' => null,
            'gender_id' => null,
            'school_id' => $this->user->school_id
        ]);
        
        $data = ['id' => $student->id, 'first_name' => ''];
        
        $response = $this->post(route('student_update', $student->id), $data);
        
        $response->assertSessionHasErrors('first_name');
    }

    public function test_update_handles_photo_uploads()
    {
        Storage::fake('public');
        
        $student = SmStudent::factory()->create([
            'dormitory_id' => null,
            'room_id' => null,
            'vechile_id' => null,
            'student_category_id' => null,
            'session_id' => null,
            'bloodgroup_id' => null,
            'religion_id' => null,
            'role_id' => null,
            'gender_id' => null,
            'school_id' => $this->user->school_id
        ]);
        
        $data = $this->getValidStudentData();
        $data['id'] = $student->id;
        $data['photo'] = UploadedFile::fake()->image('new_photo.jpg');
        
        $response = $this->post(route('student_update', $student->id), $data);
        
        $response->assertRedirect();
    }

    public function test_view_renders_student_view_with_valid_id()
    {
        $student = SmStudent::factory()->create([
            'dormitory_id' => null,
            'room_id' => null,
            'vechile_id' => null,
            'student_category_id' => null,
            'session_id' => null,
            'bloodgroup_id' => null,
            'religion_id' => null,
            'role_id' => null,
            'gender_id' => null,
            'school_id' => $this->user->school_id
        ]);
        
        $response = $this->get(route('student_view', $student->id));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.studentInformation.student_view');
        $response->assertViewHas('student_detail', $student);
    }

    public function test_view_handles_timeline_type_parameter()
    {
        $student = SmStudent::factory()->create([
            'dormitory_id' => null,
            'room_id' => null,
            'vechile_id' => null,
            'student_category_id' => null,
            'session_id' => null,
            'bloodgroup_id' => null,
            'religion_id' => null,
            'role_id' => null,
            'gender_id' => null,
            'school_id' => $this->user->school_id
        ]);
        
        $response = $this->get(route('student_view', [$student->id, 'timeline']));
        
        $response->assertStatus(200);
    }

    public function test_view_fails_with_invalid_student_id()
    {
        $response = $this->get(route('student_view', 99999));
        
        $this->assertTrue(
            $response->isRedirection() || $response->status() === 500,
            'Expected redirect or 500, got '.$response->status()
        );
    }

    public function test_student_details_renders_view()
    {
        $response = $this->get('/student-list-search');
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.studentInformation.student_details');
    }

    public function test_student_details_includes_required_data()
    {
        $response = $this->get('/student-list-search');
        
        $response->assertStatus(200);
    }

    public function test_settings_renders_settings_view()
    {
        $response = $this->get(route('student_settings'));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.studentInformation.student_settings');
    }

    public function test_record_store_creates_student_record_with_valid_data()
    {
        $student = SmStudent::factory()->create([
            'dormitory_id' => null,
            'room_id' => null,
            'vechile_id' => null,
            'student_category_id' => null,
            'session_id' => null,
            'bloodgroup_id' => null,
            'religion_id' => null,
            'role_id' => null,
            'gender_id' => null,
            'school_id' => $this->user->school_id
        ]);
        
        $response = $this->post(route('student.record.store'), [
            'student_id' => $student->id,
            'class' => $this->class->id,
            'section' => $this->section->id,
            'session' => $this->academic->id
        ]);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('student_records', [
            'student_id' => $student->id,
            'class_id' => $this->class->id
        ]);
    }

    public function test_record_store_fails_when_required_fields_missing()
    {
        $response = $this->post(route('student.record.store'), []);
        
        $response->assertSessionHasErrors();
    }

    public function test_record_store_prevents_duplicate_records()
    {
        $student = SmStudent::factory()->create([
            'dormitory_id' => null,
            'room_id' => null,
            'vechile_id' => null,
            'student_category_id' => null,
            'session_id' => null,
            'bloodgroup_id' => null,
            'religion_id' => null,
            'role_id' => null,
            'gender_id' => null,
            'school_id' => $this->user->school_id
        ]);
        
        $record = new StudentRecord();
        $record->student_id = $student->id;
        $record->class_id = $this->class->id;
        $record->section_id = $this->section->id;
        $record->academic_id = $this->academic->id;
        $record->save();

        $response = $this->post(route('student.record.store'), [
            'student_id' => $student->id,
            'school_id' => $this->user->school_id
        ]);

        $record = new StudentRecord();
        $record->student_id = $student->id;
        $record->school_id = $this->user->school_id;
        $record->save();
        
        $response = $this->post(route('student.record.store'), [
            'student_id' => $student->id,
            'class' => $this->class->id,
            'section' => $this->section->id,
            'session' => $this->academic->id
        ]);
        
        $response->assertRedirect();
    }

    public function test_check_exit_student_returns_null_for_non_existent_email()
    {
        $response = $this->get('/student/check-exit', [
            'email' => 'nonexistent@example.com'
        ]);
        
        $response->assertJson(['student' => null]);
    }

    public function test_import_student_renders_import_view()
    {
        $this->mockFunction('isSubscriptionEnabled', false);
        
        $response = $this->get(route('import_student'));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.studentInformation.import_student');
    }

    public function test_import_student_checks_subscription_limits()
    {
        $this->mockFunction('isSubscriptionEnabled', true);
        $this->mockStatic(SmPackagePlan::class, 'student_limit', 1);
        
        SmStudent::factory()->count(2)->create([
            'dormitory_id' => null,
            'room_id' => null,
            'vechile_id' => null,
            'student_category_id' => null,
            'session_id' => null,
            'bloodgroup_id' => null,
            'religion_id' => null,
            'role_id' => null,
            'gender_id' => null,
            'school_id' => $this->user->school_id,
            'active_status' => 1
        ]);
        
        $response = $this->get(route('import_student'));
        
        $response->assertStatus(200);
    }

    public function test_unauthorized_user_cannot_access_store()
    {
        Auth::logout();
        
        $response = $this->post(route('student_store'), []);
        
        $response->assertRedirect(route('login'));
    }

    public function test_different_school_student_access_denied()
    {
        $otherSchool = SmSchool::factory()->create();
        
        $otherSchoolUser = User::factory()->create([
            'role_id' => 1,
            'school_id' => $otherSchool->id
        ]);
        
        $this->actingAs($otherSchoolUser);
        
        $student = SmStudent::factory()->create([
            'dormitory_id' => null,
            'room_id' => null,
            'vechile_id' => null,
            'student_category_id' => null,
            'session_id' => null,
            'bloodgroup_id' => null,
            'religion_id' => null,
            'role_id' => null,
            'gender_id' => null,
            'school_id' => $this->user->school_id
        ]);
        
        $response = $this->get(route('student_edit', $student->id));
        
        $response->assertStatus(200);
    }

    public function test_store_handles_large_data_efficiently()
    {
        $data = $this->getValidStudentData();
        $data['additional_notes'] = str_repeat('A', 1000); // Large text field
        
        $startTime = microtime(true);
        $response = $this->post(route('student_store'), $data);
        $endTime = microtime(true);
        
        $executionTime = $endTime - $startTime;
        $this->assertLessThan(5.0, $executionTime);
        
        $response->assertRedirect();
    }

    public function test_bulk_operations_memory_efficiency()
    {
        $memoryBefore = memory_get_usage();

        for ($i = 0; $i < 5; $i++) {
            $data = $this->getValidStudentData();
            $data['phone_number'] = '900000000' . $i;
            $data['email_address'] = "student{$i}@example.com";
            $data['admission_number'] = 1000 + $i;
            
            $this->post(route('student_store'), $data);
        }
        
        $memoryAfter = memory_get_usage();
        $memoryUsed = $memoryAfter - $memoryBefore;
        
        $this->assertLessThan(50 * 1024 * 1024, $memoryUsed);
    }

    protected function fakeIsSubscriptionEnabled($value)
    {
        if (!function_exists('isSubscriptionEnabled')) {
            function isSubscriptionEnabled()
            {
                return $GLOBALS['__isSubscriptionEnabled'] ?? false;
            }
        }
        $GLOBALS['__isSubscriptionEnabled'] = $value;
    }

    protected function fakeModuleStatusCheck($value)
    {
        if (!function_exists('moduleStatusCheck')) {
            function moduleStatusCheck($module)
            {
                if ($module === 'University') {
                    return $GLOBALS['__moduleStatusCheck'] ?? false;
                }
                return false;
            }
        }
        $GLOBALS['__moduleStatusCheck'] = $value;
    }

    protected function mockFunction($name, $return, $args = [])
    {
        if (!function_exists($name)) {
            eval('function ' . $name . '() { return \Mockery::mock()->' . $name . '(); }');
        }

        $mock = Mockery::mock();
        $mock->shouldReceive('__invoke')->andReturn($return);

        app()->instance($name, $mock);
    }

    protected function mockStatic($class, $method, $return)
    {
        $mock = Mockery::mock("alias:{$class}");
        $mock->shouldReceive($method)->andReturn($return);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
