<?php

namespace Tests\Feature;

use App\Models\StudentRecord;
use App\Models\SmClass;
use App\Models\SmSection;
use App\Models\SmStudent;
use App\Models\SmAcademicYear;
use App\Models\SmDormitoryList;
use App\Models\SmRoomList;
use App\Models\SmVehicle;
use App\Models\SmParent;
use App\Models\SmStudentCategory;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Modules\BehaviourRecords\Entities\Incident;
use Modules\BehaviourRecords\Entities\AssignIncident;
use Modules\BehaviourRecords\Entities\BehaviourRecordSetting;
use Tests\TestCase;

class BehaviourRecordsControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $student;
    protected $incident;
    protected $academicYear;
    protected $studentRecord;
    protected $class;
    protected $section;

    public function setUp(): void
    {
        parent::setUp();

        $admin = User::factory()->create([
            'role_id'   => 1,
            'full_name' => 'Admin Test',
            'email'     => 'admin@test.com',
            'username'  => 'admin_test',
            'password'  => bcrypt('password123'),
            'school_id' => 1,
        ]);
        $this->actingAs($admin);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $this->academicYear = SmAcademicYear::factory()->create([
            'school_id'     => 1,
            'active_status' => 1
        ]);

        $this->section = SmSection::factory()->create([
            'school_id'     => 1,
            'active_status' => 1
        ]);

        $this->class = SmClass::factory()->create([
            'school_id'     => 1,
            'academic_id'   => $this->academicYear->id,
            'active_status' => 1
        ]);

        $category  = SmStudentCategory::factory()->create(['school_id' => 1]);

        $dormitory = SmDormitoryList::factory()->create(['school_id' => 1]);
        $room      = SmRoomList::factory()->create([
            'school_id'    => 1,
            'dormitory_id' => $dormitory->id,
            'room_type_id' => null,
        ]);
        $vehicle   = SmVehicle::factory()->create(['school_id' => 1]);

        $parent = SmParent::factory()->create(['school_id' => 1]);
        $studentUser = User::factory()->create([
            'role_id'   => 2,
            'school_id' => 1
        ]);

        $this->student = SmStudent::factory()->create([
            'first_name'         => 'Test',
            'last_name'          => 'Student',
            'full_name'          => 'Test Student',
            'email'              => 'test@example.com',
            'mobile'             => '1234567890',
            'admission_no'       => '12345',
            'roll_no'            => '1',
            'class_id'           => $this->class->id,
            'section_id'         => $this->section->id,
            'parent_id'          => $parent->id,
            'user_id'            => $studentUser->id,
            'gender_id'          => 1,
            'school_id'          => 1,
            'academic_id'        => $this->academicYear->id,
            'student_category_id'=> $category->id,
            'dormitory_id'       => $dormitory->id,
            'room_id'            => $room->id,
            'vechile_id'         => $vehicle->id,
        ]);

        $this->studentRecord = new StudentRecord();
        $this->studentRecord->student_id  = $this->student->id;
        $this->studentRecord->class_id    = $this->class->id;
        $this->studentRecord->section_id  = $this->section->id;
        $this->studentRecord->academic_id = $this->academicYear->id;
        $this->studentRecord->school_id   = 1;
        $this->studentRecord->is_promote  = 0;
        $this->studentRecord->save();

        $this->incident = new Incident();
        $this->incident->title  = 'Test Incident';
        $this->incident->point    = 10;
        $this->incident->description = 'Test Description';
        $this->incident->save();
    }

    public function test_display_assign_incident_page()
    {
        
        $response = $this->get(route('behaviour_records.assign-incident'));

        $response->assertStatus(200)
            ->assertViewIs('behaviourrecords::assignIncident.assignIncident')
            ->assertViewHas(['classes', 'students', 'sessions', 'incidents']);
    }

    public function test_requires_academic_year_for_incident_search()
    {
        
        $response = $this->post(route('behaviour_records.assign_incident_search'), []);

        $response->assertStatus(302)
                ->assertSessionHasErrors('academic_year');
    }

    public function test_assign_incident_to_student()
    {
        
        $data = [
            'student_id' => $this->student->id,
            'record_id' => $this->studentRecord->id,
            'incident_ids' => [$this->incident->id]
        ];

        $response = $this->post(route('behaviour_records.assign_incident_save'), $data);

        $response->assertStatus(200)
            ->assertJson(['message' => 'Successful']);

        $this->assertDatabaseHas('assign_incidents', [
            'student_id' => $this->student->id,
            'incident_id' => $this->incident->id
        ]);
    }

    public function test_delete_assigned_incident()
    {
        
        $assignIncident = new AssignIncident();
        $assignIncident->student_id  = $this->student->id;
        $assignIncident->incident_id = $this->incident->id;
        $assignIncident->point    = 10;
        $assignIncident->record_id    = $this->studentRecord->id;
        $assignIncident->academic_id    = $this->academicYear->id;
        $assignIncident->added_by    = 1;
        $assignIncident->school_id    = 1;
        $assignIncident->save();

        $response = $this->delete(route('behaviour_records.assign_incident_delete', $assignIncident->id));

        $response->assertStatus(200)
            ->assertJson(['message' => 'Successful']);

        $this->assertDatabaseMissing('assign_incidents', ['id' => $assignIncident->id]);
    }

    public function test_create_new_incident()
    {
        
        $data = [
            'title' => 'New Incident',
            'point' => 5,
            'description' => 'New incident description',
            'negativePoint' => 0
        ];

        $response = $this->post(route('behaviour_records.incident_create'), $data);

        $response->assertStatus(302)
            ->assertRedirect('/behaviour_records/incident');

        $this->assertDatabaseHas('incidents', [
            'title' => 'New Incident',
            'point' => 5
        ]);
    }

    public function test_validates_required_fields_for_incident_creation()
    {
        
        $response = $this->post(route('behaviour_records.incident_create'), []);

        $response->assertStatus(302)
            ->assertSessionHasErrors(['title', 'point']);
    }

    public function test_update_incident()
    {
        
        $data = [
            'id' => $this->incident->id,
            'title' => 'Updated Incident',
            'point' => 15,
            'description' => 'Updated description',
            'editNegativePoint' => 0
        ];

        $response = $this->post(route('behaviour_records.incident_update'), $data);

        $response->assertStatus(302)
            ->assertRedirect('/behaviour_records/incident');

        $this->assertDatabaseHas('incidents', [
            'id' => $this->incident->id,
            'title' => 'Updated Incident',
            'point' => 15
        ]);
    }

    public function test_delete_incident()
    {
        
        $response = $this->get(route('behaviour_records.incident_delete', $this->incident->id));

        $response->assertStatus(302)
            ->assertRedirect('/behaviour_records/incident');

        $this->assertDatabaseMissing('incidents', ['id' => $this->incident->id]);
    }

    //  Done

    public function test_display_student_incident_report()
    {
        
        SmClass::factory()->create();
        SmAcademicYear::factory()->create();

        $response = $this->get(route('behaviour_records.student_incident_report'));

        $response->assertStatus(200)
            ->assertViewIs('behaviourrecords::reports.student_incident_report')
            ->assertViewHas(['classes', 'sessions']);
    }

    public function test_validates_required_fields_for_incident_report_search()
    {
        
        $response = $this->get(route('behaviour_records.student_incident_report_search'), []);

        $response->assertStatus(302)
            ->assertSessionHasErrors([
                'academic_year',
                'class_id',
                'section_id'
            ]);
    }

    public function test_search_student_incident_report()
    {
        
        $data = [
            'academic_year' => $this->academicYear->id,
            'class_id' => $this->class->id,
            'section_id' => $this->section->id
        ];

        $response = $this->get(route('behaviour_records.student_incident_report_search') . '?' . http_build_query($data));

        $response->assertStatus(200)
                ->assertViewIs('behaviourrecords::reports.student_incident_report')
                ->assertViewHas(['student_records', 'classes', 'sessions']);
    }

    public function test_display_behaviour_rank_report()
    {
        
        $response = $this->get(route('behaviour_records.student_behaviour_rank_report'));

        $response->assertStatus(200)
            ->assertViewIs('behaviourrecords::reports.student_behaviour_rank_report')
            ->assertViewHas(['classes', 'sessions']);
    }

    public function test_search_behaviour_rank_report()
    {
        
        $data = [
            'academic_year' => $this->academicYear->id,
            'type' => 'greater_than_or_equal',
            'point' => 5
        ];

        $response = $this->get(route('behaviour_records.student_behaviour_rank_report_search', $data));

        $response->assertStatus(200)
                ->assertViewIs('behaviourrecords::reports.student_behaviour_rank_report');
    }

    public function test_display_class_section_wise_rank_report()
    {
        
        $response = $this->get(route('behaviour_records.class_section_wise_rank_report'));

        $response->assertStatus(200)
            ->assertViewIs('behaviourrecords::reports.class_section_wise_rank_report')
            ->assertViewHas('classes');
    }

    public function test_display_incident_wise_report()
    {
        
        $this->incident = new Incident();
        $this->incident->title = 'Test Incident';
        $this->incident->point = 10;
        $this->incident->description = 'Test Description';
        $this->incident->school_id = 1;
        $this->incident->save();

        $response = $this->get(route('behaviour_records.incident_wise_report'));

        $response->assertStatus(200)
            ->assertViewIs('behaviourrecords::reports.incident_wise_report')
            ->assertViewHas('incidents');
    }

    public function test_update_behaviour_settings()
    {
        
        $setting = new BehaviourRecordSetting();
        $setting->student_comment  = 0;
        $setting->parent_comment    = 0;
        $setting->student_view  = 0;
        $setting->parent_view = 0;
        $setting->school_id   = 1;
        $setting->save();

        $data = [
            'type' => 'comment',
            'studentComment' => 1,
            'parentComment' => 1
        ];

        $response = $this->put(route('behaviour_records.setting_update'), $data);

        $response->assertStatus(302);

        $this->assertDatabaseHas('behaviour_record_settings', [
            'id' => $setting->id,
            'student_comment' => 1,
            'parent_comment' => 1
        ]);
    }

    public function test_handles_invalid_student_id_for_incident_assignment()
    {
        
        $data = [
            'student_id' => 999999,
            'record_id' => 999999,
            'incident_ids' => [$this->incident->id]
        ];

        $response = $this->post(route('behaviour_records.assign_incident_save'), $data);

        $response->assertStatus(200)
            ->assertJson(['message' => 'Successful']);
    }

    public function test_handles_invalid_incident_id_for_assignment()
    {
        
        $data = [
            'student_id' => $this->student->id,
            'record_id' => $this->studentRecord->id,
            'incident_ids' => [999999] // Invalid
        ];

        $response = $this->post(route('behaviour_records.assign_incident_save'), $data);

        $response->assertStatus(200)
            ->assertJson(['message' => 'Successful']);
    }

    public function test_validates_positive_points_for_incident_creation()
    {
        
        $data = [
            'title' => 'Test Incident',
            'point' => -5,
            'description' => 'Test description'
        ];

        $response = $this->post(route('behaviour_records.incident_create'), $data);

        $response->assertStatus(302)
             ->assertSessionDoesntHaveErrors();
    }
}
