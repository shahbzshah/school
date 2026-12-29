<?php

namespace Tests\Feature\Flows\ExamSystem;

use App\Models\CustomResultSetting;
use App\Models\ExamStepSkip;
use App\Models\SmClass;
use App\Models\SmClassRoom;
use App\Models\SmClassTime;
use App\Models\SmExamType;
use App\Models\SmMarksGrade;
use App\Models\SmParent;
use App\Models\SmSection;
use App\Models\SmStaff;
use App\Models\SmStudent;
use App\Models\SmSubject;
use App\Models\StudentRecord;
use App\User;
use Illuminate\Support\Facades\DB;
use Modules\ExamPlan\Entities\AdmitCardSetting;
use Modules\ExamPlan\Entities\SeatPlanSetting;
use Tests\TestCase;

/**
 * Complete Exam System flow (admin settings, lifecycle, panels and API).
 *
 * This file is self-contained and does not modify any existing test file or
 * application code.
 */
class ExamSystemFlowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('en');
    }

    protected function tearDown(): void
    {
        // Student/Parent middleware calls native session_start(); close it so
        // it does not leak into the next test in the same process.
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        parent::tearDown();
    }

    // =====================================================================
    // Admin panel - settings and page visits
    // =====================================================================

    public function test_exam_management_pages_visit_successfully(): void
    {
        $admin = $this->makeAdmin();

        $paths = [
            '/exam',
            '/exam-type',
            '/marks-grade',
            '/exam-settings',
            '/custom-result-setting',
            '/exam-report-position',
            '/all-exam-report-position',
            '/exam-schedule',
            '/marks-register',
            '/marks-register-create',
            '/exam-attendance',
            '/exam-attendance-create',
            '/seat-plan',
            '/seat-plan-create',
            '/send-marks-by-sms',
        ];

        foreach ($paths as $path) {
            $this->actingAs($admin)->get($path)->assertOk();
        }
    }

    public function test_exam_page_renders_expected_view_and_data(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();

        $response = $this->actingAs($admin)->get('/exam');

        $response->assertOk();
        $response->assertViewIs('backEnd.examination.exam');
        $response->assertViewHas('exams');
        $response->assertViewHas('classes');
        $response->assertViewHas('subjects');
        $response->assertViewHas('exams_types');
        $response->assertViewHas('sections');
    }

    public function test_exam_settings_page_renders_expected_view_and_data(): void
    {
        $admin = $this->makeAdmin();

        $response = $this->actingAs($admin)->get('/exam-settings');

        $response->assertOk();
        $response->assertViewIs('backEnd.examination.exam_settings');
        $response->assertViewHas('content_infos');
        $response->assertViewHas('exams');
    }

    public function test_exam_format_setting_can_be_created(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();

        $response = $this->actingAs($admin)->post('/save-exam-content', [
            'format_for' => 'term_exam',
            'exam_type' => $b['examType']->id,
            'title' => 'Flow Exam Content',
            'publish_date' => '2026-03-03',
            'start_date' => '2026-03-01',
            'end_date' => '2026-03-02',
        ]);

        $response->assertRedirect('exam-settings');
        $this->assertDatabaseHas('sm_exam_settings', [
            'exam_type' => $b['examType']->id,
            'title' => 'Flow Exam Content',
            'school_id' => 1,
        ]);
    }

    public function test_exam_format_setting_requires_format_and_publish_date(): void
    {
        $admin = $this->makeAdmin();

        $response = $this->actingAs($admin)->post('/save-exam-content', []);

        $response->assertSessionHasErrors(['format_for', 'publish_date']);
    }

    public function test_exam_type_can_be_created_and_updated(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->post('/exam-type-store', [
            'exam_type_title' => 'Flow Midterm',
            'is_average' => 'no',
        ])->assertRedirect('exam-type');

        $this->assertDatabaseHas('sm_exam_types', [
            'title' => 'Flow Midterm',
            'active_status' => 1,
            'school_id' => 1,
        ]);

        $examType = SmExamType::where('title', 'Flow Midterm')->first();

        $this->actingAs($admin)->post('/exam-type-update', [
            'id' => $examType->id,
            'exam_type_title' => 'Flow Finalterm',
            'is_average' => 'yes',
            'average_mark' => 80,
        ])->assertRedirect('exam-type');

        $this->assertDatabaseHas('sm_exam_types', [
            'id' => $examType->id,
            'title' => 'Flow Finalterm',
            'is_average' => 1,
            'average_mark' => 80,
        ]);
    }

    public function test_exam_type_requires_a_title(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post('/exam-type-store', ['is_average' => 'no'])
            ->assertSessionHasErrors('exam_type_title');
    }

    public function test_marks_grade_can_be_created_and_deleted(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->post(route('marks-grade-store'), [
            'grade_name' => 'Flow A+',
            'gpa' => 5,
            'percent_from' => 80,
            'percent_upto' => 100,
            'grade_from' => 80,
            'grade_upto' => 100,
            'description' => 'Excellent',
        ])->assertRedirect();

        $this->assertDatabaseHas('sm_marks_grades', [
            'grade_name' => 'Flow A+',
            'school_id' => 1,
        ]);

        $grade = SmMarksGrade::where('grade_name', 'Flow A+')->first();

        $this->actingAs($admin)
            ->delete(route('marks-grade-delete', $grade->id))
            ->assertRedirect('marks-grade');

        $this->assertDatabaseMissing('sm_marks_grades', ['id' => $grade->id]);
    }

    public function test_marks_grade_requires_required_fields(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post(route('marks-grade-store'), [])
            ->assertSessionHasErrors([
                'grade_name', 'gpa', 'percent_from', 'percent_upto', 'grade_from', 'grade_upto',
            ]);
    }

    public function test_custom_result_setting_can_be_saved(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();

        $this->actingAs($admin)->post('/custom-result-setting/store', [
            'exam_type_percent' => [$b['examType']->id => 100],
        ])->assertRedirect('custom-result-setting');

        $this->assertDatabaseHas('custom_result_settings', [
            'exam_type_id' => $b['examType']->id,
            'exam_percentage' => 100,
            'school_id' => 1,
        ]);
        $this->assertDatabaseHas('sm_exam_types', [
            'id' => $b['examType']->id,
            'percentage' => 100,
        ]);
    }

    public function test_merit_list_setting_can_be_saved(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->post('/merit-list-settings', [
            'value' => 'total_mark',
        ])->assertOk();

        $this->assertDatabaseHas('custom_result_settings', [
            'merit_list_setting' => 'total_mark',
            'school_id' => 1,
        ]);
    }

    public function test_exam_step_skip_setting_can_be_saved(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->post('/exam_step_skip', [
            'item' => ['exam_schedule'],
        ])->assertRedirect();

        $this->assertDatabaseHas('exam_step_skips', [
            'name' => 'exam_schedule',
            'school_id' => 1,
        ]);
    }

    // =====================================================================
    // Admin panel - exam lifecycle
    // =====================================================================

    public function test_exam_can_be_created_with_setup_and_routine(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();

        $response = $this->actingAs($admin)->post('/exam', $this->singleExamPayload($b));

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_exams', [
            'exam_type_id' => $b['examType']->id,
            'class_id' => $b['class']->id,
            'section_id' => $b['section']->id,
            'subject_id' => $b['subject']->id,
            'school_id' => 1,
            'academic_id' => 1,
        ]);
        $this->assertDatabaseHas('sm_exam_setups', [
            'exam_term_id' => $b['examType']->id,
            'exam_title' => 'Written',
            'exam_mark' => 100,
        ]);
        $this->assertDatabaseHas('sm_exam_schedules', [
            'exam_term_id' => $b['examType']->id,
            'class_id' => $b['class']->id,
            'section_id' => $b['section']->id,
            'subject_id' => $b['subject']->id,
        ]);
    }

    public function test_exam_creation_requires_required_fields(): void
    {
        $admin = $this->makeAdmin();

        $response = $this->actingAs($admin)->post('/exam', ['exam_system' => 'single']);

        $response->assertSessionHasErrors([
            'exams_type', 'class_id', 'section_ids', 'subject_id', 'date',
            'teacher_id', 'start_time', 'end_time', 'room',
        ]);
    }

    public function test_exam_marks_setup_can_be_saved(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();

        $response = $this->actingAs($admin)->post('/exam-setup-store', [
            'exam_term_id' => $b['examType']->id,
            'class' => $b['class']->id,
            'section' => $b['section']->id,
            'subject' => $b['subject']->id,
            'total_exam_mark' => 100,
            'totalMark' => 100,
            'exam_title' => ['MCQ'],
            'exam_mark' => [100],
        ]);

        $response->assertRedirect('exam');
        $this->assertDatabaseHas('sm_exam_setups', [
            'exam_term_id' => $b['examType']->id,
            'class_id' => $b['class']->id,
            'section_id' => $b['section']->id,
            'subject_id' => $b['subject']->id,
            'exam_title' => 'MCQ',
            'exam_mark' => 100,
        ]);
    }

    public function test_exam_routine_can_be_stored(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();

        $response = $this->actingAs($admin)->post('/add-exam-routine-store', [
            'class_id' => $b['class']->id,
            'section_id' => $b['section']->id,
            'exam_type_id' => $b['examType']->id,
            'routine' => [[
                'subject' => $b['subject']->id,
                'teacher_id' => $b['teacher']->id,
                'date' => '2026-04-10',
                'start_time' => '09:00',
                'end_time' => '11:00',
                'room' => $b['room']->id,
                'section' => $b['section']->id,
            ]],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_exam_schedules', [
            'exam_term_id' => $b['examType']->id,
            'class_id' => $b['class']->id,
            'section_id' => $b['section']->id,
            'subject_id' => $b['subject']->id,
            'date' => '2026-04-10',
        ]);
    }

    public function test_marks_register_can_store_marks(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();
        $student = $this->studentScenario($b['class'], $b['section']);

        $this->createExam($admin, $b);
        $setup = DB::table('sm_exam_setups')->where('exam_term_id', $b['examType']->id)->first();

        SmMarksGrade::factory()->create([
            'grade_name' => 'Flow Range',
            'gpa' => 5,
            'percent_from' => 0,
            'percent_upto' => 100,
            'school_id' => 1,
            'academic_id' => 1,
            'active_status' => 1,
        ]);

        $response = $this->actingAs($admin)->post('/marks_register_store', [
            'exam_id' => $b['examType']->id,
            'class_id' => $b['class']->id,
            'section_id' => $b['section']->id,
            'subject_id' => $b['subject']->id,
            'markStore' => [
                $student['record']->id => [
                    'student' => $student['student']->id,
                    'marks' => [75],
                    'exam_Sids' => [$setup->id],
                    'admission_no' => $student['student']->admission_no,
                    'roll_no' => $student['student']->roll_no,
                    'teacher_remarks' => '',
                ],
            ],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_mark_stores', [
            'exam_term_id' => $b['examType']->id,
            'student_id' => $student['student']->id,
            'total_marks' => 75,
            'school_id' => 1,
        ]);
        $this->assertDatabaseHas('sm_result_stores', [
            'exam_type_id' => $b['examType']->id,
            'student_id' => $student['student']->id,
        ]);
    }

    public function test_marks_register_search_requires_exam_class_subject(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post('/marks-register-create', [])
            ->assertSessionHasErrors(['exam', 'class', 'subject']);
    }

    public function test_exam_attendance_can_be_stored(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();
        $student = $this->studentScenario($b['class'], $b['section']);

        $this->createExam($admin, $b);

        $response = $this->actingAs($admin)->post('/exam-attendance-store', [
            'exam_id' => $b['examType']->id,
            'class_id' => $b['class']->id,
            'section_id' => $b['section']->id,
            'subject_id' => $b['subject']->id,
            'attendance' => [
                $student['record']->id => [
                    'student' => $student['student']->id,
                    'attendance_type' => 1,
                ],
            ],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_exam_attendances', [
            'exam_id' => DB::table('sm_exams')->where('exam_type_id', $b['examType']->id)->value('id'),
            'school_id' => 1,
        ]);
        $this->assertDatabaseHas('sm_exam_attendance_children', [
            'student_id' => $student['student']->id,
            'attendance_type' => 1,
            'school_id' => 1,
        ]);
    }

    public function test_exam_attendance_search_requires_exam_class_subject(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post('/exam-attendance-create', [])
            ->assertSessionHasErrors(['exam', 'class', 'subject']);
    }

    public function test_seat_plan_can_be_stored(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();
        $this->createExam($admin, $b);
        $examId = DB::table('sm_exams')->where('exam_type_id', $b['examType']->id)->value('id');

        $response = $this->actingAs($admin)->post('/seat-plan-store', [
            'exam_id' => $examId,
            'subject_id' => $b['subject']->id,
            'class_id' => $b['class']->id,
            'section_id' => $b['section']->id,
            'exam_date' => '2026-05-10',
            'start_time' => '09:00',
            'end_time' => '11:00',
            'room' => [$b['room']->id],
            'assign_student' => [1],
        ]);

        $response->assertRedirect('seat-plan');
        $this->assertDatabaseHas('sm_seat_plans', [
            'exam_id' => $examId,
            'subject_id' => $b['subject']->id,
            'class_id' => $b['class']->id,
            'section_id' => $b['section']->id,
            'date' => '2026-05-10',
            'school_id' => 1,
        ]);
        $this->assertDatabaseHas('sm_seat_plan_children', [
            'room_id' => $b['room']->id,
            'assign_students' => 1,
            'date' => '2026-05-10',
        ]);
    }

    public function test_seat_plan_search_requires_criteria(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post('/seat-plan-search', [])
            ->assertSessionHasErrors(['exam', 'subject', 'class', 'section']);
    }

    // =====================================================================
    // ExamPlan module - admit card and seat plan
    // =====================================================================

    public function test_admit_card_and_seat_plan_pages_visit_successfully(): void
    {
        $admin = $this->makeAdmin();
        DB::table('admit_card_settings')->insert(['school_id' => 1, 'academic_id' => 1, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('seat_plan_settings')->insert(['school_id' => 1, 'academic_id' => 1, 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($admin)->get('/examplan/admitcard')->assertOk();
        $this->actingAs($admin)->get('/examplan/admitcard/setting')->assertOk();
        $this->actingAs($admin)->get('/examplan/seatplan')->assertOk();
        $this->actingAs($admin)->get('/examplan/seatplan/setting')->assertOk();
    }

    public function test_admit_card_search_requires_exam_class_section(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post('/examplan/admitcard', [])
            ->assertRedirect(route('examplan.admitcard.index'))
            ->assertSessionHasErrors(['exam', 'class', 'section']);
    }

    public function test_admit_card_setting_can_be_updated(): void
    {
        $admin = $this->makeAdmin();
        DB::table('admit_card_settings')->insert(['school_id' => 1, 'academic_id' => 1, 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($admin)->post('/examplan/admitcard/settingUpdate', [
            'student_photo' => '1',
            'student_name' => 'yes',
            'admission_no' => 'yes',
            'class_section' => 'yes',
            'exam_name' => 'yes',
            'academic_year' => '2026',
            'principal_signature' => 'Principal',
            'gaurdian_name' => 'Parent',
            'school_address' => 'School Address',
            'student_download' => 1,
            'parent_download' => 1,
            'student_notification' => 1,
            'parent_notification' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('admit_card_settings', [
            'school_id' => 1,
            'student_photo' => '1',
            'student_download' => 1,
            'parent_download' => 1,
        ]);
    }

    public function test_seat_plan_setting_can_be_updated(): void
    {
        $admin = $this->makeAdmin();
        DB::table('seat_plan_settings')->insert(['school_id' => 1, 'academic_id' => 1, 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($admin)->post('/examplan/seatplan/settingUpdate', [
            'school_name' => 'Flow School',
            'student_photo' => '1',
            'student_name' => 'yes',
            'roll_no' => 'yes',
            'admission_no' => 'yes',
            'class_section' => 'yes',
            'exam_name' => 'yes',
            'academic_year' => '2026',
        ])->assertRedirect();

        $this->assertDatabaseHas('seat_plan_settings', [
            'school_id' => 1,
            'school_name' => 'Flow School',
            'student_photo' => '1',
        ]);
    }

    // =====================================================================
    // Student / Parent panels
    // =====================================================================

    public function test_student_result_page_visits_successfully(): void
    {
        $b = $this->baseData();
        $student = $this->studentScenario($b['class'], $b['section']);

        app()->instance('permission', ['student_result']);

        $this->actingAs($student['user'])
            ->get('/student-result')
            ->assertOk();
    }

    public function test_student_exam_schedule_page_visits_successfully(): void
    {
        $b = $this->baseData();
        $student = $this->studentScenario($b['class'], $b['section']);

        app()->instance('permission', ['student_exam_schedule']);

        $this->actingAs($student['user'])
            ->get('/student-exam-schedule')
            ->assertOk();
    }

    public function test_parent_examination_page_visits_successfully(): void
    {
        $b = $this->baseData();
        $student = $this->studentScenario($b['class'], $b['section']);

        app()->instance('permission', ['parent_examination']);

        $this->actingAs($student['parentUser'])
            ->get('/parent-examination/'.$student['student']->id)
            ->assertOk();
    }

    public function test_parent_examination_schedule_page_visits_successfully(): void
    {
        $b = $this->baseData();
        $student = $this->studentScenario($b['class'], $b['section']);

        app()->instance('permission', ['parent_exam_schedule']);

        $this->actingAs($student['parentUser'])
            ->get('/parent-examination-schedule/'.$student['student']->id)
            ->assertOk();
    }

    public function test_student_and_parent_cannot_access_admin_exam_management(): void
    {
        $studentUser = $this->makeUser(2, 'flow-exam-student-denied@infixedu.com');
        $parentUser = $this->makeUser(3, 'flow-exam-parent-denied@infixedu.com');

        $this->actingAs($studentUser)->get('/exam')->assertRedirect();
        $this->actingAs($parentUser)->get('/exam')->assertRedirect();
    }

    public function test_teacher_cannot_access_exam_settings_without_permission(): void
    {
        $teacher = $this->makeUser(4, 'flow-exam-teacher-denied@infixedu.com');
        SmStaff::factory()->create([
            'user_id' => $teacher->id,
            'role_id' => 4,
            'school_id' => 1,
            'active_status' => 1,
        ]);

        $this->actingAs($teacher)->get('/exam-settings')->assertStatus(403);
    }

    public function test_teacher_can_access_exam_list_with_permission(): void
    {
        $teacher = $this->makeUser(4, 'flow-exam-teacher-allowed@infixedu.com');
        SmStaff::factory()->create([
            'user_id' => $teacher->id,
            'role_id' => 4,
            'school_id' => 1,
            'active_status' => 1,
        ]);

        app()->instance('permission', ['exam']);

        $this->actingAs($teacher)->get('/exam')->assertOk();
    }

    public function test_guest_cannot_access_exam_management(): void
    {
        $this->get('/exam')->assertRedirect('/login');
        $this->get('/exam-settings')->assertRedirect('/login');
    }

    // =====================================================================
    // API
    // =====================================================================

    public function test_api_exam_endpoints_require_valid_token(): void
    {
        $this->getJson('/api/v2/student-exam')->assertStatus(401);
        $this->getJson('/api/v2/student-exam-type')->assertStatus(401);
    }

    public function test_api_student_exam_endpoints_return_own_data(): void
    {
        $b = $this->baseData();
        $student = $this->studentScenario($b['class'], $b['section']);
        $token = $student['user']->createToken('ExamFlowTest')->accessToken;

        $examList = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v2/student-exam?record_id='.$student['record']->id);
        $examList->assertOk()->assertJson(['success' => true, 'message' => 'Exam list']);

        $examTypes = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v2/student-exam-type?record_id='.$student['record']->id);
        $examTypes->assertOk()->assertJson(['success' => true, 'message' => 'Exam type list']);

        $schedule = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v2/student-exam-schedule?record_id='.$student['record']->id.'&exam_type_id='.$b['examType']->id);
        $schedule->assertOk()->assertJson(['success' => true, 'message' => 'Exam routine list']);

        $result = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v2/exam-result?record_id='.$student['record']->id.'&exam_type_id='.$b['examType']->id);
        $result->assertOk()->assertJson(['success' => true, 'message' => 'Exam result']);
    }

    public function test_api_student_cannot_access_another_schools_record(): void
    {
        $student = $this->studentScenario();
        $token = $student['user']->createToken('ExamFlowIsolation')->accessToken;

        DB::table('sm_schools')->insert([
            'id' => 2,
            'school_name' => 'Flow Other School',
            'email' => 'flow-other-school@infixedu.com',
            'domain' => 'flowother',
            'active_status' => 1,
            'is_enabled' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $foreignRecord = StudentRecord::create([
            'student_id' => $student['student']->id,
            'class_id' => $student['class']->id,
            'section_id' => $student['section']->id,
            'school_id' => 2,
            'academic_id' => 1,
            'active_status' => 1,
            'is_promote' => 0,
        ]);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v2/student-exam?record_id='.$foreignRecord->id)
            ->assertStatus(404);
    }

    // =====================================================================
    // Helpers
    // =====================================================================

    private function makeAdmin(): User
    {
        return User::factory()->create([
            'full_name' => 'Exam Flow Admin',
            'email' => 'exam-flow-admin@infixedu.com',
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
            'full_name' => 'Exam Flow Role '.$roleId,
            'email' => $email,
            'role_id' => $roleId,
            'school_id' => 1,
            'is_administrator' => 'no',
            'active_status' => 1,
            'access_status' => 1,
        ]);
    }

    private function baseData(): array
    {
        $class = SmClass::factory()->create(['school_id' => 1, 'academic_id' => 1, 'active_status' => 1]);
        $section = SmSection::factory()->create(['school_id' => 1, 'academic_id' => 1, 'active_status' => 1]);
        $subject = SmSubject::factory()->create(['school_id' => 1, 'academic_id' => 1, 'active_status' => 1]);
        $examType = SmExamType::factory()->create([
            'school_id' => 1,
            'academic_id' => 1,
            'active_status' => 1,
            'title' => 'Flow Exam Type',
        ]);
        $teacher = SmStaff::factory()->create(['school_id' => 1, 'role_id' => 4, 'active_status' => 1]);
        $room = SmClassRoom::factory()->create(['school_id' => 1, 'active_status' => 1]);

        DB::table('sm_class_sections')->insert([
            'class_id' => $class->id,
            'section_id' => $section->id,
            'school_id' => 1,
            'academic_id' => 1,
            'active_status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('sm_assign_subjects')->insert([
            'class_id' => $class->id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'school_id' => 1,
            'academic_id' => 1,
            'active_status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $classTime = new SmClassTime();
        $classTime->school_id = 1;
        $classTime->academic_id = 1;
        $classTime->type = 'exam';
        $classTime->period = 'Flow Exam Period';
        $classTime->start_time = '09:00';
        $classTime->end_time = '11:00';
        $classTime->is_break = 0;
        $classTime->save();

        return compact('class', 'section', 'subject', 'examType', 'teacher', 'room', 'classTime');
    }

    private function studentScenario(?SmClass $class = null, ?SmSection $section = null): array
    {
        $class = $class ?: SmClass::factory()->create(['school_id' => 1, 'academic_id' => 1, 'active_status' => 1]);
        $section = $section ?: SmSection::factory()->create(['school_id' => 1, 'academic_id' => 1, 'active_status' => 1]);

        $parentRecord = SmParent::factory()->create(['school_id' => 1]);
        $user = User::factory()->create([
            'full_name' => 'Exam Flow Student',
            'email' => 'exam-flow-student@infixedu.com',
            'role_id' => 2,
            'school_id' => 1,
            'active_status' => 1,
            'access_status' => 1,
        ]);
        $student = SmStudent::factory()->create([
            'user_id' => $user->id,
            'class_id' => $class->id,
            'section_id' => $section->id,
            'school_id' => 1,
            'academic_id' => 1,
            'parent_id' => $parentRecord->id,
            'active_status' => 1,
        ]);
        $record = StudentRecord::create([
            'student_id' => $student->id,
            'class_id' => $class->id,
            'section_id' => $section->id,
            'school_id' => 1,
            'academic_id' => 1,
            'active_status' => 1,
            'is_promote' => 0,
        ]);
        $parentUser = User::factory()->create([
            'full_name' => 'Exam Flow Parent',
            'email' => 'exam-flow-parent@infixedu.com',
            'role_id' => 3,
            'school_id' => 1,
            'active_status' => 1,
            'access_status' => 1,
        ]);
        $parentRecord->user_id = $parentUser->id;
        $parentRecord->save();

        return compact('class', 'section', 'student', 'record', 'parentRecord', 'parentUser', 'user');
    }

    private function singleExamPayload(array $b): array
    {
        return [
            'exam_system' => 'single',
            'exams_type' => $b['examType']->id,
            'class_id' => $b['class']->id,
            'section_ids' => [$b['section']->id],
            'subject_id' => $b['subject']->id,
            'date' => '2026-04-01',
            'teacher_id' => $b['teacher']->id,
            'start_time' => '09:00',
            'end_time' => '11:00',
            'room' => $b['room']->id,
            'exam_title' => ['Written'],
            'exam_mark' => [100],
            'exam_marks' => 100,
            'pass_mark' => 33,
        ];
    }

    private function createExam(User $admin, array $b): void
    {
        $this->actingAs($admin)->post('/exam', $this->singleExamPayload($b));
    }
}

