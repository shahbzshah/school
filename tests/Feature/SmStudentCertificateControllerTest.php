<?php

namespace Tests\Feature;

use App\Models\SmAcademicYear;
use App\Models\SmGeneralSettings;
use App\Models\SmSchool;
use App\Models\SmStudentCertificate;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SmStudentCertificateControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $school;
    protected $academicYear;
    protected $adminUser;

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
            'file_size' => 5,
        ]);
        session()->put('sessionId', $this->academicYear->id);

        $this->adminUser = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'role_id' => 1,
            'school_id' => $this->school->id,
        ]);
        $this->actingAs($this->adminUser);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');
    }

    private function createCertificate(array $overrides = []): SmStudentCertificate
    {
        $certificate = new SmStudentCertificate();
        $certificate->school_id = $overrides['school_id'] ?? $this->school->id;
        $certificate->academic_id = $overrides['academic_id'] ?? $this->academicYear->id;
        $certificate->name = $overrides['name'] ?? 'Test Cert';
        $certificate->layout = $overrides['layout'] ?? 'landscape';
        $certificate->body_font_size = $overrides['body_font_size'] ?? 12;
        $certificate->height = $overrides['height'] ?? 740;
        $certificate->width = $overrides['width'] ?? 990;
        $certificate->file = $overrides['file'] ?? null;
        $certificate->default_for = $overrides['default_for'] ?? null;
        $certificate->active_status = $overrides['active_status'] ?? 1;
        $certificate->save();
        return $certificate;
    }

    protected function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Achievement Certificate',
            'header_left_text' => 'Header Left',
            'date' => '2025-01-01',
            'body' => 'This is a demo certificate body.',
            'footer_left_text' => 'Left foot',
            'footer_center_text' => 'Center foot',
            'footer_right_text' => 'Right foot',
            'student_photo' => 1,
            'file' => UploadedFile::fake()->create('cert.png', 10, 'image/png'),
            'body_font_family' => 'Open Sans',
            'layout' => 'landscape',
            'body_font_size' => 12,
            'height' => 740,
            'width' => 990,
        ], $overrides);
    }

    public function test_index_page_loads(): void
    {
        $this->get(route('student-certificate'))->assertStatus(200);
    }

    public function test_store_with_valid_data_creates_record(): void
    {
        $payload = $this->validPayload();

        $response = $this->from(route('student-certificate'))->post(route('student-certificate-store'), $payload);
        $response->assertStatus(302);

        $this->assertDatabaseHas('sm_student_certificates', [
            'name' => 'Achievement Certificate',
            'school_id' => $this->school->id,
        ]);
    }

    public function test_store_missing_required_name_fails_validation(): void
    {
        $payload = $this->validPayload([
            'name' => null,
        ]);

        $response = $this->from(route('student-certificate'))->post(route('student-certificate-store'), $payload);
        $response->assertStatus(302);
        $response->assertSessionHasErrors(['name']);
    }

    public function test_store_missing_multiple_required_fields_fails_validation(): void
    {
        $payload = $this->validPayload([
            'layout' => null,
            'body_font_size' => null,
            'height' => null,
            'width' => null,
        ]);

        $response = $this->from(route('student-certificate'))->post(route('student-certificate-store'), $payload);
        $response->assertStatus(302);
        $response->assertSessionHasErrors(['layout', 'body_font_size', 'height', 'width']);
    }

    public function test_update_with_valid_data(): void
    {
        $certificate = $this->createCertificate([
            'name' => 'Old Name',
            'file' => null,
        ]);

        $this->get(route('student-certificate-edit', [$certificate->id]))->assertStatus(200);

        $payload = $this->validPayload([
            'id' => $certificate->id,
            'name' => 'Updated Certificate',
        ]);
        unset($payload['file']);

        $response = $this->put(route('student-certificate-update', [$certificate->id]), $payload);
        $response->assertStatus(302);
        $response->assertRedirect('student-certificate');

        $this->assertDatabaseHas('sm_student_certificates', [
            'id' => $certificate->id,
            'name' => 'Updated Certificate',
        ]);
    }

    public function test_update_missing_required_fields_fails_validation(): void
    {
        $certificate = $this->createCertificate([
            'name' => 'Valid Name',
        ]);

        $payload = $this->validPayload([
            'id' => $certificate->id,
            'name' => null,
            'layout' => null,
        ]);

        $response = $this->from(route('student-certificate-edit', [$certificate->id]))
            ->put(route('student-certificate-update', [$certificate->id]), $payload);
        $response->assertStatus(302);
        $response->assertSessionHasErrors(['name', 'layout']);
    }

    public function test_destroy_deletes_record(): void
    {
        $certificate = $this->createCertificate([
            'name' => 'To Delete',
            'file' => null,
        ]);

        $response = $this->delete(route('student-certificate-delete', [$certificate->id]));
        $response->assertStatus(302);
        $response->assertRedirect('student-certificate');

        $this->assertDatabaseMissing('sm_student_certificates', [
            'id' => $certificate->id,
        ]);
    }

    public function test_generate_pages_and_search(): void
    {
        $this->get(route('generate_certificate'))->assertStatus(200);

        // With no filters
        $resp = $this->post(route('generate_certificate_search'), []);
        $resp->assertStatus(200);
    }

    public function test_set_and_reset_default_certificate(): void
    {
        $certificate = $this->createCertificate([
            'name' => 'Default Toggle',
            'default_for' => null,
        ]);

        $this->get(route('student-certificate-set-default', [$certificate->id, 'course']))->assertStatus(302);
        $this->assertDatabaseHas('sm_student_certificates', [
            'id' => $certificate->id,
            'default_for' => 'course',
        ]);

        $this->get(route('student-certificate-reset-default', [$certificate->id]))->assertStatus(302);
        $this->assertDatabaseHas('sm_student_certificates', [
            'id' => $certificate->id,
            'default_for' => null,
        ]);
    }
}
