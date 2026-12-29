<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\User;
use App\Models\SmClass;
use App\Models\SmSection;
use App\Models\SmStudent;
use App\Models\SmStaff;
use App\Models\SmParent;
use App\Models\SmBaseSetup;
use App\Models\SmAcademicYear;
use App\Models\SmStudentCategory;
use App\Models\SmStudentAttendance;
use App\Models\StudentRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;

class SmStudentReportControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $school_id = 1;
    protected $academic_id = 1;
    protected $class;
    protected $section;
    protected $student;
    protected $parent;
    protected $studentRecord;
    protected $studentCategory;
    protected $baseSetups;
    protected $academicYear;

    protected function setUp(): void
    {
        parent::setUp();

        // Create user manually
        $this->user = new User();
        $this->user->full_name = 'Test Admin';
        $this->user->email = 'admin@test.com';
        $this->user->username = 'admin';
        $this->user->password = bcrypt('password');
        $this->user->role_id = 1;
        $this->user->school_id = $this->school_id;
        $this->user->save();

        $this->actingAs($this->user);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $this->setupTestData();
    }

    protected function setupTestData()
    {
        // Create academic year manually
        $this->academicYear = new SmAcademicYear();
        $this->academicYear->year = 2025;
        $this->academicYear->title = '2025-2026';
        $this->academicYear->starting_date = '2025-01-01';
        $this->academicYear->ending_date = '2025-12-31';
        $this->academicYear->school_id = $this->school_id;
        $this->academicYear->save();

        // Create class manually
        $this->class = new SmClass();
        $this->class->class_name = 'Test Class';
        $this->class->school_id = $this->school_id;
        $this->class->academic_id = $this->academicYear->id;
        $this->class->active_status = 1;
        $this->class->save();

        // Create section manually
        $this->section = new SmSection();
        $this->section->section_name = 'A';
        $this->section->school_id = $this->school_id;
        $this->section->active_status = 1;
        $this->section->save();

        // Create student category manually
        $this->studentCategory = new SmStudentCategory();
        $this->studentCategory->category_name = 'General';
        $this->studentCategory->school_id = $this->school_id;
        $this->studentCategory->save();

        // Create base setups manually for gender, religion, blood group
        $genderSetup = new SmBaseSetup();
        $genderSetup->base_group_id = 1;
        $genderSetup->base_setup_name = 'Male';
        $genderSetup->save();

        $religionSetup = new SmBaseSetup();
        $religionSetup->base_group_id = 2;
        $religionSetup->base_setup_name = 'Islam';
        $religionSetup->save();

        $bloodGroupSetup = new SmBaseSetup();
        $bloodGroupSetup->base_group_id = 3;
        $bloodGroupSetup->base_setup_name = 'A+';
        $bloodGroupSetup->save();

        $this->baseSetups = [
            'gender' => $genderSetup,
            'religion' => $religionSetup,
            'blood_group' => $bloodGroupSetup
        ];

        // Create parent manually
        $this->parent = new SmParent();
        $this->parent->fathers_name = 'John Doe';
        $this->parent->fathers_mobile = '1234567890';
        $this->parent->fathers_occupation = 'Engineer';
        $this->parent->mothers_name = 'Jane Doe';
        $this->parent->mothers_mobile = '0987654321';
        $this->parent->mothers_occupation = 'Teacher';
        $this->parent->guardians_name = 'John Doe';
        $this->parent->guardians_mobile = '1234567890';
        $this->parent->guardians_occupation = 'Engineer';
        $this->parent->guardians_relation = 'Father';
        $this->parent->guardians_email = 'parent@test.com';
        $this->parent->guardians_address = '123 Test Street';
        $this->parent->school_id = $this->school_id;
        $this->parent->save();

        // Create student manually
        $this->student = new SmStudent();
        $this->student->admission_no = 'ADM001';
        $this->student->roll_no = '001';
        $this->student->first_name = 'Test';
        $this->student->last_name = 'Student';
        $this->student->full_name = 'Test Student';
        $this->student->email = 'student@test.com';
        $this->student->mobile = '1234567890';
        $this->student->date_of_birth = '2010-01-01';
        $this->student->admission_date = now()->format('Y-m-d');
        $this->student->current_address = '123 Test Street';
        $this->student->permanent_address = '123 Test Street';
        $this->student->class_id = $this->class->id;
        $this->student->section_id = $this->section->id;
        $this->student->academic_id = $this->academicYear->id;
        $this->student->student_category_id = $this->studentCategory->id;
        $this->student->gender_id = $this->baseSetups['gender']->id;
        $this->student->bloodgroup_id = $this->baseSetups['blood_group']->id;
        $this->student->religion_id = $this->baseSetups['religion']->id;
        $this->student->parent_id = $this->parent->id;
        $this->student->school_id = $this->school_id;
        $this->student->role_id = 2;
        $this->student->active_status = 1;
        $this->student->save();

        // Create student record manually
        $this->studentRecord = new StudentRecord();
        $this->studentRecord->student_id = $this->student->id;
        $this->studentRecord->class_id = $this->class->id;
        $this->studentRecord->section_id = $this->section->id;
        $this->studentRecord->academic_id = $this->academicYear->id;
        $this->studentRecord->school_id = $this->school_id;
        $this->studentRecord->is_promote = 0;
        $this->studentRecord->roll_no = 11;
        $this->studentRecord->save();
    }

    // ===========================================
    // STUDENT REPORT TESTS
    // ===========================================

    public function test_student_report_page_loads_successfully()
    {
        $response = $this->get(route('student_report'));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.studentInformation.student_report');
        $response->assertViewHas(['classes', 'types', 'genders']);
    }

    public function test_student_report_search_requires_class_id_for_regular_module()
    {
        $response = $this->post(route('student_report_search'), [
            // Missing required class_id
        ]);
        
        $response->assertSessionHasErrors(['class_id']);
    }

    public function test_student_report_search_with_valid_class_id()
    {
        $response = $this->post(route('student_report_search'), [
            'class_id' => $this->class->id,
        ]);
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.studentInformation.student_report');
        $response->assertViewHas(['student_records', 'classes', 'types', 'genders']);
    }

    public function test_student_report_search_with_class_and_section()
    {
        $response = $this->post(route('student_report_search'), [
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
        ]);
        
        $response->assertStatus(200);
        $response->assertViewHas('student_records');
        
        $viewData = $response->original->getData();
        $this->assertNotEmpty($viewData['student_records']);
    }

    public function test_student_report_search_with_gender_filter()
    {
        $response = $this->post(route('student_report_search'), [
            'class_id' => $this->class->id,
            'gender' => $this->baseSetups['gender']->id,
        ]);
        
        $response->assertStatus(200);
        $response->assertViewHas('student_records');
        $response->assertViewHas('gender_id', $this->baseSetups['gender']->id);
    }

    public function test_student_report_search_with_type_filter()
    {
        $response = $this->post(route('student_report_search'), [
            'class_id' => $this->class->id,
            'type' => $this->studentCategory->id,
        ]);
        
        $response->assertStatus(200);
        $response->assertViewHas('student_records');
        $response->assertViewHas('type_id', $this->studentCategory->id);
    }

    public function test_student_report_search_with_all_filters()
    {
        $response = $this->post(route('student_report_search'), [
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'gender' => $this->baseSetups['gender']->id,
            'type' => $this->studentCategory->id,
        ]);
        
        $response->assertStatus(200);
        $response->assertViewHas([
            'student_records',
            'gender_id',
            'type_id',
            'class_id',
            'section_id'
        ]);
    }

    public function test_student_report_search_with_invalid_class_id()
    {
        $response = $this->post(route('student_report_search'), [
            'class_id' => 99999, // Non-existent class
        ]);
        
        $response->assertStatus(200);
        $viewData = $response->original->getData();
        $this->assertEmpty($viewData['student_records']);
    }

    public function test_student_report_search_without_required_data()
    {
        $response = $this->post(route('student_report_search'), []);
        
        $response->assertSessionHasErrors(['class_id']);
    }

    // ===========================================
    // STUDENT ATTENDANCE REPORT TESTS
    // ===========================================

    public function test_student_attendance_report_search_requires_all_fields()
    {
        $response = $this->post('/student-attendance-report-search', [
            // Missing required fields
        ]);
        
        $response->assertSessionHasErrors(['class', 'section', 'month', 'year']);
    }

    public function test_student_attendance_report_search_requires_class()
    {
        $response = $this->post('/student-attendance-report-search', [
            'section' => $this->section->id,
            'month' => '10',
            'year' => '2025',
        ]);
        
        $response->assertSessionHasErrors(['class']);
    }

    public function test_student_attendance_report_search_requires_section()
    {
        $response = $this->post('/student-attendance-report-search', [
            'class' => $this->class->id,
            'month' => '10',
            'year' => '2025',
        ]);
        
        $response->assertSessionHasErrors(['section']);
    }

    public function test_student_attendance_report_search_requires_month()
    {
        $response = $this->post('/student-attendance-report-search', [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'year' => '2025',
        ]);
        
        $response->assertSessionHasErrors(['month']);
    }

    public function test_student_attendance_report_search_requires_year()
    {
        $response = $this->post('/student-attendance-report-search', [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'month' => '10',
        ]);
        
        $response->assertSessionHasErrors(['year']);
    }

    public function test_student_attendance_report_search_with_valid_data()
    {
        $response = $this->get('/student-attendance-report-search', [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'month' => '10',
            'year' => '2025',
        ]);
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.studentInformation.student_attendance_report');
    }

    public function test_student_attendance_report_search_with_attendance_data()
    {
        // Create attendance record
        $attendance = new SmStudentAttendance();
        $attendance->student_id = $this->student->id;
        $attendance->class_id = $this->class->id;
        $attendance->section_id = $this->section->id;
        $attendance->attendance_date = '2025-10-15';
        $attendance->attendance_type = 'P';
        $attendance->academic_id = $this->academicYear->id;
        $attendance->school_id = $this->school_id;
        $attendance->save();

        $response = $this->get('/student-attendance-report-search', [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'month' => '10',
            'year' => '2025',
        ]);
        
        $response->assertStatus(200);
        $viewData = $response->original->getData();
    }

    public function test_student_attendance_report_print_with_invalid_class()
    {
        $response = $this->get("/student-attendance-print/99999/{$this->section->id}/10/2025");
        
        $response->assertStatus(404);
    }

    // ===========================================
    // GUARDIAN REPORT TESTS
    // ===========================================

    public function test_guardian_report_page_loads_successfully()
    {
        $response = $this->get(route('guardian_report'));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.studentInformation.guardian_report');
        $response->assertViewHas('classes');
    }

    public function test_guardian_report_search_requires_class_id()
    {
        $response = $this->post(route('guardian_report_search_new'), [
            // Missing required class_id
        ]);
        
        $response->assertSessionHasErrors(['class_id']);
    }

    public function test_guardian_report_search_with_valid_class_id()
    {
        $response = $this->post(route('guardian_report_search_new'), [
            'class_id' => $this->class->id,
        ]);
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.studentInformation.guardian_report');
        $response->assertViewHas([
            'student_records',
            'classes',
            'class_id'
        ]);
    }

    public function test_guardian_report_search_with_class_and_section()
    {
        $response = $this->post(route('guardian_report_search_new'), [
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
        ]);
        
        $response->assertStatus(200);
        $response->assertViewHas([
            'student_records',
            'class_id',
            'section_id'
        ]);
    }

    public function test_guardian_report_search_without_required_data()
    {
        $response = $this->post(route('guardian_report_search_new'), []);
        
        $response->assertSessionHasErrors(['class_id']);
    }

    public function test_guardian_report_search_with_invalid_class_id()
    {
        $response = $this->post(route('guardian_report_search_new'), [
            'class_id' => 99999, // Non-existent class
        ]);
        
        $response->assertStatus(200);
        $viewData = $response->original->getData();
        $this->assertEmpty($viewData['student_records']);
    }

    // ===========================================
    // STUDENT LOGIN REPORT TESTS
    // ===========================================

    public function test_student_login_report_page_loads_successfully()
    {
        $response = $this->get(route('student_login_report'));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.studentInformation.login_info');
        $response->assertViewHas('classes');
    }

    public function test_student_login_search_requires_class()
    {
        $response = $this->post(route('student_login_report_search'), [
            // Missing required class
        ]);
        
        $response->assertSessionHasErrors(['class']);
    }

    public function test_student_login_search_with_valid_class()
    {
        $response = $this->post(route('student_login_report_search'), [
            'class' => $this->class->id,
        ]);
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.studentInformation.login_info');
        $response->assertViewHas([
            'student_records',
            'classes',
            'class_id',
            'clas'
        ]);
    }

    public function test_student_login_search_with_class_and_section()
    {
        $response = $this->post(route('student_login_report_search'), [
            'class' => $this->class->id,
            'section' => $this->section->id,
        ]);
        
        $response->assertStatus(200);
        $response->assertViewHas([
            'student_records',
            'class_id',
            'section_id'
        ]);
    }

    public function test_student_login_search_without_required_data()
    {
        $response = $this->post(route('student_login_report_search'), []);
        
        $response->assertSessionHasErrors(['class']);
    }

    public function test_student_login_search_with_invalid_class()
    {
        $response = $this->post(route('student_login_report_search'), [
            'class' => 99999, // Non-existent class
        ]);
        
        $response->assertStatus(200);
        $viewData = $response->original->getData();
        $this->assertEmpty($viewData['student_records']);
    }

    // ===========================================
    // STUDENT HISTORY TESTS
    // ===========================================

    public function test_student_history_page_loads_successfully()
    {
        $response = $this->get(route('student_history'));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.studentInformation.student_history');
        $response->assertViewHas(['classes', 'years']);
    }

    public function test_student_history_search_requires_class()
    {
        $response = $this->post(route('student_history_search_new'), [
            // Missing required class
        ]);
        
        $response->assertSessionHasErrors(['class']);
    }

    public function test_student_history_search_with_valid_class()
    {
        $response = $this->post(route('student_history_search_new'), [
            'class' => $this->class->id,
        ]);
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.studentInformation.student_history');
        $response->assertViewHas([
            'students',
            'classes',
            'years',
            'class_id',
            'clas'
        ]);
    }

    public function test_student_history_search_with_admission_year()
    {
        $response = $this->post(route('student_history_search_new'), [
            'class' => $this->class->id,
            'admission_year' => '2025',
        ]);
        
        $response->assertStatus(200);
        $response->assertViewHas([
            'students',
            'class_id',
            'year'
        ]);
    }

    public function test_student_history_search_without_required_data()
    {
        $response = $this->post(route('student_history_search_new'), []);
        
        $response->assertSessionHasErrors(['class']);
    }

    public function test_student_history_search_with_invalid_class()
    {
        $response = $this->post(route('student_history_search_new'), [
            'class' => 99999, // Non-existent class
        ]);
        
        $response->assertStatus(200);
        $viewData = $response->original->getData();
        $this->assertEmpty($viewData['students']);
    }

    public function test_student_history_search_with_empty_admission_year()
    {
        $response = $this->post(route('student_history_search_new'), [
            'class' => $this->class->id,
            'admission_year' => '',
        ]);
        
        $response->assertStatus(200);
        $response->assertViewHas('students');
    }

    // ===========================================
    // STATIC METHOD TESTS
    // ===========================================

    public function test_class_section_student_static_method_with_valid_request()
    {
        $request = new \Illuminate\Http\Request([
            'academic_year' => $this->academicYear->id,
            'class' => $this->class->id,
            'section' => $this->section->id,
        ]);

        $studentIds = \App\Http\Controllers\Admin\StudentInfo\SmStudentReportController::classSectionStudent($request);
        
        $this->assertContains($this->student->id, $studentIds);
    }

    public function test_class_section_student_static_method_without_academic_year()
    {
        $request = new \Illuminate\Http\Request([
            'class' => $this->class->id,
            'section' => $this->section->id,
        ]);

        $studentIds = \App\Http\Controllers\Admin\StudentInfo\SmStudentReportController::classSectionStudent($request);
        
        $this->assertIsIterable($studentIds);
    }

    public function test_class_section_alumni_static_method()
    {
        // Create a graduated student record
        $graduatedStudentRecord = new StudentRecord();
        $graduatedStudentRecord->student_id = $this->student->id;
        $graduatedStudentRecord->class_id = $this->class->id;
        $graduatedStudentRecord->section_id = $this->section->id;
        $graduatedStudentRecord->academic_id = $this->academicYear->id;
        $graduatedStudentRecord->school_id = $this->school_id;
        $graduatedStudentRecord->is_promote = 1;
        $graduatedStudentRecord->is_graduate = 1;
        $graduatedStudentRecord->roll_no = 12;
        $graduatedStudentRecord->save();

        $request = new \Illuminate\Http\Request([
            'academic_year' => $this->academicYear->id,
            'class' => $this->class->id,
            'section' => $this->section->id,
        ]);

        $studentIds = \App\Http\Controllers\Admin\StudentInfo\SmStudentReportController::classSectionAlumni($request);
        
        $this->assertContains($this->student->id, $studentIds);
    }

    // ===========================================
    // EDGE CASE TESTS
    // ===========================================

    public function test_student_report_with_teacher_access()
    {
        // Create a teacher user
        $teacher = new User();
        $teacher->full_name = 'Test Teacher';
        $teacher->email = 'teacher@test.com';
        $teacher->username = 'teacher';
        $teacher->password = bcrypt('password');
        $teacher->role_id = 4; // Teacher role
        $teacher->school_id = $this->school_id;
        $teacher->save();

        // Create teacher staff record
        $staff = new SmStaff();
        $staff->full_name = 'Test Teacher';
        $staff->email = 'teacher@test.com';
        $staff->mobile = '1234567890';
        $staff->user_id = $teacher->id;
        $staff->role_id = 4;
        $staff->school_id = $this->school_id;
        $staff->save();

        $this->actingAs($teacher);

        $response = $this->get('/student-attendance-report');
        $response->assertStatus(200);
    }

    public function test_student_attendance_report_with_no_students()
    {
        // Delete the student record
        $this->studentRecord->delete();
        $this->student->delete();

        $response = $this->get('/student-attendance-report-search', [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'month' => '10',
            'year' => '2025',
        ]);
        
        $response->assertStatus(200);
        $viewData = $response->original->getData();
    }

    public function test_guardian_report_with_no_parent_data()
    {
        // Update student to have no parent
        $this->student->parent_id = null;
        $this->student->save();

        $response = $this->post(route('guardian_report_search_new'), [
            'class_id' => $this->class->id,
        ]);
        
        $response->assertStatus(200);
        $response->assertViewHas('student_records');
    }

    public function test_student_report_search_with_invalid_filters()
    {
        $response = $this->post(route('student_report_search'), [
            'class_id' => $this->class->id,
            'gender' => 99999, // Invalid gender
            'type' => 99999, // Invalid type
        ]);
        
        $response->assertStatus(200);
        $viewData = $response->original->getData();
        $this->assertEmpty($viewData['student_records']);
    }

    public function test_attendance_report_with_future_date()
    {
        $response = $this->get('/student-attendance-report-search', [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'month' => '12',
            'year' => '2030', // Future year
        ]);
        
        $response->assertStatus(200);
    }

    public function test_student_history_with_specific_admission_year_filter()
    {
        // Update student admission date
        $this->student->admission_date = '2024-01-01';
        $this->student->save();

        $response = $this->post(route('student_history_search_new'), [
            'class' => $this->class->id,
            'admission_year' => '2024',
        ]);
        
        $response->assertStatus(200);
        $viewData = $response->original->getData();
    }
}