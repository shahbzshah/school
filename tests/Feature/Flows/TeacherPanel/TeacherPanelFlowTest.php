<?php

namespace Tests\Feature\Flows\TeacherPanel;

use App\Models\SmClass;
use App\Models\SmSection;
use App\Models\SmStaff;
use App\Models\SmSubject;
use App\Models\StudentRecord;
use App\Models\SmStudent;
use App\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Complete Teacher Panel lifecycle.
 */
class TeacherPanelFlowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('en');
    }

    protected function tearDown(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        parent::tearDown();
    }

    public function test_teacher_can_view_own_routine(): void
    {
        $b = $this->baseData();
        app()->instance('permission', ['view_teacher_routine']);

        $this->actingAs($b['teacherUser'])->get('/view-teacher-routine')->assertOk();
    }

    public function test_guest_cannot_visit_teacher_panel(): void
    {
        $this->get('/view-teacher-routine')->assertRedirect('/login');
    }

    public function test_teacher_can_view_homework_pages(): void
    {
        $b = $this->baseData();
        app()->instance('permission', ['homework-list', 'add-homeworks']);

        $this->actingAs($b['teacherUser'])->get('/homework-list')->assertOk();
        $this->actingAs($b['teacherUser'])->get('/add-homeworks')->assertOk();
    }

    public function test_teacher_can_view_student_attendance_page(): void
    {
        $b = $this->baseData();
        app()->instance('permission', ['student_attendance']);

        $this->actingAs($b['teacherUser'])->get('/student-attendance')->assertOk();
    }

    public function test_teacher_can_view_assigned_subject_page(): void
    {
        $b = $this->baseData();
        app()->instance('permission', ['assign_subject']);

        $this->actingAs($b['teacherUser'])->get('/assign-subject')->assertOk();
    }

    public function test_teacher_can_view_class_routine_page(): void
    {
        $b = $this->baseData();
        app()->instance('permission', ['class_routine']);

        $this->actingAs($b['teacherUser'])->get('/class-routine')->assertOk();
    }

    public function test_teacher_can_view_class_report_page(): void
    {
        $b = $this->baseData();
        app()->instance('permission', ['class_report']);

        $this->actingAs($b['teacherUser'])->get('/class-report')->assertOk();
    }

    public function test_teacher_cannot_access_exam_settings(): void
    {
        $b = $this->baseData();

        $this->actingAs($b['teacherUser'])->get('/exam-settings')->assertStatus(403);
    }

    public function test_teacher_api_endpoints_require_valid_token(): void
    {
        $this->getJson('/api/v2/teacher-homework-list')->assertStatus(401);
    }

    public function test_teacher_api_returns_teacher_data(): void
    {
        $b = $this->baseData();
        $token = $b['teacherUser']->createToken('TeacherPanelFlowTest')->accessToken;

        foreach ([
            '/api/v2/teacher-homework-list',
            '/api/v2/teacher-book-list',
            '/api/v2/teacher-notice-list',
            '/api/v2/teacher-leave-list',
            '/api/v2/teacher-attendance-classes',
            '/api/v2/subjects',
        ] as $path) {
            $this->withHeader('Authorization', 'Bearer '.$token)
                ->getJson($path)
                ->assertOk()
                ->assertJson(['success' => true]);
        }
    }

    public function test_teacher_class_routine_api_requires_class_and_section(): void
    {
        $b = $this->baseData();
        $token = $b['teacherUser']->createToken('TeacherRoutineValidation')->accessToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v2/class-routine')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['class_id', 'section_id']);
    }

    // =====================================================================
    // Helpers
    // =====================================================================

    private function baseData(): array
    {
        $year = \App\Models\SmAcademicYear::where('school_id', 1)->first();
        $class = SmClass::factory()->create([
            'class_name' => 'Teacher Panel Class',
            'school_id' => 1,
            'academic_id' => $year->id,
            'active_status' => 1,
        ]);
        $section = SmSection::factory()->create([
            'section_name' => 'Teacher Panel Section',
            'school_id' => 1,
            'academic_id' => $year->id,
            'active_status' => 1,
        ]);
        DB::table('sm_class_sections')->insert([
            'class_id' => $class->id,
            'section_id' => $section->id,
            'school_id' => 1,
            'academic_id' => $year->id,
            'active_status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $subject = SmSubject::factory()->create([
            'subject_name' => 'Teacher Panel Subject',
            'subject_code' => 'TP-SUB-1',
            'school_id' => 1,
            'academic_id' => $year->id,
            'active_status' => 1,
        ]);
        $teacherUser = User::factory()->create([
            'full_name' => 'Teacher Panel User',
            'email' => 'teacher-panel-user@infixedu.com',
            'role_id' => 4,
            'school_id' => 1,
            'active_status' => 1,
            'access_status' => 1,
        ]);
        $teacher = SmStaff::factory()->create([
            'full_name' => 'Teacher Panel User',
            'user_id' => $teacherUser->id,
            'role_id' => 4,
            'school_id' => 1,
            'active_status' => 1,
        ]);
        DB::table('sm_assign_subjects')->insert([
            'class_id' => $class->id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'school_id' => 1,
            'academic_id' => $year->id,
            'active_status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $studentUser = User::factory()->create([
            'full_name' => 'Teacher Panel Student',
            'email' => 'teacher-panel-student@infixedu.com',
            'role_id' => 2,
            'school_id' => 1,
            'active_status' => 1,
            'access_status' => 1,
        ]);
        $student = SmStudent::factory()->create([
            'user_id' => $studentUser->id,
            'class_id' => $class->id,
            'section_id' => $section->id,
            'school_id' => 1,
            'academic_id' => $year->id,
            'active_status' => 1,
        ]);
        StudentRecord::create([
            'student_id' => $student->id,
            'class_id' => $class->id,
            'section_id' => $section->id,
            'school_id' => 1,
            'academic_id' => $year->id,
            'active_status' => 1,
            'is_promote' => 0,
        ]);

        return compact('year', 'class', 'section', 'subject', 'teacher', 'teacherUser', 'studentUser', 'student');
    }
}
