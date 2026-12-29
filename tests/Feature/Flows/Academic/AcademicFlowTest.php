<?php

namespace Tests\Feature\Flows\Academic;

use App\Models\SmClass;
use App\Models\SmClassRoom;
use App\Models\SmParent;
use App\Models\SmSection;
use App\Models\SmStaff;
use App\Models\SmStudent;
use App\Models\SmSubject;
use App\Models\StudentRecord;
use App\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Complete Academic flow (setup, assignments, routines, panels and API).
 *
 * This file is self-contained and does not modify any existing test file or
 * application code.
 */
class AcademicFlowTest extends TestCase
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
    // Page visits and authorization
    // =====================================================================

    public function test_academic_pages_visit_successfully(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();

        $paths = [
            '/class',
            '/section',
            '/subject',
            '/class-room',
            '/assign-subject',
            '/assign-subject-create',
            '/assign-class-teacher',
            '/optional-subject',
            '/optional-subject-setup',
            '/class-routine',
            '/class-routine-report',
            '/teacher-class-routine-report',
            '/class-report',
            '/academic-year',
            '/shifts',
            '/shift-setting',
        ];

        foreach ($paths as $path) {
            $this->actingAs($admin)->get($path)->assertOk();
        }
    }

    public function test_guest_cannot_visit_academic_management(): void
    {
        $this->get('/class')->assertRedirect('/login');
        $this->get('/section')->assertRedirect('/login');
    }

    public function test_non_admin_without_permission_cannot_visit_academic_management(): void
    {
        $staff = $this->makeUser(5, 'academic-no-permission@infixedu.com');

        $this->actingAs($staff)->get('/class')->assertStatus(403);
    }

    public function test_teacher_with_permission_can_access_class_page(): void
    {
        $teacher = $this->makeUser(4, 'academic-teacher-allowed@infixedu.com');
        app()->instance('permission', ['class']);

        $this->actingAs($teacher)->get('/class')->assertOk();
    }

    // =====================================================================
    // Academic year / class / section / subject / room
    // =====================================================================

    public function test_academic_year_can_be_created(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->post('/academic-year', [
            'year' => '2027',
            'title' => 'Academic 2027',
            'starting_date' => '2027-01-01',
            'ending_date' => '2027-12-31',
        ])->assertRedirect();

        $this->assertDatabaseHas('sm_academic_years', [
            'year' => '2027',
            'title' => 'Academic 2027',
            'school_id' => 1,
        ]);
    }

    public function test_class_can_be_created_with_sections(): void
    {
        $admin = $this->makeAdmin();
        $section = SmSection::factory()->create(['section_name' => 'Flow Class Section', 'school_id' => 1, 'academic_id' => 1]);

        $this->actingAs($admin)->post('/class-store', [
            'name' => 'Flow Created Class',
            'pass_mark' => 40,
            'section' => [$section->id],
        ])->assertRedirect();

        $class = SmClass::where('class_name', 'Flow Created Class')->first();

        $this->assertNotNull($class);
        $this->assertDatabaseHas('sm_classes', [
            'id' => $class->id,
            'school_id' => 1,
            'academic_id' => 1,
        ]);
        $this->assertDatabaseHas('sm_class_sections', [
            'class_id' => $class->id,
            'section_id' => $section->id,
            'school_id' => 1,
        ]);
    }

    public function test_class_requires_name_and_section(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post('/class-store', ['pass_mark' => 40])
            ->assertSessionHasErrors(['name', 'section']);
    }

    public function test_duplicate_class_name_is_rejected(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();

        $this->actingAs($admin)->post('/class-store', [
            'name' => $b['class']->class_name,
            'pass_mark' => 40,
            'section' => [$b['section']->id],
        ])->assertSessionHasErrors('name');
    }

    public function test_class_can_be_updated_and_sections_remapped(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();
        $newSection = SmSection::factory()->create(['section_name' => 'Flow New Section', 'school_id' => 1, 'academic_id' => 1]);

        $this->actingAs($admin)->post('/class-update', [
            'id' => $b['class']->id,
            'name' => 'Flow Updated Class',
            'pass_mark' => 45,
            'section' => [$newSection->id],
        ])->assertRedirect();

        $this->assertDatabaseHas('sm_classes', [
            'id' => $b['class']->id,
            'class_name' => 'Flow Updated Class',
            'pass_mark' => 45,
        ]);
        $this->assertDatabaseHas('sm_class_sections', [
            'class_id' => $b['class']->id,
            'section_id' => $newSection->id,
        ]);
    }

    public function test_unused_class_can_be_deleted(): void
    {
        $admin = $this->makeAdmin();
        $class = SmClass::factory()->create([
            'class_name' => 'Flow Deletable Class',
            'school_id' => 1,
            'academic_id' => 1,
            'active_status' => 1,
        ]);

        $this->actingAs($admin)->get('/class-delete/'.$class->id)->assertRedirect('class');

        $this->assertDatabaseMissing('sm_classes', ['id' => $class->id]);
    }

    public function test_section_can_be_created_updated_and_deleted(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->post('/section-store', ['name' => 'Flow Section'])->assertRedirect();
        $section = SmSection::where('section_name', 'Flow Section')->first();
        $this->assertNotNull($section);

        $this->actingAs($admin)->post('/section-update', [
            'id' => $section->id,
            'name' => 'Flow Section Updated',
        ])->assertRedirect();

        $this->assertDatabaseHas('sm_sections', [
            'id' => $section->id,
            'section_name' => 'Flow Section Updated',
        ]);

        $this->actingAs($admin)->get('/section-delete/'.$section->id)->assertRedirect('section');

        $this->assertDatabaseMissing('sm_sections', ['id' => $section->id]);
    }

    public function test_section_requires_a_name(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post('/section-store', [])
            ->assertSessionHasErrors('name');
    }

    public function test_subject_can_be_created_updated_and_deleted(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->post('/subject-store', [
            'subject_name' => 'Flow Subject',
            'subject_type' => 'Theory',
            'subject_code' => 'FLW-SUB-1',
            'pass_mark' => 30,
        ])->assertRedirect();

        $subject = SmSubject::where('subject_name', 'Flow Subject')->first();
        $this->assertNotNull($subject);

        $this->actingAs($admin)->post('/subject-update', [
            'id' => $subject->id,
            'subject_name' => 'Flow Subject Updated',
            'subject_type' => 'Theory',
            'subject_code' => 'FLW-SUB-1',
            'pass_mark' => 35,
        ])->assertRedirect(route('subject'));

        $this->assertDatabaseHas('sm_subjects', [
            'id' => $subject->id,
            'subject_name' => 'Flow Subject Updated',
            'pass_mark' => 35,
        ]);

        $this->actingAs($admin)->get('/subject-delete/'.$subject->id)->assertRedirect('subject');

        $this->assertDatabaseMissing('sm_subjects', ['id' => $subject->id]);
    }

    public function test_subject_requires_required_fields(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post('/subject-store', [])
            ->assertSessionHasErrors(['subject_name', 'subject_type', 'pass_mark']);
    }

    public function test_class_room_can_be_created_updated_and_deleted(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->post('/class-room', [
            'room_no' => 'FLOW-ROOM-1',
            'capacity' => 50,
        ])->assertRedirect();

        $room = SmClassRoom::where('room_no', 'FLOW-ROOM-1')->first();
        $this->assertNotNull($room);

        $this->actingAs($admin)->put('/class-room/'.$room->id, [
            'room_no' => 'FLOW-ROOM-1',
            'capacity' => 60,
        ])->assertRedirect();

        $this->assertDatabaseHas('sm_class_rooms', [
            'id' => $room->id,
            'capacity' => 60,
        ]);

        $this->actingAs($admin)->delete('/class-room/'.$room->id)->assertRedirect();

        $this->assertDatabaseMissing('sm_class_rooms', ['id' => $room->id]);
    }

    public function test_class_room_requires_required_fields(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post('/class-room', [])
            ->assertSessionHasErrors(['room_no', 'capacity']);
    }

    // =====================================================================
    // Assign subject / class teacher / optional subject
    // =====================================================================

    public function test_assign_subject_search_returns_expected_view(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();

        $response = $this->actingAs($admin)->post('/assign-subject-search', [
            'class' => $b['class']->id,
            'section' => $b['section']->id,
        ]);

        $response->assertOk();
        $response->assertViewIs('backEnd.academics.assign_subject_create');
        $response->assertViewHas(['classes', 'sections', 'assign_subjects', 'teachers', 'subjects']);
    }

    public function test_assign_subject_can_be_stored(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();
        $newSubject = SmSubject::factory()->create(['subject_name' => 'Flow Assigned Subject', 'subject_code' => 'FLW-AS-1', 'school_id' => 1, 'academic_id' => 1]);

        $this->actingAs($admin)->post('/assign-subject-store', [
            'class' => $b['class']->id,
            'section' => $b['section']->id,
            'update' => 0,
            'subjects' => [$newSubject->id],
            'teachers' => [$b['teacher']->id],
        ])->assertRedirect();

        $this->assertDatabaseHas('sm_assign_subjects', [
            'class_id' => $b['class']->id,
            'section_id' => $b['section']->id,
            'subject_id' => $newSubject->id,
            'teacher_id' => $b['teacher']->id,
            'school_id' => 1,
        ]);
    }

    public function test_assign_subject_search_requires_class_and_section(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post('/assign-subject-search', [])
            ->assertSessionHasErrors(['class', 'section']);
    }

    public function test_assign_class_teacher_can_be_stored(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();

        $this->actingAs($admin)->post('/assign-class-teacher', [
            'class' => $b['class']->id,
            'section' => $b['section']->id,
            'teacher' => $b['teacher']->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('sm_assign_class_teachers', [
            'class_id' => $b['class']->id,
            'section_id' => $b['section']->id,
            'school_id' => 1,
        ]);
        $this->assertDatabaseHas('sm_class_teachers', [
            'teacher_id' => $b['teacher']->id,
            'school_id' => 1,
        ]);
    }

    public function test_assign_class_teacher_requires_required_fields(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post('/assign-class-teacher', [])
            ->assertSessionHasErrors(['class', 'section', 'teacher']);
    }

    public function test_optional_subject_setup_can_be_stored(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();

        $this->actingAs($admin)->post('/optional-subject-setup', [
            'class' => [$b['class']->id],
            'gpa_above' => 3,
        ])->assertRedirect('optional-subject-setup');

        $this->assertDatabaseHas('sm_class_optional_subject', [
            'class_id' => $b['class']->id,
            'gpa_above' => 3,
            'school_id' => 1,
        ]);
    }

    // =====================================================================
    // Class routine and reports
    // =====================================================================

    public function test_class_routine_can_be_stored(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();

        $this->actingAs($admin)->post('/add-new-class-routine-store', [
            'class_id' => $b['class']->id,
            'section_id' => $b['section']->id,
            'day' => 'Monday',
            'routine' => [[
                'subject' => $b['subject']->id,
                'teacher_id' => $b['teacher']->id,
                'room' => $b['room']->id,
                'start_time' => '09:00',
                'end_time' => '10:00',
                'is_break' => 0,
            ]],
        ])->assertRedirect();

        $this->assertDatabaseHas('sm_class_routine_updates', [
            'class_id' => $b['class']->id,
            'section_id' => $b['section']->id,
            'subject_id' => $b['subject']->id,
            'teacher_id' => $b['teacher']->id,
            'room_id' => $b['room']->id,
            'day' => 'Monday',
            'school_id' => 1,
        ]);
    }

    public function test_class_routine_report_search_returns_view(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();

        $response = $this->actingAs($admin)->post('/class-routine-report', [
            'class' => $b['class']->id,
            'section' => $b['section']->id,
        ]);

        $response->assertOk();
        $response->assertViewIs('backEnd.reports.class_routine_report');
    }

    public function test_teacher_class_routine_report_search_returns_view(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();

        $response = $this->actingAs($admin)->post('/teacher-class-routine-report', [
            'teacher' => $b['teacher']->id,
        ]);

        $response->assertOk();
        $response->assertViewIs('backEnd.reports.teacher_class_routine_report');
    }

    public function test_class_report_search_returns_view(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();

        $response = $this->actingAs($admin)->post('/class-report', [
            'class' => $b['class']->id,
            'section' => $b['section']->id,
        ]);

        $response->assertOk();
        $response->assertViewIs('backEnd.reports.class_report');
    }

    // =====================================================================
    // Student / Parent / Teacher panels
    // =====================================================================

    public function test_student_academic_pages_visit_successfully(): void
    {
        $b = $this->baseData();
        $panel = $this->panelData($b);

        app()->instance('permission', ['student_class_routine', 'student_subject']);

        $this->actingAs($panel['studentUser'])->get('/student-class-routine')->assertOk();
        $this->actingAs($panel['studentUser'])->get('/student-subject')->assertOk();
    }

    public function test_parent_academic_pages_visit_successfully(): void
    {
        $b = $this->baseData();
        $panel = $this->panelData($b);

        app()->instance('permission', ['parent_class_routine', 'parent_subjects']);

        $this->actingAs($panel['parentUser'])->get('/parent-class-routine/'.$panel['student']->id)->assertOk();
        $this->actingAs($panel['parentUser'])->get('/parent-subjects/'.$panel['student']->id)->assertOk();
    }

    public function test_teacher_can_view_own_routine(): void
    {
        $b = $this->baseData();
        $panel = $this->panelData($b);
        app()->instance('permission', ['view_teacher_routine']);

        $this->actingAs($panel['teacherUser'])->get('/view-teacher-routine')->assertOk();
    }

    public function test_student_and_parent_cannot_access_admin_academic_management(): void
    {
        $student = $this->makeUser(2, 'academic-student-denied@infixedu.com');
        $parent = $this->makeUser(3, 'academic-parent-denied@infixedu.com');

        $studentResponse = $this->actingAs($student)->get('/class');
        $parentResponse = $this->actingAs($parent)->get('/class');

        $this->assertNotSame(200, $studentResponse->getStatusCode());
        $this->assertNotSame(200, $parentResponse->getStatusCode());
    }

    // =====================================================================
    // API
    // =====================================================================

    public function test_api_academic_endpoints_require_valid_token(): void
    {
        $this->getJson('/api/class-routine-new')->assertStatus(401);
    }

    // =====================================================================
    // Helpers
    // =====================================================================

    private function makeAdmin(): User
    {
        return User::factory()->create([
            'full_name' => 'Academic Flow Admin',
            'email' => 'academic-flow-admin@infixedu.com',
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
            'full_name' => 'Academic Flow Role '.$roleId,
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
        $class = SmClass::factory()->create([
            'class_name' => 'Flow Academic Class',
            'school_id' => 1,
            'academic_id' => 1,
            'active_status' => 1,
        ]);
        $section = SmSection::factory()->create([
            'section_name' => 'Flow Academic Section',
            'school_id' => 1,
            'academic_id' => 1,
            'active_status' => 1,
        ]);
        DB::table('sm_class_sections')->insert([
            'class_id' => $class->id,
            'section_id' => $section->id,
            'school_id' => 1,
            'academic_id' => 1,
            'active_status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $subject = SmSubject::factory()->create([
            'subject_name' => 'Flow Academic Subject',
            'subject_code' => 'FLW-AC-1',
            'school_id' => 1,
            'academic_id' => 1,
            'active_status' => 1,
        ]);
        $teacher = SmStaff::factory()->create([
            'full_name' => 'Flow Academic Teacher',
            'role_id' => 4,
            'school_id' => 1,
            'active_status' => 1,
        ]);
        $room = SmClassRoom::factory()->create([
            'room_no' => 'FLOW-AC-ROOM',
            'school_id' => 1,
            'academic_id' => 1,
            'active_status' => 1,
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

        return compact('class', 'section', 'subject', 'teacher', 'room');
    }

    private function panelData(array $b): array
    {
        $parent = SmParent::factory()->create(['school_id' => 1]);
        $studentUser = User::factory()->create([
            'full_name' => 'Flow Academic Student',
            'email' => 'academic-flow-student@infixedu.com',
            'role_id' => 2,
            'school_id' => 1,
            'active_status' => 1,
            'access_status' => 1,
        ]);
        $student = SmStudent::factory()->create([
            'user_id' => $studentUser->id,
            'class_id' => $b['class']->id,
            'section_id' => $b['section']->id,
            'school_id' => 1,
            'academic_id' => 1,
            'parent_id' => $parent->id,
            'active_status' => 1,
        ]);
        StudentRecord::create([
            'student_id' => $student->id,
            'class_id' => $b['class']->id,
            'section_id' => $b['section']->id,
            'school_id' => 1,
            'academic_id' => 1,
            'active_status' => 1,
            'is_promote' => 0,
        ]);
        $parentUser = User::factory()->create([
            'full_name' => 'Flow Academic Parent',
            'email' => 'academic-flow-parent@infixedu.com',
            'role_id' => 3,
            'school_id' => 1,
            'active_status' => 1,
            'access_status' => 1,
        ]);
        $parent->user_id = $parentUser->id;
        $parent->save();

        $teacherUser = User::factory()->create([
            'full_name' => 'Flow Academic Teacher User',
            'email' => 'academic-flow-teacher@infixedu.com',
            'role_id' => 4,
            'school_id' => 1,
            'active_status' => 1,
            'access_status' => 1,
        ]);
        $b['teacher']->user_id = $teacherUser->id;
        $b['teacher']->save();

        return compact('student', 'studentUser', 'parent', 'parentUser', 'teacherUser');
    }
}

