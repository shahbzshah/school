<?php

namespace Tests\Feature;

use App\Models\SmAcademicYear;
use App\Models\SmGeneralSettings;
use App\Models\SmSchool;
use App\Models\SmTeacherUploadContent;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SmUploadContentControllerTest extends TestCase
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

    protected function validPayload(array $overrides = []): array
    {
        return array_merge([
            'content_title' => 'Algebra Basics',
            'content_type' => 'st',
            'available_for' => ['admin'],
            'upload_date' => '2025-01-01',
            'description' => 'Study material for algebra',
            'source_url' => 'https://example.com/material',
            'content_file' => UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf'),
        ], $overrides);
    }

    protected function createContent(array $overrides = []): SmTeacherUploadContent
    {
        $c = new SmTeacherUploadContent();
        $c->content_title = $overrides['content_title'] ?? 'Initial Content';
        $c->content_type = $overrides['content_type'] ?? 'st';
        $c->school_id = $this->school->id;
        $c->academic_id = $this->academicYear->id;
        $c->upload_date = '2025-01-01';
        $c->available_for_admin = $overrides['available_for_admin'] ?? 1;
        $c->description = $overrides['description'] ?? null;
        $c->source_url = $overrides['source_url'] ?? null;
        $c->upload_file = $overrides['upload_file'] ?? null;
        $c->created_by = $this->adminUser->id;
        $c->save();
        return $c;
    }

    public function test_index_page_loads(): void
    {
        $this->get(route('upload-content'))->assertStatus(200);
    }

    public function test_store_with_valid_data_creates_record(): void
    {
        $payload = $this->validPayload();
        $response = $this->post(route('save-upload-content'), $payload);
        $response->assertStatus(302);
        $this->assertDatabaseHas('sm_teacher_upload_contents', [
            'content_title' => 'Algebra Basics',
            'school_id' => $this->school->id,
        ]);
    }

    public function test_store_missing_required_title_fails(): void
    {
        $payload = $this->validPayload(['content_title' => null]);
        $response = $this->from(route('upload-content'))->post(route('save-upload-content'), $payload);
        $response->assertStatus(302);
        $response->assertSessionHasErrors(['content_title']);
    }

    public function test_store_student_available_requires_class_when_not_all_classes(): void
    {
        $payload = $this->validPayload([
            // Ensure array_search('student', ...) returns a truthy index (not 0)
            'available_for' => ['x', 'student'],
            // no all_classes, should require class
        ]);
        $response = $this->from(route('upload-content'))->post(route('save-upload-content'), $payload);
        $response->assertStatus(302);
        $response->assertSessionHasErrors(['class']);
    }

    public function test_view_and_edit_pages_load(): void
    {
        $content = $this->createContent();
        $this->get(route('upload-content-view', [$content->id]))->assertStatus(200);
        $this->get(route('upload-content-edit', [$content->id]))->assertStatus(200);
    }

    public function test_update_with_valid_data(): void
    {
        $content = $this->createContent();
        $payload = [
            'id' => $content->id,
            'content_title' => 'Updated Algebra',
            'content_type' => 'st',
            'available_for' => ['admin'],
            'upload_date' => '2025-02-01',
            // do not send content_file to avoid conditional requirement
        ];
        $response = $this->post(route('update-upload-content'), $payload);
        $response->assertStatus(302);
        $this->assertDatabaseHas('sm_teacher_upload_contents', [
            'id' => $content->id,
            'content_title' => 'Updated Algebra',
        ]);
    }

    public function test_delete_upload_content(): void
    {
        $content = $this->createContent();
        $response = $this->post(route('delete-upload-content'), ['id' => $content->id]);
        $response->assertStatus(302);
        $response->assertRedirect(route('upload-content'));
        $this->assertDatabaseMissing('sm_teacher_upload_contents', ['id' => $content->id]);
    }

    public function test_lists_pages_load(): void
    {
        $this->get(route('assignment-list'))->assertStatus(200);
        $this->get(route('study-metarial-list'))->assertStatus(200);
        $this->get(route('syllabus-list'))->assertStatus(200);
        $this->get(route('other-download-list'))->assertStatus(200);
    }
}


