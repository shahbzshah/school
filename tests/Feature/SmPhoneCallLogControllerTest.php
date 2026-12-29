<?php

namespace Tests\Feature;

use App\Models\SmPhoneCallLog;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
use App\Models\SmSchool;
use App\Models\SmAcademicYear;
use App\Models\SmGeneralSettings;

class SmPhoneCallLogControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $school;
    protected $academicYear;
    protected $user;

    protected function setUp(): void
    {
        parent::setUp();

        // Use seeded default school (id=1) created by migration; create academic year and settings
        $this->school = SmSchool::first() ?? SmSchool::factory()->create();
        $this->academicYear = SmAcademicYear::factory()->create([
            'school_id' => $this->school->id,
            'active_status' => 1,
        ]);
        SmGeneralSettings::factory()->create([
            'school_id' => $this->school->id,
            'session_id' => $this->academicYear->id,
        ]);
        session()->put('sessionId', $this->academicYear->id);

        $this->user = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'role_id' => 1,
            'school_id' => $this->school->id,
        ]);

        $this->actingAs($this->user);

        // Bypass complex permission middleware for focused controller testing
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');
    }

    public function test_index_displays_page(): void
    {
        $response = $this->get(route('phone-call'));
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.admin.phone_call');
    }

    public function test_store_with_valid_data_creates_record(): void
    {
        $payload = [
            'name' => 'John Doe',
            'phone' => '+1 (555) 555-5555',
            'date' => '2024-01-10',
            'follow_up_date' => '2024-01-11',
            'description' => 'Initial inquiry',
            'call_duration' => '15m',
            'call_type' => 'I', // I => incoming, O => outgoing
        ];

        $response = $this->post(route('phone-call-store'), $payload);
        $response->assertStatus(302);

        $this->assertDatabaseHas('sm_phone_call_logs', [
            'name' => 'John Doe',
            'phone' => '+1 (555) 555-5555',
            'call_type' => 'I',
        ]);
    }

    public function test_store_missing_required_phone_fails_validation(): void
    {
        $payload = [
            'name' => 'Jane',
            'date' => '2024-01-10',
            'follow_up_date' => '2024-01-11',
            'call_type' => 'O',
        ];

        $response = $this->from(route('phone-call'))->post(route('phone-call-store'), $payload);
        $response->assertStatus(302);
        $response->assertSessionHasErrors(['phone']);
    }

    public function test_store_missing_required_call_type_fails_validation(): void
    {
        $payload = [
            'name' => 'Jane',
            'phone' => '5551234567',
            'date' => '2024-01-10',
            'follow_up_date' => '2024-01-11',
        ];

        $response = $this->from(route('phone-call'))->post(route('phone-call-store'), $payload);
        $response->assertStatus(302);
        $response->assertSessionHasErrors(['call_type']);
    }

    public function test_store_follow_up_before_date_fails_validation(): void
    {
        $payload = [
            'phone' => '5551234567',
            'call_type' => 'O',
            'date' => '2024-01-10',
            'follow_up_date' => '2024-01-09', // before date
        ];

        $response = $this->from(route('phone-call'))->post(route('phone-call-store'), $payload);
        $response->assertStatus(302);
        $response->assertSessionHasErrors(['follow_up_date']);
    }

    public function test_update_with_valid_data_updates_record(): void
    {
        $log = new SmPhoneCallLog();
        $log->name = 'Initial';
        $log->phone = '1112223333';
        $log->date = '2024-01-10';
        $log->next_follow_up_date = '2024-01-11';
        $log->description = 'Desc';
        $log->call_duration = '10m';
        $log->call_type = 'I';
        $log->school_id = $this->school->id;
        $log->academic_id = $this->academicYear->id;
        $log->save();

        $payload = [
            'id' => $log->id,
            'name' => 'Updated',
            'phone' => '9998887777',
            'date' => '2024-02-01',
            'follow_up_date' => '2024-02-02',
            'description' => 'Updated desc',
            'call_duration' => '20m',
            'call_type' => 'O',
        ];

        $response = $this->put(route('phone-call_update', [$log->id]), $payload);
        $response->assertStatus(302);
        $response->assertRedirect('phone-call');

        $this->assertDatabaseHas('sm_phone_call_logs', [
            'id' => $log->id,
            'name' => 'Updated',
            'phone' => '9998887777',
            'call_type' => 'O',
        ]);
    }

    public function test_update_missing_required_phone_fails_validation(): void
    {
        $log = new SmPhoneCallLog();
        $log->name = 'Initial';
        $log->phone = '1112223333';
        $log->date = '2024-01-10';
        $log->next_follow_up_date = '2024-01-11';
        $log->description = 'Desc';
        $log->call_duration = '10m';
        $log->call_type = 'I';
        $log->school_id = $this->school->id;
        $log->academic_id = $this->academicYear->id;
        $log->save();

        $payload = [
            'id' => $log->id,
            'name' => 'No Phone',
            'phone' => null,
            'date' => '2024-02-01',
            'follow_up_date' => '2024-02-02',
            'call_type' => 'O',
        ];

        $response = $this->from(route('phone-call_edit', [$log->id]))
            ->put(route('phone-call_update', [$log->id]), $payload);
        $response->assertStatus(302);
        $response->assertSessionHasErrors(['phone']);
    }

    public function test_destroy_deletes_record(): void
    {
        $log = new SmPhoneCallLog();
        $log->name = 'Delete Me';
        $log->phone = '1112223333';
        $log->date = '2024-01-10';
        $log->call_type = 'I';
        $log->school_id = $this->school->id;
        $log->academic_id = $this->academicYear->id;
        $log->save();

        $response = $this->delete(route('phone-call_delete'), ['id' => $log->id]);
        $response->assertStatus(302);
        $response->assertRedirect('phone-call');

        $this->assertDatabaseMissing('sm_phone_call_logs', [
            'id' => $log->id,
        ]);
    }

    public function test_phone_call_datatable_returns_json(): void
    {
        SmPhoneCallLog::factory()->count(2)->create([
            'school_id' => $this->school->id,
            'academic_id' => $this->academicYear->id,
        ]);

        $response = $this->get(route('phone-call-datatable'));
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data',
        ]);
    }
}


