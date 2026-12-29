<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\User;
use App\Models\SmPostalDispatch;
use Illuminate\Http\UploadedFile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;

class SmPostalDispatchControllerTest extends TestCase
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
            'reference_no' => 'REF-67890',
            'address' => '456 Avenue, City',
            'to_title' => 'Receiver Person',
            'date' => now()->format('Y-m-d'),
            'note' => 'Dispatch note here',
        ], $overrides);
    }

    public function test_index_requires_authentication()
    {
        $response = $this->get('/postal-dispatch');
        $response->assertRedirect('/login');
    }

    public function test_index_shows_view_when_authenticated()
    {
        $this->actingAs($this->user);
        $response = $this->get('/postal-dispatch');
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.admin.postal_dispatch');
    }

    public function test_store_fails_when_required_fields_missing_all()
    {
        $this->actingAs($this->user);
        $response = $this->post('/postal-dispatch', []);
        $response->assertSessionHasErrors([
            'from_title', 'reference_no', 'address', 'to_title', 'note', 'date'
        ]);
    }

    public function test_store_fails_when_some_required_fields_missing()
    {
        $this->actingAs($this->user);
        $payload = $this->validPayload([
            'from_title' => '',
            'note' => '',
        ]);
        $response = $this->post('/postal-dispatch', $payload);
        $response->assertSessionHasErrors(['from_title', 'note']);
    }

    public function test_store_succeeds_with_required_fields_only()
    {
        $this->actingAs($this->user);
        // Controller expects 'image' on store (inconsistency with Request's 'file')
        $payload = $this->validPayload([
            'image' => null,
        ]);
        $response = $this->post('/postal-dispatch', $payload);
        $response->assertRedirect();

        $this->assertDatabaseHas('sm_postal_dispatches', [
            'from_title' => 'Sender Company',
            'reference_no' => 'REF-67890',
            'to_title' => 'Receiver Person',
            'school_id' => $this->user->school_id,
        ]);
    }

    public function test_store_succeeds_with_allowed_file_upload_using_image_key()
    {
        $this->actingAs($this->user);
        $file = UploadedFile::fake()->create('document.pdf', 10, 'application/pdf');
        $payload = $this->validPayload(['image' => $file]);
        $response = $this->post('/postal-dispatch', $payload);
        $response->assertRedirect();

        $dispatch = SmPostalDispatch::latest('id')->first();
        $this->assertNotNull($dispatch);
        $this->assertNotSame('', (string) $dispatch->file);
    }

    public function test_show_returns_edit_view_with_model()
    {
        $this->actingAs($this->user);
        $dispatch = SmPostalDispatch::factory()->create([
            'school_id' => $this->user->school_id,
        ]);

        $response = $this->get("/postal-dispatch/{$dispatch->id}");
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.admin.postal_dispatch');
        $response->assertViewHas('postal_dispatch');
    }

    public function test_update_fails_when_required_fields_missing()
    {
        $this->actingAs($this->user);
        $dispatch = SmPostalDispatch::factory()->create([
            'school_id' => $this->user->school_id,
        ]);

        $response = $this->put("/postal-dispatch/{$dispatch->id}", [
            'id' => $dispatch->id,
        ]);

        $response->assertSessionHasErrors([
            'from_title', 'reference_no', 'address', 'to_title', 'note', 'date'
        ]);
    }

    public function test_update_succeeds_with_valid_data_and_optional_file_key()
    {
        $this->actingAs($this->user);
        $dispatch = SmPostalDispatch::factory()->create([
            'school_id' => $this->user->school_id,
        ]);
        $file = UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf');

        // Controller expects 'file' on update
        $payload = $this->validPayload([
            'id' => $dispatch->id,
            'file' => $file,
        ]);

        $response = $this->put("/postal-dispatch/{$dispatch->id}", $payload);
        $response->assertRedirect('/postal-dispatch');

        $this->assertDatabaseHas('sm_postal_dispatches', [
            'id' => $dispatch->id,
            'from_title' => 'Sender Company',
        ]);
    }

    public function test_delete_removes_postal_dispatch()
    {
        $this->actingAs($this->user);
        $dispatch = SmPostalDispatch::factory()->create([
            'school_id' => $this->user->school_id,
        ]);

        $response = $this->post('/postal-dispatch-delete', ['id' => $dispatch->id]);
        $response->assertRedirect('/postal-dispatch');

        $this->assertDatabaseMissing('sm_postal_dispatches', [
            'id' => $dispatch->id,
        ]);
    }

    public function test_datatable_returns_json()
    {
        $this->actingAs($this->user);
        SmPostalDispatch::factory()->count(2)->create([
            'school_id' => $this->user->school_id,
        ]);

        $response = $this->get('/postal-dispatch-datatable');
        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/json');
    }
}


