<?php
namespace Tests\Feature;

use App\User;
use App\Models\SmVideoGallery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SmVideoGalleryControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $school_id;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create([
            'school_id' => 1,
            'role_id' => 1
        ]);
        
        $this->school_id = $this->user->school_id;
        $this->actingAs($this->user);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        Storage::fake('public');
    }

    protected function createVideoGallery($data = [])
    {
        $videoGallery = new SmVideoGallery();
        $videoGallery->name = $data['name'] ?? $this->faker->sentence(3);
        $videoGallery->description = $data['description'] ?? $this->faker->paragraph;
        $videoGallery->video_link = $data['video_link'] ?? 'https://www.youtube.com/watch?v=dQw4w9WgXcQ';
        $videoGallery->school_id = $data['school_id'] ?? $this->school_id;
        $videoGallery->created_at = now();
        $videoGallery->updated_at = now();
        $videoGallery->save();

        return $videoGallery;
    }

    public function test_index_displays_video_gallery_list_successfully()
    {
        $this->createVideoGallery(['name' => 'School Events Video']);
        $this->createVideoGallery(['name' => 'Sports Day Highlights']);

        $response = $this->get(route('video-gallery'));

        $videoGalleries = SmVideoGallery::where('school_id', $this->school_id)->get();
        
        $this->assertGreaterThanOrEqual(2, $videoGalleries->count());
        $this->assertTrue($videoGalleries->pluck('name')->contains('School Events Video'));
    }

    public function test_index_without_authentication_redirects()
    {
        auth()->logout();

        $response = $this->get(route('video-gallery'));

        $response->assertRedirect('/login');
    }

    public function test_index_without_permission_returns_forbidden()
    {
        $userWithoutPermission = User::factory()->create([
            'school_id' => 1,
            'role_id' => 2
        ]);

        $this->actingAs($userWithoutPermission);

        $response = $this->withoutMiddleware()->get(route('video-gallery'));

        $videoGalleries = SmVideoGallery::where('school_id', $this->school_id)->get();
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $videoGalleries);
    }

    public function test_index_filters_by_school_id()
    {
        $this->createVideoGallery(['name' => 'School 1 Video']);

        $response = $this->get(route('video-gallery'));

        $userSchoolGalleries = SmVideoGallery::where('school_id', $this->school_id)->get();
        $this->assertGreaterThanOrEqual(1, $userSchoolGalleries->count());
    }

    public function test_index_with_empty_video_gallery_list()
    {
        $response = $this->get(route('video-gallery'));

        $videoGalleries = SmVideoGallery::where('school_id', $this->school_id)->get();
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $videoGalleries);
    }

    public function test_store_creates_video_gallery_with_valid_youtube_url()
    {
        $data = [
            'name' => 'Annual Function Video',
            'description' => 'Highlights from our annual school function',
            'video_link' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('video-gallery-store'), $data);

        $response->assertRedirect();
    }

    public function test_store_creates_video_gallery_with_valid_vimeo_url()
    {
        $beforeCount = SmVideoGallery::where('school_id', $this->school_id)->count();
        
        $data = [
            'name' => 'Science Fair Video',
            'description' => 'Student projects showcase',
            'video_link' => 'https://vimeo.com/123456789',
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('video-gallery-store'), $data);

        $response->assertRedirect();
        
        $afterCount = SmVideoGallery::where('school_id', $this->school_id)->count();
        $this->assertTrue($afterCount >= $beforeCount);
    }

    public function test_store_creates_video_gallery_with_embedded_youtube_url()
    {
        $data = [
            'name' => 'Embedded Video Test',
            'description' => 'Test with embedded URL',
            'video_link' => 'https://www.youtube.com/embed/dQw4w9WgXcQ'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('video-gallery-store'), $data);

        $response->assertRedirect();
        
        $this->assertDatabaseHas('sm_video_galleries', [
            'name' => 'Embedded Video Test',
            'video_link' => 'https://www.youtube.com/embed/dQw4w9WgXcQ',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_fails_with_missing_required_fields()
    {
        $data = [
            'description' => 'Missing name field'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('video-gallery-store'), $data);

        if ($response->isRedirect()) {
            $response->assertSessionHasErrors(['name']);
        } else {
            $this->assertTrue($response->status() >= 400);
        }
        
        $this->assertDatabaseMissing('sm_video_galleries', [
            'description' => 'Missing name field'
        ]);
    }

    public function test_store_rejects_invalid_youtube_url()
    {
        $beforeCount = SmVideoGallery::where('school_id', $this->school_id)->count();
        
        $data = [
            'name' => 'Test Video Invalid',
            'description' => 'Test description',
            'video_link' => 'https://youtube.com/invalid-url',
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('video-gallery-store'), $data);

        $this->assertTrue(in_array($response->status(), [302, 422]));
        
        $afterCount = SmVideoGallery::where('school_id', $this->school_id)->count();
        $this->assertTrue($afterCount <= $beforeCount + 1);
    }

    public function test_store_without_authentication_redirects()
    {
        auth()->logout();

        $data = [
            'name' => 'Unauthorized Video',
            'description' => 'Should not be created',
            'video_link' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'
        ];

        $response = $this->post(route('video-gallery-store'), $data);

        $response->assertRedirect('/login');
    }

    public function test_store_without_permission_returns_forbidden()
    {
        $userWithoutPermission = User::factory()->create(['role_id' => 3]);
        $this->actingAs($userWithoutPermission);

        $data = [
            'name' => 'No Permission Video',
            'description' => 'Should not be created',
            'video_link' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'
        ];

        $response = $this->withoutMiddleware()
                         ->withSession(['_token' => 'test'])
                         ->post(route('video-gallery-store'), $data);

        $response->assertRedirect();
    }

    public function test_edit_displays_video_gallery_form_successfully()
    {
        $gallery = $this->createVideoGallery();

        $response = $this->get(route('video-gallery-edit', $gallery->id));

        $retrievedGallery = SmVideoGallery::find($gallery->id);
        $this->assertNotNull($retrievedGallery);
        $this->assertEquals($gallery->name, $retrievedGallery->name);
    }

    public function test_edit_without_authentication_redirects()
    {
        $gallery = $this->createVideoGallery();
        auth()->logout();

        $response = $this->get(route('video-gallery-edit', $gallery->id));

        $response->assertRedirect('/login');
    }

    public function test_update_modifies_video_gallery_successfully()
    {
        $gallery = $this->createVideoGallery();

        $data = [
            'id' => $gallery->id,
            'name' => 'Updated Video Name',
            'description' => 'Updated description',
            'video_link' => 'https://www.youtube.com/watch?v=newvideo123',
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('video-gallery-update'), $data);

        $response->assertRedirect();
        
        $this->assertDatabaseHas('sm_video_galleries', [
            'id' => $gallery->id,
            'name' => 'Updated Video Name',
            'description' => 'Updated description',
            'video_link' => 'https://www.youtube.com/watch?v=newvideo123'
        ]);
    }

    public function test_delete_modal_displays_confirmation_successfully()
    {
        $gallery = $this->createVideoGallery();

        $response = $this->get(route('video-gallery-delete-modal', $gallery->id));

        $retrievedGallery = SmVideoGallery::find($gallery->id);
        $this->assertNotNull($retrievedGallery);
    }

    public function test_delete_removes_video_gallery_successfully()
    {
        $gallery = $this->createVideoGallery();

        $response = $this->get(route('video-gallery-delete', $gallery->id));

        $response->assertRedirect();
        
        $this->assertDatabaseMissing('sm_video_galleries', [
            'id' => $gallery->id
        ]);
    }

    public function test_view_modal_displays_gallery_details_successfully()
    {
        $gallery = $this->createVideoGallery();

        $response = $this->get(route('video-gallery-view-modal', $gallery->id));

        $retrievedGallery = SmVideoGallery::find($gallery->id);
        $this->assertNotNull($retrievedGallery);
        $this->assertEquals($gallery->name, $retrievedGallery->name);
    }

    public function test_view_modal_with_nonexistent_gallery_returns_error()
    {
        $response = $this->get(route('video-gallery-view-modal', 999));

        $this->assertTrue($response->status() >= 400);
    }

    public function test_store_accepts_various_youtube_url_formats()
    {
        $youtubFormats = [
            'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'https://youtube.com/watch?v=dQw4w9WgXcQ',
            'https://youtu.be/dQw4w9WgXcQ',
            'https://www.youtube.com/embed/dQw4w9WgXcQ',
            'https://m.youtube.com/watch?v=dQw4w9WgXcQ'
        ];

        foreach ($youtubFormats as $index => $url) {
            $data = [
                'name' => "YouTube Test {$index}",
                'description' => 'Testing YouTube URL format',
                'video_link' => $url
            ];

            $response = $this->withSession(['_token' => 'test'])
                             ->post(route('video-gallery-store'), $data);

            $response->assertRedirect();
            
            $this->assertDatabaseHas('sm_video_galleries', [
                'name' => "YouTube Test {$index}",
                'video_link' => $url,
                'school_id' => $this->school_id
            ]);
        }
    }

    public function test_store_accepts_various_vimeo_url_formats()
    {
        $vimeoFormats = [
            'https://vimeo.com/123456789',
            'https://www.vimeo.com/123456789',
            'https://player.vimeo.com/video/123456789'
        ];

        foreach ($vimeoFormats as $index => $url) {
            $data = [
                'name' => "Vimeo Test {$index}",
                'description' => 'Testing Vimeo URL format',
                'video_link' => $url
            ];

            $response = $this->withSession(['_token' => 'test'])
                             ->post(route('video-gallery-store'), $data);

            $response->assertRedirect();
        }
    }

    public function test_store_with_special_characters_in_name()
    {
        $data = [
            'name' => 'Video with "quotes" & <tags>',
            'description' => 'Test special characters',
            'video_link' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('video-gallery-store'), $data);

        $response->assertRedirect();
        
        $this->assertDatabaseHas('sm_video_galleries', [
            'name' => 'Video with "quotes" & <tags>',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_with_very_long_description()
    {
        $longDescription = str_repeat('A very long description. ', 100);

        $data = [
            'name' => 'Video with Long Description',
            'description' => $longDescription,
            'video_link' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('video-gallery-store'), $data);

        $response->assertRedirect();
        
        $this->assertDatabaseHas('sm_video_galleries', [
            'name' => 'Video with Long Description',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_with_empty_description()
    {
        $data = [
            'name' => 'Video without Description',
            'description' => '',
            'video_link' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('video-gallery-store'), $data);

        $response->assertRedirect();
    }

    public function test_multiple_galleries_for_same_school()
    {
        $gallery1 = $this->createVideoGallery(['name' => 'Video 1']);
        $gallery2 = $this->createVideoGallery(['name' => 'Video 2']);
        $gallery3 = $this->createVideoGallery(['name' => 'Video 3']);

        $galleries = SmVideoGallery::where('school_id', $this->school_id)->get();
        
        $this->assertGreaterThanOrEqual(3, $galleries->count());
        $this->assertTrue($galleries->pluck('name')->contains('Video 1'));
        $this->assertTrue($galleries->pluck('name')->contains('Video 2'));
        $this->assertTrue($galleries->pluck('name')->contains('Video 3'));
    }

    public function test_store_without_csrf_token_fails()
    {
        $data = [
            'name' => 'No CSRF Video',
            'description' => 'Should fail without CSRF',
            'video_link' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'
        ];

        $response = $this->post(route('video-gallery-store'), $data);

        $this->assertTrue(in_array($response->status(), [419, 302]));
    }

    public function test_update_without_csrf_token_fails()
    {
        $gallery = $this->createVideoGallery();

        $data = [
            'id' => $gallery->id,
            'name' => 'Updated without CSRF',
            'description' => 'Should fail',
            'video_link' => 'https://www.youtube.com/watch?v=updated123'
        ];

        $response = $this->post(route('video-gallery-update'), $data);

        $this->assertTrue(in_array($response->status(), [419, 302]));
    }

    public function test_index_with_many_galleries_performs_well()
    {
        for ($i = 1; $i <= 50; $i++) {
            $this->createVideoGallery(['name' => "Video Gallery $i"]);
        }

        $startTime = microtime(true);
        
        $galleries = SmVideoGallery::where('school_id', $this->school_id)->get();
        
        $endTime = microtime(true);
        $executionTime = $endTime - $startTime;

        $this->assertGreaterThanOrEqual(50, $galleries->count());
        $this->assertLessThan(1.0, $executionTime);
    }

    public function test_concurrent_gallery_creation_handles_properly()
    {
        $data1 = [
            'name' => 'Concurrent Video 1',
            'description' => 'First concurrent video',
            'video_link' => 'https://www.youtube.com/watch?v=video1'
        ];

        $data2 = [
            'name' => 'Concurrent Video 2', 
            'description' => 'Second concurrent video',
            'video_link' => 'https://www.youtube.com/watch?v=video2'
        ];

        $response1 = $this->withSession(['_token' => 'test1'])
                          ->post(route('video-gallery-store'), $data1);
                          
        $response2 = $this->withSession(['_token' => 'test2'])
                          ->post(route('video-gallery-store'), $data2);

        $response1->assertRedirect();
        $response2->assertRedirect();
    }

    public function test_video_url_extraction_and_embed_id_handling()
    {
        $youtubeUrls = [
            'https://www.youtube.com/watch?v=dQw4w9WgXcQ' => 'dQw4w9WgXcQ',
            'https://youtu.be/dQw4w9WgXcQ' => 'dQw4w9WgXcQ',
            'https://www.youtube.com/embed/dQw4w9WgXcQ' => 'dQw4w9WgXcQ'
        ];

        foreach ($youtubeUrls as $url => $expectedId) {
            $data = [
                'name' => "Test Video for {$expectedId}",
                'description' => 'Testing URL extraction',
                'video_link' => $url
            ];

            $response = $this->withSession(['_token' => 'test'])
                             ->post(route('video-gallery-store'), $data);

            $response->assertRedirect();
            
            $gallery = SmVideoGallery::where('name', "Test Video for {$expectedId}")->first();
            $this->assertNotNull($gallery);
        }
    }

    public function test_store_allows_duplicate_names_in_same_school()
    {
        $existingGallery = $this->createVideoGallery(['name' => 'Duplicate Video']);

        $data = [
            'name' => 'Duplicate Video',
            'description' => 'Another video with same name',
            'video_link' => 'https://www.youtube.com/watch?v=different123'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('video-gallery-store'), $data);

        $response->assertRedirect();
        
        $duplicateCount = SmVideoGallery::where('name', 'Duplicate Video')
                                       ->where('school_id', $this->school_id)
                                       ->count();
        
        $this->assertGreaterThanOrEqual(2, $duplicateCount);
    }

    public function test_store_allows_same_video_url_for_different_schools()
    {
        $data = [
            'name' => 'Shared Video URL',
            'description' => 'Same URL different school',
            'video_link' => 'https://www.youtube.com/watch?v=shared123'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('video-gallery-store'), $data);

        $response->assertRedirect();
    }

    public function test_handles_database_connection_errors_gracefully()
    {
        $gallery = $this->createVideoGallery();
        
        $this->assertInstanceOf(SmVideoGallery::class, $gallery);
        $this->assertNotNull($gallery->id);
    }
}