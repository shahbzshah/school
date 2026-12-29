<?php

namespace Tests\Feature;

use App\Models\SmSetupAdmin;
use App\User;
use App\Models\SmSchool;
use App\Models\SmAcademicYear;
use App\Models\SmGeneralSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SmSetupAdminControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $school;
    protected $academicYear;
    protected $user;

    protected function setUp(): void
    {
        parent::setUp();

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

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');
    }

    public function test_index_displays_grouped_admin_setups(): void
    {
        SmSetupAdmin::factory()->count(2)->create([
            'type' => 1,
            'school_id' => $this->school->id,
            'academic_id' => $this->academicYear->id,
        ]);
        SmSetupAdmin::factory()->create([
            'type' => 2,
            'school_id' => $this->school->id,
            'academic_id' => $this->academicYear->id,
        ]);

        $response = $this->get(route('setup-admin'));
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.admin.setup_admin');
        $response->assertViewHas('admin_setups');
    }

    public function test_store_with_valid_data_creates_record(): void
    {
        $payload = [
            'type' => 1,
            'name' => 'Source',
            'description' => 'Description here',
        ];

        $response = $this->post(route('setup-admin-store'), $payload);
        $response->assertStatus(302);

        $this->assertDatabaseHas('sm_setup_admins', [
            'type' => 1,
            'name' => 'Source',
            'school_id' => $this->school->id,
        ]);
    }

    public function test_store_with_minimal_required_fields_creates_record(): void
    {
        $payload = [
            'type' => 2,
            'name' => 'Reference',
        ];

        $response = $this->post(route('setup-admin-store'), $payload);
        $response->assertStatus(302);

        $this->assertDatabaseHas('sm_setup_admins', [
            'type' => 2,
            'name' => 'Reference',
            'school_id' => $this->school->id,
        ]);
    }

    public function test_store_missing_required_type_fails_validation(): void
    {
        $payload = [
            'name' => 'No Type',
            'description' => 'Desc',
        ];

        $response = $this->from(route('setup-admin'))->post(route('setup-admin-store'), $payload);
        $response->assertStatus(302);
        $response->assertSessionHasErrors(['type']);
    }

    public function test_store_missing_required_name_fails_validation(): void
    {
        $payload = [
            'type' => 1,
            'name' => null,
        ];

        $response = $this->from(route('setup-admin'))->post(route('setup-admin-store'), $payload);
        $response->assertStatus(302);
        $response->assertSessionHasErrors(['name']);
    }

    public function test_store_with_name_exceeding_max_fails_validation(): void
    {
        $payload = [
            'type' => 1,
            'name' => str_repeat('a', 101),
        ];

        $response = $this->from(route('setup-admin'))->post(route('setup-admin-store'), $payload);
        $response->assertStatus(302);
        $response->assertSessionHasErrors(['name']);
    }

    public function test_show_displays_edit_view(): void
    {
        $record = SmSetupAdmin::factory()->create([
            'type' => 3,
            'name' => 'Existing',
            'school_id' => $this->school->id,
            'academic_id' => $this->academicYear->id,
        ]);

        $response = $this->get(route('setup-admin-edit', [$record->id]));
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.admin.setup_admin');
        $response->assertViewHas('admin_setup');
    }

    public function test_update_with_valid_data_updates_record(): void
    {
        $record = SmSetupAdmin::factory()->create([
            'type' => 1,
            'name' => 'Old Name',
            'description' => null,
            'school_id' => $this->school->id,
            'academic_id' => $this->academicYear->id,
        ]);

        $payload = [
            'type' => 2,
            'name' => 'New Name',
            'description' => 'Updated',
        ];

        $response = $this->put(route('setup-admin-update', [$record->id]), $payload);
        $response->assertStatus(302);
        $response->assertRedirect('setup-admin');

        $this->assertDatabaseHas('sm_setup_admins', [
            'id' => $record->id,
            'type' => 2,
            'name' => 'New Name',
        ]);
    }

    public function test_update_missing_required_name_fails_validation(): void
    {
        $record = SmSetupAdmin::factory()->create([
            'type' => 1,
            'name' => 'Keep',
            'school_id' => $this->school->id,
            'academic_id' => $this->academicYear->id,
        ]);

        $payload = [
            'type' => 1,
            'name' => null,
        ];

        $response = $this->from(route('setup-admin-edit', [$record->id]))
            ->put(route('setup-admin-update', [$record->id]), $payload);
        $response->assertStatus(302);
        $response->assertSessionHasErrors(['name']);
    }

    public function test_destroy_deletes_when_not_used(): void
    {
        $record = SmSetupAdmin::factory()->create([
            'type' => 1,
            'name' => 'To Delete',
            'school_id' => $this->school->id,
            'academic_id' => $this->academicYear->id,
        ]);

        $response = $this->get(route('setup-admin-delete', [$record->id]));
        $response->assertStatus(302);

        $this->assertDatabaseMissing('sm_setup_admins', [
            'id' => $record->id,
        ]);
    }
}
