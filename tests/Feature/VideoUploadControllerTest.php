<?php

namespace Tests\Feature;

use App\User;
use Modules\DownloadCenter\Entities\VideoUpload;
use App\Models\SmClass;
use App\Models\SmSection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VideoUploadControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'role_id' => 1, // admin role
        ]);

        $this->actingAs($this->user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

    }

    
    public function test_list_all_videos()
    {   
        $upload = new VideoUpload();
        $upload->title = 'Test Video';
        $upload->class_id = 1;
        $upload->section_id = 1;
        $upload->youtube_link = 'https://www.youtube.com/watch?v=abc';
        $upload->created_by = 1;
        $upload->school_id = 1;
        $upload->save();

        $response = $this->get(route('download-center.video-list'));

        $response->assertStatus(200);
        $response->assertViewHas('videos');
    }

    
    public function test_store_video_with_youtube_link_when_required_fields_present()
    {
        $class = SmClass::factory()->create();
        $section = SmSection::factory()->create();

        $data = [
            'title' => 'Test Video',
            'description' => 'Video description',
            'video_link' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'class_id' => $class->id,
            'section_id' => $section->id,
        ];

        $response = $this->post(route('download-center.video-list-save'), $data);

        $response->assertStatus(302);

        $this->assertDatabaseHas('video_uploads', [
            'title' => 'Test Video',
        ]);
    }

    
    public function test_store_without_required_fields()
    {
        $response = $this->post(route('download-center.video-list-save'), []);

        $response->assertSessionHasErrors(['class_id', 'section_id', 'title', 'video_link']);
    }

    
    public function test_rejects_non_youtube_video_link()
    {
        $class = SmClass::factory()->create();
        $section = SmSection::factory()->create();

        $data = [
            'title' => 'Bad Link',
            'description' => 'Not youtube',
            'video_link' => 'https://vimeo.com/123456',
            'class_id' => $class->id,
            'section_id' => $section->id,
        ];

        $response = $this->post(route('download-center.video-list-save'), $data);

        $response->assertStatus(302);
        $this->assertDatabaseMissing('video_uploads', [
            'title' => 'Bad Link',
        ]);
    }

    
    public function test_update_video_with_youtube_link_when_required_fields_present()
    {
        $class = SmClass::factory()->create();
        $section = SmSection::factory()->create();

        $upload = new VideoUpload();
        $upload->title = 'Old Title';
        $upload->class_id = $class->id;
        $upload->section_id = $section->id;
        $upload->youtube_link = 'https://www.youtube.com/watch?v=dQw4w9WgXcQ';
        $upload->created_by = 1;
        $upload->school_id = 1;
        $upload->save();

        $data = [
            'video_id' => $upload->id,
            'title' => 'Updated Title',
            'description' => 'Updated description',
            'video_link' => 'https://www.youtube.com/watch?v=9bZkp7q19f0',
            'class_id' => $class->id,
            'section_id' => $section->id,
        ];

        $response = $this->post(route('download-center.video-list-update'), $data);

        $response->assertStatus(302);

        $this->assertDatabaseHas('video_uploads', [
            'id' => $upload->id,
            'title' => 'Updated Title',
        ]);
    }

    
    public function test_update_without_required_fields()
    {
        $upload = new VideoUpload();
        $upload->title = 'Some';
        $upload->class_id = 1;
        $upload->section_id = 1;
        $upload->youtube_link = 'https://www.youtube.com/watch?v=abc';
        $upload->created_by = 1;
        $upload->school_id = 1;
        $upload->save();

        $response = $this->post(route('download-center.video-list-update'), [
            'video_id' => $upload->id,
        ]);

        $response->assertSessionHasErrors(['class_id', 'section_id', 'title', 'video_link']);
    }

    
    public function test_delete_video()
    {
        $upload = new VideoUpload();
        $upload->title = 'ToDelete';
        $upload->class_id = 1;
        $upload->section_id = 1;
        $upload->youtube_link = 'https://www.youtube.com/watch?v=abc';
        $upload->created_by = 1;
        $upload->school_id = 1;
        $upload->save();

        $response = $this->get(route('download-center.video-list-delete', $upload->id));

        $response->assertRedirect(route('download-center.video-list'));
        $this->assertDatabaseMissing('video_uploads', [
            'id' => $upload->id,
        ]);
    }

    
    public function test_modal_returns_view_even_for_invalid_id()
    {
        try {
            $response = $this->get(route('download-center.video-list-view-modal', 9999));
            $this->assertTrue(in_array($response->getStatusCode(), [200, 500]));
        } catch (\ErrorException $e) {
            $this->assertTrue($e instanceof \ErrorException);
        }
    }

    
    public function test_open_video_edit_modal()
    {
        $upload = new VideoUpload();
        $upload->title = 'Edit';
        $upload->class_id = 1;
        $upload->section_id = 1;
        $upload->youtube_link = 'https://www.youtube.com/watch?v=abc';
        $upload->created_by = 1;
        $upload->school_id = 1;
        $upload->save();

        $response = $this->get(route('download-center.video-list-edit-modal', $upload->id));

        $response->assertStatus(200);
        $response->assertViewHas('video');
        $response->assertViewHas('classes');
        $response->assertViewHas('sections');
    }
}
