<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\User;
use App\Models\TeacherEvaluation;
use App\Models\SmAssignSubject;
use App\Models\SmClass;
use App\Models\SmStaff;
use App\Models\SmSection;
use App\Models\SmSubject;
use Illuminate\Foundation\Testing\RefreshDatabase;

class TeacherEvaluationReportControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $staff;
    protected $class;
    protected $section;
    protected $subject;
    protected $evaluation;
    protected $assignSubject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'role_id' => 1,
            'school_id' => 1,
        ]);
        $this->actingAs($this->user);

        $this->class = SmClass::factory()->create([
            'class_name' => 'Grade 10',
        ]);

        $this->section = SmSection::factory()->create([
            'school_id'     => 1,
        ]);

        $this->subject = SmSubject::factory()->create([
            'school_id'     => 1,
        ]);

        $this->staff = SmStaff::factory()->create([
            'role_id' => 4,
            'full_name' => 'John Doe',
        ]);

        $this->assignSubject = new SmAssignSubject();
        $this->assignSubject->teacher_id = $this->staff->id;
        $this->assignSubject->class_id = $this->class->id;
        $this->assignSubject->subject_id = $this->subject->id;
        $this->assignSubject->section_id = $this->section->id;
        $this->assignSubject->save();


        $this->evaluation = new TeacherEvaluation();
        $this->evaluation->teacher_id = $this->staff->id;
        $this->evaluation->subject_id = $this->assignSubject->subject_id;
        $this->evaluation->school_id = $this->user->school_id;
        $this->evaluation->status = 0;
        $this->evaluation->save();

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');
    }

    public function test_can_fetch_assigned_subject_teachers()
    {
        $response = $this->get(route('get-assign-subject-teacher', [
            'class_id' => $this->class->id,
            'subject_id' => $this->assignSubject->subject_id,
            'section_ids' => [$this->assignSubject->section_id],
        ]));

        $response->assertStatus(200);
        $response->assertJsonFragment(['teacher_id' => $this->staff->id]);
    }

    public function test_displays_teacher_approved_evaluation_report()
    {
        $response = $this->get(route('teacher-approved-evaluation-report'));
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.teacherEvaluation.report.teacher_approved_evaluation_report');
        $response->assertViewHas('classes');
        $response->assertViewHas('teacherEvaluations');
    }

    public function test_displays_teacher_pending_evaluation_report()
    {
        $response = $this->get(route('teacher-pending-evaluation-report'));
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.teacherEvaluation.report.teacher_pending_evaluation_report');
    }

    public function test_displays_teacher_wise_evaluation_report()
    {
        $response = $this->get(route('teacher-wise-evaluation-report'));
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.teacherEvaluation.report.teacher_wise_evaluation_report');
    }

    public function test_can_search_teacher_approved_evaluation_report()
    {
        $response = $this->get(route('teacher-approved-evaluation-report-search', [
            'class_id' => $this->class->id,
            'teacher_id' => $this->staff->id,
        ]));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.teacherEvaluation.report.teacher_approved_evaluation_report');
    }

    public function test_can_search_teacher_pending_evaluation_report()
    {
        $response = $this->get(route('teacher-pending-evaluation-report-search', [
            'class_id' => $this->class->id,
            'teacher_id' => $this->staff->id,
        ]));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.teacherEvaluation.report.teacher_pending_evaluation_report');
    }

    public function test_can_search_teacher_wise_evaluation_report()
    {
        $response = $this->get(route('teacher-wise-evaluation-report-search', [
            'teacher_id' => $this->staff->id,
        ]));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.teacherEvaluation.report.teacher_wise_evaluation_report');
    }

    public function test_can_approve_teacher_evaluation()
    {
        $response = $this->get(route('teacher-evaluation-approve-submit', $this->evaluation->id));
        $response->assertStatus(302);
        $this->assertDatabaseHas('teacher_evaluations', [
            'id' => $this->evaluation->id,
            'status' => 1,
        ]);
    }

    public function test_can_delete_teacher_evaluation_approval()
    {
        $response = $this->get(route('teacher-evaluation-approve-delete', $this->evaluation->id));
        $response->assertStatus(302);
        $this->assertDatabaseMissing('teacher_evaluations', [
            'id' => $this->evaluation->id,
        ]);
    }

    public function test_displays_teacher_panel_evaluation_report()
    {
        $this->staff->update(['user_id' => $this->user->id]);

        $response = $this->get(route('teacher-panel-evaluation-report'));
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.teacherEvaluation.report.teacher_panel_evaluation_report');
    }
}
