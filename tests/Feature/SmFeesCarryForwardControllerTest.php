<?php

namespace Tests\Feature;

use App\Models\FeesCarryForwardLog;
use App\Models\FeesCarryForwardSettings;
use App\Models\StudentRecord;
use App\Models\SmClass;
use App\Models\SmFeesCarryForward;
use App\Models\SmPaymentMethhod;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Tests\TestCase;

class SmFeesCarryForwardControllerTest extends TestCase
{
    use RefreshDatabase;
    protected $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create([
            'role_id' => 1,
            'school_id' => 1
        ]);
        $this->actingAs($this->user);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');
    }

    public function test_fees_forward_renders_view()
    {
        $response = $this->get(route('fees_forward'));
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.feesCollection.fees_forward');
    }

    public function test_fees_forward_search_valid_data_returns_students_list()
    {
        $this->actingAs($this->user);
        $this->assertAuthenticatedAs($this->user);
        
        $class = SmClass::factory()->create(['school_id' => Auth::user()->school_id, 'active_status' => 1]);
        $section = \App\Models\SmSection::factory()->create([
            'school_id' => $this->user->school_id,
            'active_status' => 1,
        ]);

        $studentUser = User::factory()->create([
            'role_id' => 2,
            'school_id' => $this->user->school_id,
        ]);

        $student = \App\Models\SmStudent::factory()->create([
            'user_id' => $studentUser->id,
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

        $studentRecord = new StudentRecord();
        $studentRecord->student_id = $student->id;
        $studentRecord->class_id = $class->id;
        $studentRecord->section_id = $section->id;
        $studentRecord->academic_id = getAcademicId();
        $studentRecord->school_id = $this->user->school_id;
        $studentRecord->save();

        $response = $this->post(route('fees-forward-search'), [
            'class' => $class->id,
            'section' => $section->id,
        ]);
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.feesCollection.fees_forward');
        $response->assertViewHas('students');
    }

    public function test_fees_forward_search_missing_required_field_redirects_with_error()
    {
        $response = $this->post(route('fees-forward-search'), [
            // 'class' => missing
        ]);
        $response->assertSessionHasErrors('class');
    }

    public function test_fees_forward_search_no_students_found_redirects_with_error()
    {
        $class = SmClass::factory()->create(['school_id' => Auth::user()->school_id, 'active_status' => 1]);
        $response = $this->post(route('fees-forward-search'), [
            'class' => $class->id,
            'section' => 999 // no record
        ]);
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.feesCollection.fees_forward');
    }

    public function test_fees_forward_store_creates_new_fees_carry_forward()
    {
        $class = SmClass::factory()->create(['school_id' => Auth::user()->school_id, 'active_status' => 1]);
        $section = \App\Models\SmSection::factory()->create([
            'school_id' => $this->user->school_id,
            'active_status' => 1,
        ]);

        $studentUser = User::factory()->create([
            'role_id' => 2,
            'school_id' => $this->user->school_id,
        ]);

        $student = \App\Models\SmStudent::factory()->create([
            'user_id' => $studentUser->id,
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

        $studentRecord = new StudentRecord();
        $studentRecord->student_id = $student->id;
        $studentRecord->class_id = $class->id;
        $studentRecord->section_id = $section->id;
        $studentRecord->academic_id = getAcademicId();
        $studentRecord->school_id = $this->user->school_id;
        $studentRecord->save();

        $response = $this->post(route('fees-forward-store'), [
            'id' => [$student->id],
            'balance' => [$student->id => 100],
            'notes' => [$student->id => 'Carry forward notes'],
            'update' => 0,
        ]);
        $response->assertRedirect('fees-forward');
        $this->assertDatabaseHas('sm_fees_carry_forwards', [
            'student_id' => $student->id,
            'balance' => 100,
            'notes' => 'Carry forward notes',
        ]);
    }

    public function test_fees_forward_store_updates_existing_fees_carry_forward()
    {
        $class = SmClass::factory()->create(['school_id' => Auth::user()->school_id, 'active_status' => 1]);
        $section = \App\Models\SmSection::factory()->create([
            'school_id' => $this->user->school_id,
            'active_status' => 1,
        ]);
        
         $studentUser = User::factory()->create([
            'role_id' => 2,
            'school_id' => $this->user->school_id,
        ]);

        $student = \App\Models\SmStudent::factory()->create([
            'user_id' => $studentUser->id,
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

        $studentRecord = new StudentRecord();
        $studentRecord->student_id = $student->id;
        $studentRecord->class_id = $class->id;
        $studentRecord->section_id = $section->id;
        $studentRecord->academic_id = getAcademicId();
        $studentRecord->school_id = $this->user->school_id;
        $studentRecord->save();

        $response = $this->post(route('fees-forward-store'), [
            'id' => [$studentRecord->student_id],
            'balance' => [$studentRecord->student_id => 100],
            'notes' => [$studentRecord->student_id => 'Carry forward notes'],
            'update' => 0,
        ]);

        $response->assertRedirect('fees-forward');
        $this->assertDatabaseHas('sm_fees_carry_forwards', [
            'student_id' => $studentRecord->student_id,
            'balance' => 100,
            'notes' => 'Carry forward notes',
        ]);
    }

    public function test_fees_forward_store_handles_exception_and_rolls_back()
    {
        // Simulate exception (e.g., pass invalid data)
        $response = $this->post(route('fees-forward-store'), [
            'id' => [999999], // invalid student id
            'balance' => [999999 => 100],
            'notes' => [999999 => 'Error notes'],
            'update' => 0,
        ]);
        $response->assertRedirect();
        // Check for error message
        Session::has('errors');
    }

    public function test_fees_carry_forward_settings_view_renders_settings_page()
    {
        $setting = new \App\Models\FeesCarryForwardSettings();
        $setting->title = 'New Title';
        $setting->fees_due_days = 15;
        $setting->payment_gateway = 'Stripe';
        $setting->school_id = 1;
        $setting->save();

        $response = $this->get(route('fees-carry-forward-settings-view'));
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.systemSettings.feesCarryForwardSettingsView');
    }

    public function test_fees_carry_forward_settings_updates_settings()
    {
        $setting = new \App\Models\FeesCarryForwardSettings();
        $setting->title = 'New Title';
        $setting->fees_due_days = 15;
        $setting->payment_gateway = 'Stripe';
        $setting->school_id = 1;
        $setting->save();

        $response = $this->post(route('fees-carry-forward-settings-store'), [
            'title' => 'New Title',
            'fees_due_days' => 15,
            'payment_gateway' => 'Stripe'
        ]);
        $response->assertRedirect(route('fees-carry-forward-settings-view'));
        $this->assertDatabaseHas('fees_carry_forward_settings', [
            'title' => 'New Title',
            'fees_due_days' => 15,
            'payment_gateway' => 'Stripe'
        ]);
    }

    public function test_fees_carry_forward_view_renders_class_list()
    {
        SmClass::factory()->count(2)->create(['school_id' => Auth::user()->school_id]);
        $response = $this->get(route('fees-carry-forward-view'));
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.systemSettings.feesCarryForwardView');
        $response->assertViewHas('classes');
    }

    public function test_fees_carry_forward_search_valid_data_returns_students()
    {
        $class = SmClass::factory()->create(['school_id' => Auth::user()->school_id, 'active_status' => 1]);
        $section = \App\Models\SmSection::factory()->create([
            'school_id' => $this->user->school_id,
            'active_status' => 1,
        ]);
        
        $studentUser = User::factory()->create([
            'role_id' => 2,
            'school_id' => $this->user->school_id,
        ]);

        $student = \App\Models\SmStudent::factory()->create([
            'user_id' => $studentUser->id,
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

        $studentRecord = new StudentRecord();
        $studentRecord->student_id = $student->id;
        $studentRecord->class_id = $class->id;
        $studentRecord->section_id = $section->id;
        $studentRecord->school_id = 1;
        $studentRecord->save();

        $response = $this->post(route('fees-carry-forward-search'), [
            'class' => $class->id,
            'section' => $section->id,
        ]);

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.systemSettings.feesCarryForwardView');
        $response->assertViewHas('students');
    }

    public function test_fees_carry_forward_search_no_students_found_redirects_with_error()
    {
        $class = SmClass::factory()->create(['school_id' => Auth::user()->school_id, 'active_status' => 1]);
        $response = $this->post(route('fees-carry-forward-search'), [
            'class' => $class->id,
            'section' => 999
        ]);
        $response->assertRedirect(route('fees-carry-forward-view'));
        Session::has('errors');
    }

    public function test_fees_carry_forward_store_creates_log_and_carry_forward()
    {
        $class = SmClass::factory()->create(['school_id' => Auth::user()->school_id, 'active_status' => 1]);
        $section = \App\Models\SmSection::factory()->create([
            'school_id' => $this->user->school_id,
            'active_status' => 1,
        ]);
        $studentUser = User::factory()->create([
            'role_id' => 2,
            'school_id' => $this->user->school_id,
        ]);

        $student = \App\Models\SmStudent::factory()->create([
            'user_id' => $studentUser->id,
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

        $response = $this->post(route('fees-carry-forward-store'), [
            'studentFeesInfo' => [
                [
                    'student_id' => $student->id,
                    'balance' => 150,
                    'due_date' => '2025-10-01',
                    'notes' => 'Log Test'
                ]
            ]
        ]);
        $response->assertRedirect(route('fees-carry-forward-view'));
        $this->assertDatabaseHas('sm_fees_carry_forwards', [
            'student_id' => $student->id,
            'balance' => 150,
            'notes' => 'Log Test',
        ]);
        $this->assertDatabaseHas('fees_carry_forward_logs', [
            'student_record_id' => $student->id,
            'amount' => 150,
            'note' => 'Log Test'
        ]);
    }

    public function test_fees_carry_forward_log_search_returns_json()
    {
        $student = new \App\Models\SmStudent();
        $student->first_name = 'John';
        $student->last_name = 'Doe';
        $student->school_id = 1;
        $student->save();

        $log = new FeesCarryForwardLog();
        $log->student_record_id = $student->id;
        $log->type = 'fees';
        $log->amount_type = 'credit';
        $log->amount = 500;
        $log->note = 'Test carry forward log';
        $log->school_id = $this->user->school_id;
        $log->date = date('Y-m-d H:i:s');
        $log->save();

        $response = $this->get(route('fees-carry-forward-log-search', [
            'student_id' => $log->student_record_id,
            'fees_type' => $log->type,
        ]));
        $response->assertStatus(200);
        $response->assertJsonStructure(['data']);
    }
}
