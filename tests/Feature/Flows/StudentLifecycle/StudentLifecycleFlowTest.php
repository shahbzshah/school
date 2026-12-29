<?php

namespace Tests\Feature\Flows\StudentLifecycle;

use App\Models\SmAcademicYear;
use App\Models\SmBook;
use App\Models\SmBookIssue;
use App\Models\SmClass;
use App\Models\SmClassRoom;
use App\Models\SmClassSection;
use App\Models\SmExamType;
use App\Models\SmFeesGroup;
use App\Models\SmFeesMaster;
use App\Models\SmFeesType;
use App\Models\SmHomework;
use App\Models\SmLeaveDefine;
use App\Models\SmLeaveType;
use App\Models\SmLibraryMember;
use App\Models\SmMarksGrade;
use App\Models\SmParent;
use App\Models\SmSection;
use App\Models\SmStaff;
use App\Models\SmStudent;
use App\Models\SmSubject;
use App\Models\StudentRecord;
use App\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Modules\BehaviourRecords\Entities\Incident;
use Modules\Fees\Entities\FmFeesInvoice;
use Modules\Fees\Entities\FmFeesInvoiceSettings;
use Tests\TestCase;

/**
 * Complete lifecycle of one student: admission -> attendance -> exam -> fees
 * -> behaviour -> homework -> library -> transport/dorm -> leave -> promotion.
 */
class StudentLifecycleFlowTest extends TestCase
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

    // =====================================================================
    // Admission / profile
    // =====================================================================

    public function test_student_admission_page_visits_successfully(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->academicBase();

        $this->actingAs($admin)->get('/student-admission')->assertOk();
        $this->actingAs($admin)->get('/student-list')->assertOk();
    }

    public function test_guest_cannot_visit_student_admission(): void
    {
        $this->get('/student-admission')->assertRedirect('/login');
    }

    public function test_admin_can_admit_student(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->academicBase();

        $response = $this->actingAs($admin)->post('/student-store', $this->admissionPayload($b));

        $response->assertRedirect();
        $this->assertDatabaseHas('users', [
            'email' => 'lifecycle-student@infixedu.com',
            'role_id' => 2,
            'school_id' => 1,
        ]);

        $student = SmStudent::where('admission_no', 1001)->first();
        $this->assertNotNull($student);
        $this->assertDatabaseHas('student_records', [
            'student_id' => $student->id,
            'class_id' => $b['class']->id,
            'section_id' => $b['section']->id,
            'school_id' => 1,
        ]);
    }

    public function test_duplicate_student_email_is_rejected_on_admission(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->academicBase();

        $this->actingAs($admin)->post('/student-store', $this->admissionPayload($b));

        $payload = $this->admissionPayload($b);
        $payload['admission_number'] = 1002;
        $payload['guardians_email'] = 'lifecycle-guardian-2@infixedu.com';

        $this->actingAs($admin)->post('/student-store', $payload)->assertSessionHasErrors('email_address');
    }

    public function test_student_list_and_view_pages_show_admitted_student(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->academicBase();
        $s = $this->admitStudent($b);

        $this->actingAs($admin)->get('/student-list')->assertOk();
        $this->actingAs($admin)->get('/student-view/'.$s['student']->id)->assertOk();
    }

    public function test_student_can_login_and_view_own_profile(): void
    {
        $b = $this->academicBase();
        $s = $this->directStudent($b);
        app()->instance('permission', ['student-profile']);

        $this->actingAs($s['user'])->get('/student-profile')->assertOk();
    }

    // =====================================================================
    // Attendance
    // =====================================================================

    public function test_admin_can_store_student_attendance(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->academicBase();
        $s = $this->directStudent($b);

        $response = $this->actingAs($admin)->post('/student-attendance-store', [
            'date' => '2026-06-01',
            'attendance' => [
                $s['record']->id => [
                    'student' => $s['student']->id,
                    'class' => $b['class']->id,
                    'section' => $b['section']->id,
                    'attendance_type' => 'P',
                ],
            ],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_student_attendances', [
            'student_id' => $s['student']->id,
            'student_record_id' => $s['record']->id,
            'attendance_date' => '2026-06-01',
            'school_id' => 1,
        ]);
    }

    public function test_student_attendance_search_requires_criteria(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post('/student-search', [])
            ->assertSessionHasErrors(['class_id', 'section_id', 'attendance_date']);
    }

    public function test_student_attendance_page_visits_successfully(): void
    {
        $b = $this->academicBase();
        $s = $this->directStudent($b);
        app()->instance('permission', ['student_my_attendance']);

        $this->actingAs($s['user'])->get('/student-my-attendance')->assertOk();
    }

    public function test_parent_attendance_page_visits_successfully(): void
    {
        $b = $this->academicBase();
        $s = $this->directStudent($b);
        app()->instance('permission', ['parent_attendance']);

        $this->actingAs($s['parentUser'])->get('/parent-attendance/'.$s['student']->id)->assertOk();
    }

    // =====================================================================
    // Exam
    // =====================================================================

    public function test_marks_can_be_stored_for_admitted_student(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->academicBase();
        $s = $this->directStudent($b);

        SmMarksGrade::factory()->create([
            'grade_name' => 'Lifecycle Grade',
            'gpa' => 5,
            'percent_from' => 0,
            'percent_upto' => 100,
            'school_id' => 1,
            'academic_id' => $b['year']->id,
            'active_status' => 1,
        ]);

        $this->actingAs($admin)->post('/exam', [
            'exam_system' => 'single',
            'exams_type' => $b['examType']->id,
            'class_id' => $b['class']->id,
            'section_ids' => [$b['section']->id],
            'subject_id' => $b['subject']->id,
            'date' => '2026-06-10',
            'teacher_id' => $b['teacher']->id,
            'start_time' => '09:00',
            'end_time' => '11:00',
            'room' => $b['room']->id,
            'exam_title' => ['Written'],
            'exam_mark' => [100],
            'exam_marks' => 100,
            'pass_mark' => 33,
        ]);

        $setup = DB::table('sm_exam_setups')->where('exam_term_id', $b['examType']->id)->first();

        $this->actingAs($admin)->post('/marks_register_store', [
            'exam_id' => $b['examType']->id,
            'class_id' => $b['class']->id,
            'section_id' => $b['section']->id,
            'subject_id' => $b['subject']->id,
            'markStore' => [
                $s['record']->id => [
                    'student' => $s['student']->id,
                    'marks' => [80],
                    'exam_Sids' => [$setup->id],
                    'admission_no' => $s['student']->admission_no,
                    'roll_no' => $s['record']->roll_no,
                    'teacher_remarks' => '',
                ],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('sm_mark_stores', [
            'student_id' => $s['student']->id,
            'exam_term_id' => $b['examType']->id,
            'total_marks' => 80,
        ]);
    }

    public function test_student_can_view_own_result_and_schedule(): void
    {
        $b = $this->academicBase();
        $s = $this->directStudent($b);
        app()->instance('permission', ['student_result', 'student_exam_schedule']);

        $this->actingAs($s['user'])->get('/student-result')->assertOk();
        $this->actingAs($s['user'])->get('/student-exam-schedule')->assertOk();
    }

    // =====================================================================
    // Fees
    // =====================================================================

    public function test_fees_invoice_can_be_created_for_admitted_student(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->academicBase();
        $s = $this->directStudent($b);
        $this->seedModuleInvoiceSettings();

        $this->actingAs($admin)->post('/fees/fees-invoice-store', [
            'class' => $b['class']->id,
            'student' => $s['record']->id,
            'create_date' => now()->format('Y-m-d'),
            'due_date' => now()->addDays(5)->format('Y-m-d'),
            'payment_status' => 'full',
            'payment_method' => 'Cash',
            'fees_type' => [$b['moduleType']->id],
            'groups' => [[
                'feesType' => $b['moduleType']->id,
                'amount' => 100,
                'weaver' => 0,
                'sub_total' => 100,
                'note' => 'Lifecycle invoice',
                'paid_amount' => 100,
            ]],
        ])->assertRedirect();

        $this->assertDatabaseHas('fm_fees_invoices', [
            'student_id' => $s['student']->id,
            'record_id' => $s['record']->id,
            'school_id' => 1,
        ]);
    }

    public function test_student_and_parent_can_view_fees_pages(): void
    {
        $b = $this->academicBase();
        $s = $this->directStudent($b);
        app()->instance('permission', ['student_fees', 'parent_fees']);

        $this->actingAs($s['user'])->get('/student-fees')->assertOk();
        $this->actingAs($s['parentUser'])->get('/parent-fees/'.$s['student']->id)->assertOk();
    }

    // =====================================================================
    // Behaviour
    // =====================================================================

    public function test_behaviour_incident_can_be_assigned_to_student(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->academicBase();
        $s = $this->directStudent($b);

        $this->actingAs($admin)->post('/behaviour_records/incident_create', [
            'title' => 'Lifecycle Incident',
            'point' => 5,
            'negativePoint' => 0,
            'description' => 'Lifecycle behaviour incident',
        ])->assertRedirect();

        $incident = Incident::where('title', 'Lifecycle Incident')->first();
        $this->assertNotNull($incident);

        $this->actingAs($admin)->postJson('/behaviour_records/assign_incident_save', [
            'incident_ids' => [$incident->id],
            'student_id' => $s['student']->id,
            'record_id' => $s['record']->id,
        ])->assertOk();

        $this->assertDatabaseHas('assign_incidents', [
            'incident_id' => $incident->id,
            'student_id' => $s['student']->id,
            'record_id' => $s['record']->id,
        ]);
    }

    public function test_behaviour_pages_visit_successfully(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->get('/behaviour_records/incident')->assertOk();
        $this->actingAs($admin)->get('/behaviour_records/assign_incident')->assertOk();
        $this->actingAs($admin)->get('/behaviour_records/student_incident_report')->assertOk();
    }

    // =====================================================================
    // Homework / study materials
    // =====================================================================

    public function test_homework_can_be_created_for_student_class(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->academicBase();

        $this->actingAs($admin)->post('/save-homework-data', [
            'class_id' => $b['class']->id,
            'section_id' => [$b['section']->id],
            'subject_id' => $b['subject']->id,
            'marks' => 10,
            'description' => 'Lifecycle homework',
            'homework_date' => '2026-06-01',
            'submission_date' => '2026-06-05',
        ])->assertRedirect();

        $this->assertDatabaseHas('sm_homeworks', [
            'class_id' => $b['class']->id,
            'section_id' => $b['section']->id,
            'subject_id' => $b['subject']->id,
            'school_id' => 1,
        ]);
    }

    public function test_student_and_parent_can_view_homework_and_download_pages(): void
    {
        $b = $this->academicBase();
        $s = $this->directStudent($b);
        app()->instance('permission', [
            'student_homework', 'parent_homework', 'student_assignment',
            'student_study_material', 'student_syllabus', 'student_others_download',
        ]);

        $this->actingAs($s['user'])->get('/student-homework')->assertOk();
        $this->actingAs($s['user'])->get('/student-assignment')->assertOk();
        $this->actingAs($s['user'])->get('/student-study-material')->assertOk();
        $this->actingAs($s['parentUser'])->get('/parent-homework/'.$s['student']->id)->assertOk();
    }

    // =====================================================================
    // Library / transport / dormitory
    // =====================================================================

    public function test_book_can_be_issued_to_student(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->academicBase();
        $s = $this->directStudent($b);

        $member = new SmLibraryMember();
        $member->student_staff_id = $s['user']->id;
        $member->member_type = 2;
        $member->school_id = 1;
        $member->academic_id = $b['year']->id;
        $member->active_status = 1;
        $member->save();

        $book = new SmBook();
        $book->book_title = 'Lifecycle Book';
        $book->book_number = 'LIFE-BOOK-1';
        $book->quantity = 5;
        $book->school_id = 1;
        $book->academic_id = $b['year']->id;
        $book->active_status = 1;
        $book->save();

        $this->actingAs($admin)->post('/save-issue-book-data', [
            'book_id' => $book->id,
            'member_id' => $s['user']->id,
            'due_date' => now()->addDays(10)->format('Y-m-d'),
        ])->assertRedirect();

        $this->assertDatabaseHas('sm_book_issues', [
            'book_id' => $book->id,
            'member_id' => $s['user']->id,
            'issue_status' => 'I',
            'school_id' => 1,
        ]);
    }

    public function test_student_and_parent_can_view_library_transport_and_dormitory(): void
    {
        $b = $this->academicBase();
        $s = $this->directStudent($b);
        $s['student']->route_list_id = $b['route'];
        $s['student']->vechile_id = $b['vehicle'];
        $s['student']->dormitory_id = $b['dormitory'];
        $s['student']->room_id = $b['roomList'];
        $s['student']->save();

        app()->instance('permission', [
            'student_library', 'student_book_issue', 'student_transport', 'student_dormitory',
            'parent_library', 'parent_book_issue', 'parent_transport', 'parent_dormitory_list',
        ]);

        $this->actingAs($s['user'])->get('/student-library')->assertOk();
        $this->actingAs($s['user'])->get('/student-transport')->assertOk();
        $this->actingAs($s['user'])->get('/student-dormitory')->assertOk();
        $this->actingAs($s['parentUser'])->get('/parent-library')->assertOk();
        $this->actingAs($s['parentUser'])->get('/parent-transport/'.$s['student']->id)->assertOk();
        $this->actingAs($s['parentUser'])->get('/parent-dormitory/'.$s['student']->id)->assertOk();
    }

    // =====================================================================
    // Leave / notice / timeline
    // =====================================================================

    public function test_student_can_apply_for_leave(): void
    {
        $b = $this->academicBase();
        $s = $this->directStudent($b);

        $leaveType = new SmLeaveType();
        $leaveType->type = 'Lifecycle Leave';
        $leaveType->school_id = 1;
        $leaveType->save();

        $leaveDefine = new SmLeaveDefine();
        $leaveDefine->type_id = $leaveType->id;
        $leaveDefine->role_id = 2;
        $leaveDefine->school_id = 1;
        $leaveDefine->active_status = 1;
        $leaveDefine->save();

        app()->instance('permission', ['student-leave-store']);

        $this->actingAs($s['user'])->post('/student-leave-store', [
            'apply_date' => now()->format('Y-m-d'),
            'leave_type' => $leaveDefine->id,
            'leave_from' => now()->addDay()->format('Y-m-d'),
            'leave_to' => now()->addDays(2)->format('Y-m-d'),
            'reason' => 'Lifecycle leave reason',
            'attach_file' => UploadedFile::fake()->create('leave.pdf', 10, 'application/pdf'),
        ])->assertRedirect();

        $this->assertDatabaseHas('sm_leave_requests', [
            'role_id' => 2,
            'reason' => 'Lifecycle leave reason',
            'school_id' => 1,
        ]);
    }

    public function test_student_and_parent_notice_pages_visit_successfully(): void
    {
        $b = $this->academicBase();
        $s = $this->directStudent($b);
        app()->instance('permission', ['student_noticeboard', 'parent_noticeboard']);

        $this->actingAs($s['user'])->get('/student-noticeboard')->assertOk();
        $this->actingAs($s['parentUser'])->get('/parent-noticeboard')->assertOk();
    }

    // =====================================================================
    // Promotion
    // =====================================================================

    public function test_student_is_found_in_promotion_search(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->academicBase();
        $s = $this->directStudent($b);

        $response = $this->actingAs($admin)->post('/student-current-search', [
            'current_session' => $b['year']->id,
            'promote_session' => $b['nextYear']->id,
            'current_class' => $b['class']->id,
            'current_section' => $b['section']->id,
        ]);

        $response->assertOk();
        $response->assertViewHas('students');
    }

    public function test_student_can_be_promoted_to_next_academic_year(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->academicBase();
        $s = $this->directStudent($b);

        $response = $this->actingAs($admin)->post('/student-promote-store', [
            'promote_session' => $b['nextYear']->id,
            'pre_class' => $b['class']->id,
            'pre_section' => $b['section']->id,
            'pre_shift' => null,
            'current_session' => $b['year']->id,
            'promote' => [
                $s['student']->id => [
                    'student' => $s['student']->id,
                    'class' => $b['nextClass']->id,
                    'section' => $b['nextSection']->id,
                    'roll_number' => 1,
                    'shift' => null,
                    'result' => 'P',
                ],
            ],
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('student_records', [
            'student_id' => $s['student']->id,
            'class_id' => $b['nextClass']->id,
            'section_id' => $b['nextSection']->id,
            'academic_id' => $b['nextYear']->id,
            'school_id' => 1,
        ]);
        $this->assertDatabaseHas('student_records', [
            'id' => $s['record']->id,
            'is_promote' => 1,
        ]);
    }

    public function test_promotion_requires_promote_session(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post('/student-promote-store', [])
            ->assertSessionHasErrors('promote_session');
    }

    public function test_student_and_parent_cannot_access_admin_student_management(): void
    {
        $student = $this->makeUser(2, 'lifecycle-student-denied@infixedu.com');
        $parent = $this->makeUser(3, 'lifecycle-parent-denied@infixedu.com');

        $studentResponse = $this->actingAs($student)->get('/student-admission');
        $parentResponse = $this->actingAs($parent)->get('/student-admission');

        $this->assertNotSame(200, $studentResponse->getStatusCode());
        $this->assertNotSame(200, $parentResponse->getStatusCode());
    }

    public function test_api_student_lifecycle_endpoints_require_valid_token(): void
    {
        $this->getJson('/api/v2/student-fees-installment')->assertStatus(401);
    }

    // =====================================================================
    // Helpers
    // =====================================================================

    private function makeAdmin(): User
    {
        return User::factory()->create([
            'full_name' => 'Lifecycle Admin',
            'email' => 'lifecycle-admin@infixedu.com',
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
            'full_name' => 'Lifecycle Role '.$roleId,
            'email' => $email,
            'role_id' => $roleId,
            'school_id' => 1,
            'is_administrator' => 'no',
            'active_status' => 1,
            'access_status' => 1,
        ]);
    }

    private function academicBase(): array
    {
        $year = SmAcademicYear::where('school_id', 1)->first();
        if (! $year) {
            $year = SmAcademicYear::factory()->create([
                'year' => 2026,
                'title' => 'Lifecycle 2026',
                'starting_date' => '2026-01-01',
                'ending_date' => '2026-12-31',
                'school_id' => 1,
                'active_status' => 1,
            ]);
        }
        $nextYear = SmAcademicYear::factory()->create([
            'year' => 2027,
            'title' => 'Lifecycle 2027',
            'starting_date' => '2027-01-01',
            'ending_date' => '2027-12-31',
            'school_id' => 1,
            'active_status' => 1,
        ]);
        $class = SmClass::factory()->create([
            'class_name' => 'Lifecycle Class',
            'school_id' => 1,
            'academic_id' => $year->id,
            'active_status' => 1,
        ]);
        $section = SmSection::factory()->create([
            'section_name' => 'Lifecycle Section',
            'school_id' => 1,
            'academic_id' => $year->id,
            'active_status' => 1,
        ]);
        $nextClass = SmClass::factory()->create([
            'class_name' => 'Lifecycle Next Class',
            'school_id' => 1,
            'academic_id' => $nextYear->id,
            'active_status' => 1,
        ]);
        $nextSection = SmSection::factory()->create([
            'section_name' => 'Lifecycle Next Section',
            'school_id' => 1,
            'academic_id' => $nextYear->id,
            'active_status' => 1,
        ]);
        foreach ([[$class, $section, $year], [$nextClass, $nextSection, $nextYear]] as [$c, $sec, $y]) {
            DB::table('sm_class_sections')->insert([
                'class_id' => $c->id,
                'section_id' => $sec->id,
                'school_id' => 1,
                'academic_id' => $y->id,
                'active_status' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $subject = SmSubject::factory()->create([
            'subject_name' => 'Lifecycle Subject',
            'subject_code' => 'LIFE-SUB-1',
            'school_id' => 1,
            'academic_id' => $year->id,
            'active_status' => 1,
        ]);
        $teacher = SmStaff::factory()->create([
            'full_name' => 'Lifecycle Teacher',
            'role_id' => 4,
            'school_id' => 1,
            'active_status' => 1,
        ]);
        $room = SmClassRoom::factory()->create([
            'room_no' => 'LIFE-ROOM-1',
            'school_id' => 1,
            'academic_id' => $year->id,
            'active_status' => 1,
        ]);
        $examType = SmExamType::factory()->create([
            'title' => 'Lifecycle Exam Type',
            'school_id' => 1,
            'academic_id' => $year->id,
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

        $moduleGroup = SmFeesGroup::factory()->create(['name' => 'Lifecycle Fees Group', 'school_id' => 1, 'academic_id' => $year->id]);
        $moduleType = SmFeesType::factory()->create(['name' => 'Lifecycle Fees Type', 'fees_group_id' => $moduleGroup->id, 'school_id' => 1, 'academic_id' => $year->id]);

        $route = DB::table('sm_routes')->insertGetId([
            'title' => 'Lifecycle Route',
            'far' => 10,
            'school_id' => 1,
            'academic_id' => $year->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $vehicle = DB::table('sm_vehicles')->insertGetId([
            'vehicle_no' => 'LIFE-VEH-1',
            'vehicle_model' => 'Lifecycle Model',
            'made_year' => '2020',
            'school_id' => 1,
            'academic_id' => $year->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $dormitory = DB::table('sm_dormitory_lists')->insertGetId([
            'dormitory_name' => 'Lifecycle Dormitory',
            'type' => 'Boys',
            'address' => 'Lifecycle Address',
            'school_id' => 1,
            'academic_id' => $year->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $roomType = DB::table('sm_room_types')->insertGetId([
            'type' => 'Lifecycle Room Type',
            'description' => 'Lifecycle room type',
            'school_id' => 1,
            'academic_id' => $year->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $roomList = DB::table('sm_room_lists')->insertGetId([
            'name' => 'Lifecycle Dorm Room',
            'number_of_bed' => 2,
            'cost_per_bed' => 100,
            'dormitory_id' => $dormitory,
            'room_type_id' => $roomType,
            'school_id' => 1,
            'academic_id' => $year->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return compact(
            'year', 'nextYear', 'class', 'section', 'nextClass', 'nextSection',
            'subject', 'teacher', 'room', 'examType', 'moduleGroup', 'moduleType',
            'route', 'vehicle', 'dormitory', 'roomList'
        );
    }

    private function admissionPayload(array $b): array
    {
        return [
            'admission_number' => 1001,
            'first_name' => 'Lifecycle',
            'last_name' => 'Student',
            'date_of_birth' => '2012-01-01',
            'admission_date' => '2026-01-02',
            'caste' => 'General',
            'height' => '150',
            'weight' => '45',
            'fathers_name' => 'Lifecycle Father',
            'fathers_occupation' => 'Engineer',
            'fathers_phone' => '1234567890',
            'mothers_name' => 'Lifecycle Mother',
            'mothers_occupation' => 'Teacher',
            'mothers_phone' => '0987654321',
            'guardians_name' => 'Lifecycle Guardian',
            'relation' => 'Uncle',
            'guardians_occupation' => 'Business',
            'guardians_address' => 'Lifecycle Address',
            'current_address' => 'Lifecycle Current Address',
            'permanent_address' => 'Lifecycle Permanent Address',
            'roll_number' => 1,
            'class' => $b['class']->id,
            'section' => $b['section']->id,
            'session' => $b['year']->id,
            'guardians_email' => 'lifecycle-guardian@infixedu.com',
            'guardians_phone' => '1122334455',
            'phone_number' => '9000000000',
            'email_address' => 'lifecycle-student@infixedu.com',
        ];
    }

    private function admitStudent(array $b): array
    {
        $admin = $this->makeAdmin();
        $this->actingAs($admin)->post('/student-store', $this->admissionPayload($b));

        $user = User::where('email', 'lifecycle-student@infixedu.com')->first();
        $student = SmStudent::where('user_id', $user->id)->first();
        $record = StudentRecord::where('student_id', $student->id)->first();
        $parent = SmParent::find($student->parent_id);

        return compact('admin', 'user', 'student', 'record', 'parent');
    }

    private function directStudent(array $b): array
    {
        $parent = SmParent::factory()->create(['school_id' => 1]);
        $parentUser = $this->makeUser(3, 'lifecycle-parent@infixedu.com');
        $parent->user_id = $parentUser->id;
        $parent->save();

        $user = $this->makeUser(2, 'lifecycle-direct-student@infixedu.com');
        $student = SmStudent::factory()->create([
            'user_id' => $user->id,
            'class_id' => $b['class']->id,
            'section_id' => $b['section']->id,
            'school_id' => 1,
            'academic_id' => $b['year']->id,
            'parent_id' => $parent->id,
            'admission_no' => 'LIFE-DIRECT-1',
            'active_status' => 1,
        ]);
        $record = StudentRecord::create([
            'student_id' => $student->id,
            'class_id' => $b['class']->id,
            'section_id' => $b['section']->id,
            'school_id' => 1,
            'academic_id' => $b['year']->id,
            'active_status' => 1,
            'is_promote' => 0,
            'roll_no' => 1,
        ]);

        return compact('parent', 'parentUser', 'user', 'student', 'record');
    }

    private function seedModuleInvoiceSettings(): void
    {
        DB::table('sm_payment_methhods')->insert([
            ['method' => 'Cash', 'school_id' => 1],
            ['method' => 'Bank', 'school_id' => 1],
        ]);

        $settings = new FmFeesInvoiceSettings();
        $settings->school_id = 1;
        $settings->invoice_positions = '[{"id":"prefix"}]';
        $settings->prefix = 'LIFE';
        $settings->uniq_id_start = 1;
        $settings->class_limit = 2;
        $settings->section_limit = 1;
        $settings->admission_limit = 4;
        $settings->weaver = 1;
        $settings->save();
    }
}
