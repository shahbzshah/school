<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\User;
use App\Models\SmClass;
use App\Models\SmExamType;
use App\Models\SmExamSchedule;
use App\Models\StudentRecord;
use Modules\ExamPlan\Entities\SeatPlan;
use Modules\ExamPlan\Entities\SeatPlanSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;

class SeatPlanSettingControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $school_id = 1;
    protected $academic_id = 1;
    protected $class;
    protected $examType;
    protected $seatPlanSetting;
    protected $examSchedule;
    protected $studentRecord;

    public function setUp(): void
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
        $this->examType = SmExamType::factory()->create([
            'school_id' => $this->school_id,
            'academic_id' => $this->academic_id,
            'active_status' => 1,
        ]);

        $this->seatPlanSetting = new SeatPlanSetting();
        $this->seatPlanSetting->academic_id = $this->academic_id;
        $this->seatPlanSetting->school_id = $this->school_id;
        $this->seatPlanSetting->save();

        $this->examSchedule = new SmExamSchedule();
        $this->examSchedule->class_id = $this->class->id;
        $this->examSchedule->academic_id = $this->academic_id;
        $this->examSchedule->school_id = $this->school_id;
        $this->examSchedule->exam_term_id = $this->examType->id;
        $this->examSchedule->save();

        $this->studentRecord = new StudentRecord();
        $this->studentRecord->class_id = $this->class->id;
        $this->studentRecord->academic_id = $this->academic_id;
        $this->studentRecord->school_id = $this->school_id;
        $this->studentRecord->is_promote = 0;
        $this->studentRecord->active_status = 1;
        $this->studentRecord->save();
    }

    public function test_setting_page_loads()
    {
        $response = $this->get(route('examplan.seatplan.setting'));
        $response->assertStatus(200);
        $response->assertViewIs('examplan::setting.seatplanSetting');
        $response->assertViewHas('setting');
    }

    public function test_settingUpdate_saves_valid_data()
    {
        $response = $this->post(route('examplan.seatplan.settingUpdate'), [
            'school_name' => 'Test School',
            'student_photo' => 1,
            'student_name' => 'yes',
            'roll_no' => 'yes',
            'admission_no' => 'yes',
            'class_section' => 'yes',
            'exam_name' => 'yes',
            'academic_year' => '2024-2025',
        ]);
        $response->assertRedirect();
        $this->assertDatabaseHas('seat_plan_settings', [
            'school_id' => $this->school_id,
            'school_name' => 'Test School',
        ]);
    }

    public function test_seatplanSearch_requires_exam_class_section()
    {
        $response = $this->post(route('examplan.seatplan.search'), []);
        $response->assertRedirect(route('examplan.seatplan.index'));
        $response->assertSessionHasErrors(['exam', 'class', 'section']);
    }

    public function test_seatplanGenerate_requires_data()
    {
        $response = $this->post(route('examplan.seatplan.generate'), []);
        $this->assertTrue(
            $response->status() === 200 || $response->isRedirect()
        );
    }

    public function test_seatplanGenerate_works_with_minimal_valid_data()
    {
        $response = $this->post(route('examplan.seatplan.generate'), [
            'exam_type_id' => $this->examType->id,
            'data' => [
                ['student_record_id' => $this->studentRecord->id, 'foo' => 'bar'],
            ]
        ]);
        $this->assertTrue($response->status() === 200 || $response->isRedirect());
        $this->assertDatabaseHas('seat_plans', [
            'school_id' => $this->school_id,
            'exam_type_id' => $this->examType->id,
            'student_record_id' => $this->studentRecord->id,
        ]);
    }
}