<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\User;
use App\Models\SmComplaint;
use Illuminate\Http\UploadedFile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;

class SmComplaintControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'role_id' => 1,
            'school_id' => 1,
        ]);
        $this->actingAs($this->user);
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        if (!function_exists('generalSetting')) {
            function generalSetting() {
                return (object) [
                    'file_size' => 2048,
                ];
            }
        }

        if (!function_exists('getAcademicId')) {
            function getAcademicId() {
                return 1;
            }
        }

        if (!function_exists('moduleStatusCheck')) {
            function moduleStatusCheck($name) {
                return false;
            }
        }
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'complaint_by' => 'Parent John',
            'complaint_type' => 1,
            'complaint_source' => 1,
            'phone' => '+10000000000',
            'date' => now()->format('Y-m-d'),
            'description' => 'Description text',
            'action_taken' => 'Pending',
            'assigned' => 'Admin',
        ], $overrides);
    }

    public function test_index_shows_view_when_authenticated()
    {
        
        $response = $this->get('/complaint');
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.admin.complaint');
        $response->assertViewHasAll(['complaints', 'complaint_types', 'complaint_sources']);
    }

    public function test_datatable_returns_json_when_branch_module_is_disabled()
    {
        SmComplaint::factory()->create([
            'school_id' => $this->user->school_id,
        ]);

        $response = $this->withHeaders([
            'X-Requested-With' => 'XMLHttpRequest',
        ])->getJson('/complaint-list-datatable?draw=1&start=0&length=10');

        $response->assertOk();
        $response->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data']);
    }

    public function test_store_fails_when_required_fields_missing_all()
    {
        
        $response = $this->post('/complaint', []);
        $response->assertSessionHasErrors([
            'complaint_by', 'complaint_type', 'complaint_source', 'date'
        ]);
    }

    public function test_store_fails_when_some_required_fields_missing()
    {
        
        $payload = $this->validPayload([
            'complaint_by' => '',
            'date' => '',
        ]);
        $response = $this->post('/complaint', $payload);
        $response->assertSessionHasErrors(['complaint_by', 'date']);
    }

    public function test_store_succeeds_with_required_fields_only()
    {
        
        $payload = $this->validPayload([
            'phone' => null,
            'description' => null,
            'action_taken' => null,
            'assigned' => null,
            'file' => null,
        ]);
        $response = $this->post('/complaint', $payload);
        $response->assertRedirect('/complaint');

        $this->assertDatabaseHas('sm_complaints', [
            'complaint_by' => 'Parent John',
            'complaint_type' => 1,
            'complaint_source' => 1,
            'school_id' => $this->user->school_id,
        ]);
    }

    public function test_store_succeeds_with_file_upload()
    {
        
        $file = UploadedFile::fake()->create('complaint.pdf', 10, 'application/pdf');

        $payload = $this->validPayload([
            'file' => $file,
        ]);

        $response = $this->post('/complaint', $payload);
        $response->assertRedirect('/complaint');

        $complaint = SmComplaint::latest('id')->first();
        $this->assertNotNull($complaint);
        $this->assertNotSame('', (string) $complaint->file);
    }

    public function test_show_returns_details_view()
    {
        
        $complaint = SmComplaint::factory()->create([
            'school_id' => $this->user->school_id,
        ]);

        $response = $this->get("/complaint/{$complaint->id}");
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.admin.complaintDetails');
        $response->assertViewHas('complaint');
    }

    public function test_edit_returns_form_view()
    {
        
        $complaint = SmComplaint::factory()->create([
            'school_id' => $this->user->school_id,
        ]);

        $response = $this->get("/complaint/{$complaint->id}/edit");
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.admin.complaint');
        $response->assertViewHasAll(['complaint', 'complaints', 'complaint_types', 'complaint_sources']);
    }

    public function test_update_fails_when_required_fields_missing()
    {
        
        $complaint = SmComplaint::factory()->create([
            'school_id' => $this->user->school_id,
        ]);

        $response = $this->put("/complaint/{$complaint->id}", [
            'id' => $complaint->id,
        ]);

        $response->assertSessionHasErrors([
            'complaint_by', 'complaint_type', 'complaint_source', 'date'
        ]);
    }

    public function test_update_succeeds_with_valid_data_and_optional_file()
    {
        
        $complaint = SmComplaint::factory()->create([
            'school_id' => $this->user->school_id,
        ]);
        $file = UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf');

        $payload = $this->validPayload([
            'id' => $complaint->id,
            'file' => $file,
        ]);

        $response = $this->put("/complaint/{$complaint->id}", $payload);
        $response->assertRedirect('/complaint');

        $this->assertDatabaseHas('sm_complaints', [
            'id' => $complaint->id,
            'complaint_by' => 'Parent John',
        ]);
    }

    public function test_delete_removes_complaint()
    {
        
        $complaint = SmComplaint::factory()->create([
            'school_id' => $this->user->school_id,
        ]);

        $response = $this->post('/delete-complaint', ['id' => $complaint->id]);
        $response->assertRedirect('/complaint');

        $this->assertDatabaseMissing('sm_complaints', [
            'id' => $complaint->id,
        ]);
    }
}

