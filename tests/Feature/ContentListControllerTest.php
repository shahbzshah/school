<?php

namespace Tests\Feature;

use App\User;
use Modules\DownloadCenter\Entities\Content;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ContentListControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'role_id' => 1,
        ]);

        $this->actingAs($this->user);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');
    }

    public function test_list_all_contents()
    {
        $content = new Content();
        $content->youtube_link = 'https://youtube.com/watch?v=abc123';
        $content->save();

        $response = $this->get(route('download-center.content-list'));

        $response->assertStatus(200);
        $response->assertViewHas('contents');
    }

    public function test_store_content_with_file()
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->create('document.pdf', 200, 'application/pdf');

        $data = [
            'content_type_id' => 1,
            'content_file' => $file,
        ];

        $response = $this->post(route('download-center.content-list-save'), $data);

        $response->assertRedirect(route('download-center.content-list'));
        $this->assertDatabaseHas('contents', [
            'content_type_id' => 1,
        ]);
    }

    public function test_store_content_with_youtube_link()
    {
        $data = [
            'content_type_id' => 1,
            'youtube_link' => 'https://youtube.com/watch?v=abc123',
        ];

        $response = $this->post(route('download-center.content-list-save'), $data);

        $response->assertRedirect(route('download-center.content-list'));
        $this->assertDatabaseHas('contents', [
            'content_type_id' => 1,
        ]);
    }

    public function test_both_file_and_youtube_link_are_given()
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->create('document.pdf', 200, 'application/pdf');

        $data = [
            'content_type_id' => 1,
            'content_file' => $file,
            'youtube_link' => 'https://youtube.com/watch?v=abc123',
        ];

        $response = $this->post(route('download-center.content-list-save'), $data);
        $response->assertRedirect();
    }

    public function test_required_fields_are_missing()
    {
        $response = $this->post(route('download-center.content-list-save'), []);

        $response->assertSessionHasErrors(['content_type_id']);
    }

    public function test_update_content_with_file()
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->create('update.pdf', 200, 'application/pdf');

        $content = new Content();
        $content->file_name = 'old.pdf';
        $content->content_type_id = 1;
        $content->upload_file = null;
        $content->save();

        $data = [
            'content_id' => $content->id,
            'file_name' => $file->getClientOriginalName(),
            'content_type_id' => 1,
        ];

        $response = $this->post(route('download-center.content-list-update', $content->id), $data);

        $response->assertRedirect(route('download-center.content-list'));

        $this->assertDatabaseHas('contents', [
            'id' => $content->id,
            'file_name' => $file->getClientOriginalName(),
            'content_type_id' => 1,
        ]);
    }

    public function test_update_content_with_youtube_link()
    {

        $content = new Content();
        $content->file_name = 'placeholder.txt';
        $content->content_type_id = 1;
        $content->youtube_link = 'https://youtube.com/watch?v=xyz789';
        $content->save();

        $data = [
            'content_id' => $content->id,
            'file_name' => $content->file_name,
            'content_type_id' => 1,
            'youtube_link' => 'https://youtube.com/watch?v=xyz789',
        ];

        $response = $this->post(route('download-center.content-list-update', $content->id), $data);

        $response->assertRedirect(route('download-center.content-list'));

        $this->assertDatabaseHas('contents', [
            'id' => $content->id,
            'youtube_link' => 'https://youtube.com/watch?v=xyz789',
        ]);
    }


    public function test_update_with_invalid_data()
    {
        $content = new Content();
        $content->youtube_link =  'https://youtube.com/watch?v=xyz789';
        $content->save();

        $response = $this->post(route('download-center.content-list-update', $content->id), []);

        $response->assertSessionHasErrors(['content_type_id']);
    }

    public function test_delete_content()
    {
        $content = new Content();
        $content->youtube_link =  'https://youtube.com/watch?v=xyz789';
        $content->save();

        $response = $this->get(route('download-center.content-list-delete', $content->id));

        $response->assertRedirect(route('download-center.content-list'));
        $this->assertDatabaseMissing('contents', [
            'id' => $content->id,
        ]);
    }

    public function test_search_content_by_name()
    {
        $content = new Content();
        $content->file_name =  'SpecialDoc';
        $content->save();

        $response = $this->get(route('download-center.content-list-search', ['name' => 'SpecialDoc']));

        $response->assertStatus(200);
        $response->assertViewHas('contents');
    }

    public function test_search_name_is_empty()
    {
        $response = $this->get(route('download-center.content-list-search', ['name' => '']));

        $response->assertRedirect();
    }
}
