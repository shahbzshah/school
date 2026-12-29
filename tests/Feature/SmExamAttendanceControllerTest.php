<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\User;
use App\Models\SmClass;
use App\Models\SmSection;
use App\Models\SmSubject;
use App\Models\SmExamType;
use App\Models\SmExamSchedule;
use App\Models\SmExam;
use App\Models\StudentRecord;
use App\Models\SmStudent;
use App\Models\SmExamAttendance;
use App\Models\SmExamAttendanceChild;
use App\Models\SmAssignSubject;
use Illuminate\Foundation\Testing\RefreshDatabase;

class SmExamAttendanceControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $school_id = 1;
    protected $academic_id = 1;
    protected $class;
    protected $section;
    protected $subject;
    protected $examType;
    protected $exam;
    protected $examSchedule;
    protected $studentRecord;
    protected $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create(['role_id' => 1, 'school_id' => $this->school_id]);
        $this->actingAs($this->user);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $this->class = SmClass::factory()->create([
            'school_id' => $this->school_id,
            'academic_id' => $this->academic_id,
        ]);
        $this->section = SmSection::factory()->create([
            'school_id' => $this->school_id,
        ]);
        $this->subject = SmSubject::factory()->create([
            'school_id' => $this->school_id,
            'academic_id' => $this->academic_id,
            'active_status' => 1,
        ]);
        $this->examType = SmExamType::factory()->create([
            'school_id' => $this->school_id,
            'academic_id' => $this->academic_id,
            'active_status' => 1,
        ]);
        $this->exam = SmExam::factory()->create([
            'exam_type_id' => $this->examType->id,
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'subject_id' => $this->subject->id,
            'academic_id' => $this->academic_id,
            'school_id' => $this->school_id,
        ]);
        $this->examSchedule = SmExamSchedule::factory()->create([
            'school_id' => $this->school_id,
            'academic_id' => $this->academic_id,
            'exam_term_id' => $this->examType->id,
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'subject_id' => $this->subject->id,
        ]);

        $this->student = SmStudent::factory()->create([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'school_id' => 1,
            'active_status' => 1,
            'academic_id' => 1,
            'dormitory_id' => null,
            'room_id' => null,
            'vechile_id' => null,
            'student_category_id' => null,
            'session_id' => null,
            'bloodgroup_id' => null,
            'religion_id' => null,
            'role_id' => null,
            'gender_id' => null,
        ]);

        $this->studentRecord = new StudentRecord();
        $this->studentRecord->student_id = $this->student->id;
        $this->studentRecord->class_id = $this->class->id;
        $this->studentRecord->section_id = $this->section->id;
        $this->studentRecord->academic_id = $this->academic_id;
        $this->studentRecord->school_id = $this->school_id;
        $this->studentRecord->is_promote = 0;
        $this->studentRecord->save();
    }

    public function test_exam_attendance_create_displays_form()
    {
        $response = $this->get(route('exam_attendance_create'));
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.examination.exam_attendance_create');
        $response->assertViewHas(['exams', 'classes', 'subjects']);
    }

    public function test_exam_attendance_search_without_requires_fields()
    {
        $response = $this->post(route('exam_attendance_create_search'), []);
        $response->assertSessionHasErrors(['exam', 'class', 'subject']);
    }

    public function test_exam_attendance_search_with_required_fields_and_students()
    {
        $response = $this->post(route('exam_attendance_create_search'), [
            'exam' => $this->examType->id,
            'class' => $this->class->id,
            'section' => $this->section->id,
            'subject' => $this->subject->id,
        ]);
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.examination.exam_attendance_create');
        $response->assertViewHas('students');
    }

    public function test_ajax_select_subject_returns_assigned_subjects_for_class_and_section(): void
    {
        $assignedSubject = new SmAssignSubject();
        $assignedSubject->class_id = $this->class->id;
        $assignedSubject->section_id = $this->section->id;
        $assignedSubject->subject_id = $this->subject->id;
        $assignedSubject->school_id = $this->school_id;
        $assignedSubject->academic_id = $this->academic_id;
        $assignedSubject->active_status = 1;
        $assignedSubject->save();

        $response = $this->get('/ajaxSelectSubject?'.http_build_query([
            'class' => $this->class->id,
            'section' => $this->section->id,
            'academic_id' => $this->academic_id,
        ]));

        $response->assertOk()
            ->assertJsonPath('0.0.id', $this->subject->id);
    }

    public function test_ajax_select_subject_returns_empty_list_without_class_or_section(): void
    {
        $response = $this->get('/ajaxSelectSubject?'.http_build_query([
            'class' => '',
            'section' => $this->section->id,
        ]));

        $response->assertOk()->assertExactJson([[]]);
    }

    public function test_exam_attendance_search_with_no_students_redirects_back()
    {
        StudentRecord::query()->delete();
        $response = $this->post(route('exam_attendance_create_search'), [
            'exam' => $this->examType->id,
            'class' => $this->class->id,
            'section' => $this->section->id,
            'subject' => $this->subject->id,
        ]);
        $response->assertRedirect('exam-attendance-create');
    }

    public function test_exam_attendance_store_requires_fields()
    {
        $response = $this->post(route('exam-attendance-store'), []);
        $response->assertStatus(302);
    }

    public function test_exam_attendance_store_with_valid_data_creates_attendance()
    {
        $attendance = [
            $this->studentRecord->id => [
                'student' => $this->studentRecord->student_id,
                'class' => $this->class->id,
                'section' => $this->section->id,
                'attendance_type' => 'P',
            ]
        ];
        $response = $this->post(route('exam-attendance-store'), [
            'exam_id' => $this->examType->id,
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'subject_id' => $this->subject->id,
            'attendance' => $attendance,
        ]);
        $response->assertRedirect('exam-attendance-create');
        $this->assertDatabaseHas('sm_exam_attendances', [
            'exam_id' => $this->exam->id,
            'subject_id' => $this->subject->id,
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
        ]);
        $this->assertDatabaseHas('sm_exam_attendance_children', [
            'student_record_id' => $this->studentRecord->id,
            'attendance_type' => 'P',
        ]);
    }
}
