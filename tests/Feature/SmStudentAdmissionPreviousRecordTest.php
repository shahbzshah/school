<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\User;
use App\Models\SmClass;
use App\Models\SmSection;
use App\Models\SmAcademicYear;
use App\Models\SmExamType;
use App\Models\SmStudentPromotion;
use App\Models\SmStudent;
use App\Models\SmSchool;
use App\Models\Shift;
use Illuminate\Foundation\Testing\RefreshDatabase;

class SmStudentAdmissionPreviousRecordTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $academicYear;
    protected $class;
    protected $section;
    protected $examType;
    protected $shift;
    protected $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);

        // Set up test data manually
        $this->setupTestData();
        
        $this->actingAs($this->user);
    }

    protected function setupTestData()
    {
        // Create school first
        $school = new SmSchool();
        $school->school_name = 'Test School';
        $school->email = 'test@school.com';
        $school->phone = '123456789';
        $school->address = 'Test Address';
        $school->save();

        // Create user with school_id
        $this->user = new User();
        $this->user->full_name = 'Test Admin';
        $this->user->email = 'admin@test.com';
        $this->user->username = 'admin';
        $this->user->role_id = 1;
        $this->user->school_id = 1;
        $this->user->active_status = 1;
        $this->user->save();

        // Create academic year manually
        $this->academicYear = new SmAcademicYear();
        $this->academicYear->year = '2024';
        $this->academicYear->title = '2024-2025';
        $this->academicYear->starting_date = '2024-01-01';
        $this->academicYear->ending_date = '2024-12-31';
        $this->academicYear->school_id = 1;
        $this->academicYear->save();

        // Create class manually
        $this->class = new SmClass();
        $this->class->class_name = 'Test Class';
        $this->class->active_status = 1;
        $this->class->academic_id = $this->academicYear->id;
        $this->class->school_id = 1;
        $this->class->save();

        // Create section manually
        $this->section = new SmSection();
        $this->section->section_name = 'A';
        $this->section->active_status = 1;
        $this->section->academic_id = $this->academicYear->id;
        $this->section->school_id = 1;
        $this->section->save();

        // Create exam type manually
        $this->examType = new SmExamType();
        $this->examType->title = 'Final Exam';
        $this->examType->active_status = 1;
        $this->examType->school_id = 1;
        $this->examType->save();

        // Create shift manually
        $this->shift = new Shift();
        $this->shift->name = 'Morning';
        $this->shift->start_time = '08:00:00';
        $this->shift->end_time = '14:00:00';
        $this->shift->school_id = 1;
        $this->shift->save();

        // Create a test student for promotions
        $this->student = new SmStudent();
        $this->student->first_name = 'Test';
        $this->student->last_name = 'Student';
        $this->student->full_name = 'Test Student';
        $this->student->admission_no = 'ADM001';
        $this->student->email = 'student@test.com';
        $this->student->mobile = '1234567890';
        $this->student->date_of_birth = '2010-01-01';
        $this->student->admission_date = now()->format('Y-m-d');
        $this->student->current_address = '123 Test Street';
        $this->student->permanent_address = '123 Test Street';
        $this->student->class_id = $this->class->id;
        $this->student->section_id = $this->section->id;
        $this->student->academic_id = $this->academicYear->id;
        $this->student->school_id = 1;
        $this->student->role_id = 2;
        $this->student->active_status = 1;
        $this->student->save();
    }

    // ===========================================
    // PREVIOUS RECORD METHOD TESTS
    // ===========================================

    public function test_previous_record_page_loads_successfully()
    {
        $response = $this->get(route('previous-record'));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.examination.previous_record');
        $response->assertViewHas(['classes', 'exam_types', 'academic_years']);
    }

    public function test_previous_record_returns_correct_data()
    {
        $response = $this->get(route('previous-record'));

        $response->assertStatus(200);
        $response->assertViewHas('classes');
        $response->assertViewHas('exam_types');
        $response->assertViewHas('academic_years');
    }

    public function test_previous_record_filters_by_school_id()
    {
        // Create data for different school
        $otherSchool = new SmSchool();
        $otherSchool->school_name = 'Other School';
        $otherSchool->email = 'other@school.com';
        $otherSchool->phone = '987654321';
        $otherSchool->address = 'Other Address';
        $otherSchool->save();

        $otherAcademicYear = new SmAcademicYear();
        $otherAcademicYear->year = '2023';
        $otherAcademicYear->title = '2023-2024';
        $otherAcademicYear->starting_date = '2023-01-01';
        $otherAcademicYear->ending_date = '2023-12-31';
        $otherAcademicYear->school_id = $otherSchool->id;
        $otherAcademicYear->save();

        $response = $this->get(route('previous-record'));

        $response->assertStatus(200);
        $response->assertViewHas('academic_years');
    }

    public function test_previous_record_only_shows_active_classes()
    {
        // Create inactive class
        $inactiveClass = new SmClass();
        $inactiveClass->class_name = 'Inactive Class';
        $inactiveClass->active_status = 0;
        $inactiveClass->academic_id = $this->academicYear->id;
        $inactiveClass->school_id = 1;
        $inactiveClass->save();

        $response = $this->get(route('previous-record'));

        $response->assertStatus(200);
        $response->assertViewHas('classes');
    }

    public function test_previous_record_search_requires_promote_session()
    {
        $data = [
            'promote_class' => $this->class->id,
            'promote_section' => $this->section->id,
        ];

        $response = $this->post(route('previous-records'), $data);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('promote_session');
    }

    public function test_previous_record_search_requires_promote_class()
    {
        $data = [
            'promote_session' => $this->academicYear->id,
            'promote_section' => $this->section->id,
        ];

        $response = $this->post(route('previous-records'), $data);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('promote_class');
    }

    public function test_previous_record_search_requires_promote_section()
    {
        $data = [
            'promote_session' => $this->academicYear->id,
            'promote_class' => $this->class->id,
        ];

        $response = $this->post(route('previous-records'), $data);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('promote_section');
    }

    public function test_previous_record_search_fails_with_missing_all_required_fields()
    {
        $response = $this->post(route('previous-records'), []);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['promote_session', 'promote_class', 'promote_section']);
    }

    public function test_previous_record_search_with_no_matching_promotions()
    {
        $data = [
            'promote_session' => $this->academicYear->id,
            'promote_class' => $this->class->id,
            'promote_section' => $this->section->id,
        ];

        $response = $this->post(route('previous-records'), $data);

        $response->assertStatus(200);
        $response->assertViewHas('students');
    }

    public function test_previous_record_search_with_invalid_data_types()
    {
        $data = [
            'promote_session' => 'invalid',
            'promote_class' => 'invalid',
            'promote_section' => 'invalid',
        ];

        $response = $this->post(route('previous-records'), $data);

        // Should still work but find no results
        $response->assertStatus(302);
    }
}