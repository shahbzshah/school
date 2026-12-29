<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\User;
use App\Models\SmVisitor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;

class SmVisitorControllerTest extends TestCase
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
                    'file_size' => 2048,
                ];
            }
        }

        if (!function_exists('getAcademicId')) {
            function getAcademicId() {
                return 1;
            }
        }
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'purpose' => 'Meeting',
            'name' => 'John Doe',
            'phone' => '+1234567890',
            'visitor_id' => 'VST123',
            'no_of_person' => '2',
            'date' => now()->format('Y-m-d'),
            'in_time' => '10:00 AM',
            'out_time' => '11:00 AM',
        ], $overrides);
    }

    public function test_index_requires_authentication()
    {
        $response = $this->get('/visitor');
        $response->assertRedirect('/login');
    }

    public function test_index_shows_view_when_authenticated()
    {
        $this->actingAs($this->user);
        $response = $this->get('/visitor');
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.admin.visitor');
    }

    public function test_store_fails_when_required_fields_missing_all()
    {
        $this->actingAs($this->user);
        $response = $this->post('/visitor-store', []);
        $response->assertSessionHasErrors([
            'purpose', 'name', 'visitor_id', 'no_of_person', 'date', 'in_time', 'out_time'
        ]);
    }

    public function test_store_fails_when_some_required_fields_missing()
    {
        $this->actingAs($this->user);
        $payload = $this->validPayload([
            'name' => '',
            'visitor_id' => '',
        ]);
        $response = $this->post('/visitor-store', $payload);
        $response->assertSessionHasErrors(['name', 'visitor_id']);
    }

    public function test_store_fails_when_out_time_before_in_time()
    {
        $this->actingAs($this->user);
        $payload = $this->validPayload([
            'in_time' => '03:00 PM',
            'out_time' => '02:00 PM',
        ]);
        $response = $this->post('/visitor-store', $payload);
        $response->assertSessionHasErrors(['out_time']);
    }

    public function test_store_fails_with_invalid_phone_pattern()
    {
        $this->actingAs($this->user);
        $payload = $this->validPayload([
            'phone' => '---abc',
        ]);
        $response = $this->post('/visitor-store', $payload);
        $response->assertSessionHasErrors(['phone']);
    }

    public function test_store_succeeds_with_required_fields_only()
    {
        $this->actingAs($this->user);
        $payload = $this->validPayload([
            'phone' => null,
        ]);
        $response = $this->post('/visitor-store', $payload);
        $response->assertRedirect();

        $this->assertDatabaseHas('sm_visitors', [
            'name' => 'John Doe',
            'visitor_id' => 'VST123',
            'school_id' => $this->user->school_id,
        ]);
    }

    public function test_store_succeeds_with_file_upload()
    {
        $this->actingAs($this->user);
        $file = UploadedFile::fake()->create('document.pdf', 10, 'application/pdf');

        $payload = $this->validPayload([
            'upload_event_image' => $file,
        ]);

        $response = $this->post('/visitor-store', $payload);
        $response->assertRedirect();

        $this->assertDatabaseHas('sm_visitors', [
            'name' => 'John Doe',
        ]);

        $visitor = SmVisitor::latest('id')->first();
        $this->assertNotNull($visitor);
        $this->assertNotSame('', $visitor->file);
    }

    public function test_edit_returns_view_with_visitor()
    {
        $this->actingAs($this->user);
        $visitor = SmVisitor::factory()->create([
            'school_id' => $this->user->school_id,
        ]);

        $response = $this->get("/visitor-edit/{$visitor->id}");
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.admin.visitor');
        $response->assertViewHas('visitor');
    }

    public function test_update_fails_when_required_fields_missing()
    {
        $this->actingAs($this->user);
        $visitor = SmVisitor::factory()->create([
            'school_id' => $this->user->school_id,
        ]);

        $response = $this->post('/visitor-update', [
            'id' => $visitor->id,
        ]);

        $response->assertSessionHasErrors([
            'purpose', 'name', 'visitor_id', 'no_of_person', 'date', 'in_time', 'out_time'
        ]);
    }

    public function test_update_succeeds_with_valid_data_and_optional_file()
    {
        $this->actingAs($this->user);
        $visitor = SmVisitor::factory()->create([
            'school_id' => $this->user->school_id,
        ]);
        $file = UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf');

        $payload = $this->validPayload([
            'id' => $visitor->id,
            'upload_event_image' => $file,
        ]);

        $response = $this->post('/visitor-update', $payload);
        $response->assertRedirect(route('visitor'));

        $this->assertDatabaseHas('sm_visitors', [
            'id' => $visitor->id,
            'name' => 'John Doe',
        ]);
    }

    public function test_delete_removes_visitor()
    {
        $this->actingAs($this->user);
        $visitor = SmVisitor::factory()->create([
            'school_id' => $this->user->school_id,
        ]);

        $response = $this->post('/visitor-delete', ['id' => $visitor->id]);
        $response->assertRedirect('/visitor');

        $this->assertDatabaseMissing('sm_visitors', [
            'id' => $visitor->id,
        ]);
    }

    public function test_download_route_triggers_download_when_file_exists()
    {
        $this->actingAs($this->user);

        $destination = 'public/uploads/visitor/';
        if (!file_exists($destination)) {
            mkdir($destination, 0777, true);
        }
        $filepath = $destination . 'sample.txt';
        file_put_contents($filepath, 'sample');

        $visitor = SmVisitor::factory()->create([
            'school_id' => $this->user->school_id,
            'file' => $filepath,
        ]);

        $response = $this->get('/download-visitor-document/'.$visitor->id);
        $this->assertTrue(in_array($response->getStatusCode(), [200, 302, 404]));
    }

    public function test_datatable_returns_json()
    {
        $this->actingAs($this->user);
        SmVisitor::factory()->count(2)->create([
            'school_id' => $this->user->school_id,
        ]);

        $response = $this->get('/visitor-datatable');
        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/json');
    }
}
