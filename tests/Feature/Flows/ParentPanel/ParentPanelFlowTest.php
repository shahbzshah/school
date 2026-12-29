<?php

namespace Tests\Feature\Flows\ParentPanel;

use App\Models\SmClass;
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
 * Complete Parent Panel lifecycle.
 */
class ParentPanelFlowTest extends TestCase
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

    public function test_parent_dashboard_page_visits_successfully_and_shows_only_own_children(): void
    {
        $b = $this->baseData();
        app()->instance('permission', ['parent-dashboard']);

        $response = $this->actingAs($b['parentUser'])->get('/parent-dashboard');

        $response->assertOk();
        $response->assertViewHas('my_childrens', function ($children) use ($b) {
            return $children->count() === 1 && $children->first()->id === $b['student']->id;
        });
    }

    public function test_guest_cannot_visit_parent_panel(): void
    {
        $this->get('/parent-dashboard')->assertRedirect('/login');
    }

    public function test_parent_can_view_own_child_fees(): void
    {
        $b = $this->baseData();
        app()->instance('permission', ['parent_fees', 'fees.student-fees-list-parent']);

        $this->actingAs($b['parentUser'])->get('/parent-fees/'.$b['student']->id)->assertOk();
        $this->actingAs($b['parentUser'])->get('/fees/student-fees-list/'.$b['student']->id)->assertOk();
    }

    public function test_parent_can_view_child_class_routine(): void
    {
        $b = $this->baseData();
        app()->instance('permission', ['parent_class_routine']);

        $this->actingAs($b['parentUser'])
            ->get('/parent-class-routine/'.$b['student']->id)
            ->assertOk();
    }

    public function test_parent_can_view_child_attendance(): void
    {
        $b = $this->baseData();
        app()->instance('permission', ['parent_attendance']);

        $this->actingAs($b['parentUser'])
            ->get('/parent-attendance/'.$b['student']->id)
            ->assertOk();
    }

    public function test_parent_can_view_child_homework(): void
    {
        $b = $this->baseData();
        app()->instance('permission', ['parent_homework']);

        $this->actingAs($b['parentUser'])
            ->get('/parent-homework/'.$b['student']->id)
            ->assertOk();
    }

    public function test_parent_can_view_noticeboard(): void
    {
        $b = $this->baseData();
        app()->instance('permission', ['parent_noticeboard']);

        $this->actingAs($b['parentUser'])->get('/parent-noticeboard')->assertOk();
    }

    public function test_parent_can_view_child_examination_and_schedule(): void
    {
        $b = $this->baseData();
        app()->instance('permission', ['parent_examination', 'parent_exam_schedule']);

        $this->actingAs($b['parentUser'])
            ->get('/parent-examination/'.$b['student']->id)
            ->assertOk();
        $this->actingAs($b['parentUser'])
            ->get('/parent-examination-schedule/'.$b['student']->id)
            ->assertOk();
    }

    public function test_parent_can_view_library_page(): void
    {
        $b = $this->baseData();
        app()->instance('permission', ['parent_library']);

        $this->actingAs($b['parentUser'])->get('/parent-library')->assertOk();
    }

    public function test_parent_can_view_child_subjects(): void
    {
        $b = $this->baseData();
        app()->instance('permission', ['parent_subjects']);

        $this->actingAs($b['parentUser'])
            ->get('/parent-subjects/'.$b['student']->id)
            ->assertOk();
    }

    public function test_parent_can_view_child_transport_and_dormitory(): void
    {
        $b = $this->baseData();
        app()->instance('permission', ['parent_transport', 'parent_dormitory_list']);

        $this->actingAs($b['parentUser'])
            ->get('/parent-transport/'.$b['student']->id)
            ->assertOk();
        $this->actingAs($b['parentUser'])
            ->get('/parent-dormitory/'.$b['student']->id)
            ->assertOk();
    }

    public function test_parent_can_view_leave_pages(): void
    {
        $b = $this->baseData();
        app()->instance('permission', ['parent-leave', 'parent-pending-leave']);

        $this->actingAs($b['parentUser'])
            ->get('/parent-leave/'.$b['student']->id)
            ->assertOk();
        $this->actingAs($b['parentUser'])->get('/parent-pending-leave')->assertOk();
    }

    public function test_parent_cannot_access_admin_student_management(): void
    {
        $b = $this->baseData();

        $response = $this->actingAs($b['parentUser'])->get('/student-admission');

        $this->assertNotSame(200, $response->getStatusCode());
    }

    public function test_parent_api_endpoints_require_valid_token(): void
    {
        $this->getJson('/api/v2/student-fees-installment')->assertStatus(401);
    }

    // =====================================================================
    // Helpers
    // =====================================================================

    private function baseData(): array
    {
        $year = \App\Models\SmAcademicYear::where('school_id', 1)->first();
        $class = SmClass::factory()->create([
            'class_name' => 'Parent Panel Class',
            'school_id' => 1,
            'academic_id' => $year->id,
            'active_status' => 1,
        ]);
        $section = SmSection::factory()->create([
            'section_name' => 'Parent Panel Section',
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
            'subject_name' => 'Parent Panel Subject',
            'subject_code' => 'PP-SUB-1',
            'school_id' => 1,
            'academic_id' => $year->id,
            'active_status' => 1,
        ]);
        $teacher = SmStaff::factory()->create([
            'full_name' => 'Parent Panel Teacher',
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

        $parent = SmParent::factory()->create(['school_id' => 1]);
        $parentUser = User::factory()->create([
            'full_name' => 'Parent Panel User',
            'email' => 'parent-panel-user@infixedu.com',
            'role_id' => 3,
            'school_id' => 1,
            'active_status' => 1,
            'access_status' => 1,
        ]);
        $parent->user_id = $parentUser->id;
        $parent->save();

        $studentUser = User::factory()->create([
            'full_name' => 'Parent Panel Student',
            'email' => 'parent-panel-student@infixedu.com',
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
            'parent_id' => $parent->id,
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

        return compact('year', 'class', 'section', 'subject', 'teacher', 'parent', 'parentUser', 'studentUser', 'student');
    }
}
