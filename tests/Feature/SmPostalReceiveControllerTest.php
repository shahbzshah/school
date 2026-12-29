<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\User;
use App\Models\SmPostalReceive;
use Illuminate\Http\UploadedFile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;

class SmPostalReceiveControllerTest extends TestCase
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

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        if (!function_exists('generalSetting')) {
            function generalSetting() {
                return (object) [
                    'file_size' => 2048, // KB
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
                return false; // default to classic academic_id path for tests
            }
        }
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'from_title' => 'Sender Company',
            'reference_no' => 'REF-12345',
            'address' => '123 Street, City',
            'to_title' => 'Receiver Name',
            'date' => now()->format('Y-m-d'),
            'note' => 'Optional note here',
        ], $overrides);
    }

    public function test_index_requires_authentication()
    {
        $response = $this->get('/postal-receive');
        $response->assertRedirect('/login');
    }

    public function test_index_shows_view_when_authenticated()
    {
        $this->actingAs($this->user);
        $response = $this->get('/postal-receive');
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.admin.postal_receive');
    }

    public function test_store_fails_when_required_fields_missing_all()
    {
        $this->actingAs($this->user);
        $response = $this->post('/postal-receive', []);
        $response->assertSessionHasErrors([
            'from_title', 'reference_no', 'address', 'to_title'
        ]);
    }

    public function test_store_fails_when_some_required_fields_missing()
    {
        $this->actingAs($this->user);
        $payload = $this->validPayload([
            'from_title' => '',
            'address' => '',
        ]);
        $response = $this->post('/postal-receive', $payload);
        $response->assertSessionHasErrors(['from_title', 'address']);
    }

    public function test_store_fails_with_unsupported_file_extension()
    {
        $this->actingAs($this->user);
        $file = UploadedFile::fake()->create('malware.exe', 5, 'application/octet-stream');
        $payload = $this->validPayload(['file' => $file]);
        $response = $this->post('/postal-receive', $payload);
        $response->assertRedirect();
        $this->assertDatabaseCount('sm_postal_receives', 0);
    }

    public function test_store_succeeds_with_required_fields_only()
    {
        $this->actingAs($this->user);
        $payload = $this->validPayload([
            'note' => null,
            'file' => null,
        ]);
        $response = $this->post('/postal-receive', $payload);
        $response->assertRedirect();

        $this->assertDatabaseHas('sm_postal_receives', [
            'from_title' => 'Sender Company',
            'reference_no' => 'REF-12345',
            'to_title' => 'Receiver Name',
            'school_id' => $this->user->school_id,
        ]);
    }

    public function test_store_succeeds_with_allowed_file_upload()
    {
        $this->actingAs($this->user);
        $file = UploadedFile::fake()->create('document.pdf', 10, 'application/pdf');
        $payload = $this->validPayload(['file' => $file]);
        $response = $this->post('/postal-receive', $payload);
        $response->assertRedirect();

        $postal = SmPostalReceive::latest('id')->first();
        $this->assertNotNull($postal);
        $this->assertNotSame('', (string) $postal->file);
    }

    public function test_show_returns_edit_view_with_model()
    {
        $this->actingAs($this->user);
        $postal = SmPostalReceive::factory()->create([
            'school_id' => $this->user->school_id,
        ]);

        $response = $this->get("/postal-receive/{$postal->id}");
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.admin.postal_receive');
        $response->assertViewHas('postal_receive');
    }

    public function test_update_fails_when_required_fields_missing()
    {
        $this->actingAs($this->user);
        $postal = SmPostalReceive::factory()->create([
            'school_id' => $this->user->school_id,
        ]);

        $response = $this->put("/postal-receive/{$postal->id}", [
            'id' => $postal->id,
        ]);

        $response->assertSessionHasErrors([
            'from_title', 'reference_no', 'address', 'to_title', 'date'
        ]);
    }

    public function test_update_succeeds_with_valid_data_and_optional_file()
    {
        $this->actingAs($this->user);
        $postal = SmPostalReceive::factory()->create([
            'school_id' => $this->user->school_id,
        ]);
        $file = UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf');

        $payload = $this->validPayload([
            'id' => $postal->id,
            'file' => $file,
        ]);

        $response = $this->put("/postal-receive/{$postal->id}", $payload);
        $response->assertRedirect('/postal-receive');

        $this->assertDatabaseHas('sm_postal_receives', [
            'id' => $postal->id,
            'from_title' => 'Sender Company',
        ]);
    }

    public function test_delete_removes_postal_receive()
    {
        $this->actingAs($this->user);
        $postal = SmPostalReceive::factory()->create([
            'school_id' => $this->user->school_id,
        ]);

        $response = $this->post('/postal-receive-delete', ['id' => $postal->id]);
        $response->assertRedirect('/postal-receive');

        $this->assertDatabaseMissing('sm_postal_receives', [
            'id' => $postal->id,
        ]);
    }

    public function test_datatable_returns_json()
    {
        $this->actingAs($this->user);
        SmPostalReceive::factory()->count(2)->create([
            'school_id' => $this->user->school_id,
        ]);

        $response = $this->get('/postal-receive-datatable');
        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/json');
    }
}


