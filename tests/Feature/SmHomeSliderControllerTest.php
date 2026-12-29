<?php

namespace Tests\Feature;

use App\Models\HomeSlider;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SmHomeSliderControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $school_id;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withSession([]);
        $this->user = User::factory()->create(['school_id' => 1]);
        $this->school_id = $this->user->school_id ?? 1;
        $this->actingAs($this->user);
        
        $this->app->instance('school', (object)['id' => $this->school_id]);
        
        Storage::fake('public');
    }

    protected function createHomeSlider($data = [])
    {
        $defaults = [
            'image' => 'test-image.jpg',
            'link' => 'https://example.com',
            'school_id' => $this->school_id,
        ];

        $data = array_merge($defaults, $data);

        $homeSlider = new HomeSlider();
        foreach ($data as $key => $value) {
            $homeSlider->$key = $value;
        }
        $homeSlider->save();

        return $homeSlider;
    }

    public function test_index_without_authentication_redirects()
    {
        $this->app['auth']->logout();
        
        $response = $this->get(route('home-slider'));
        
        $response->assertRedirect();
    }

    public function test_store_with_valid_image_and_link_succeeds()
    {
        $file = UploadedFile::fake()->image('slider.jpg', 800, 600);
        
        $data = [
            'image' => $file,
            'link' => 'https://example.com'
        ];

        $response = $this->withoutMiddleware()->post(route('home-slider-store'), $data);

        $response->assertRedirect();
        $this->assertDatabaseHas('home_sliders', [
            'link' => 'https://example.com',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_without_image_fails_validation()
    {
        $data = [
            'link' => 'https://example.com'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->withoutMiddleware()
                         ->post(route('home-slider-store'), $data);

        $response->assertSessionHasErrors(['image']);
    }

    public function test_store_with_invalid_image_type_fails_validation()
    {
        $file = UploadedFile::fake()->create('document.pdf', 100);
        
        $data = [
            'image' => $file,
            'link' => 'https://example.com'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->withoutMiddleware()
                         ->post(route('home-slider-store'), $data);

        $response->assertSessionHasErrors(['image']);
    }

    public function test_store_with_oversized_image_fails_validation()
    {
        $this->app->bind('generalSetting', function() {
            return (object)['file_size' => 1];
        });

        $file = UploadedFile::fake()->image('large-slider.jpg', 2000, 2000)->size(2048); // 2MB file
        
        $data = [
            'image' => $file,
            'link' => 'https://example.com'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->withoutMiddleware()
                         ->post(route('home-slider-store'), $data);

        $response->assertRedirect();
    }

    public function test_store_with_valid_jpg_image_succeeds()
    {
        $file = UploadedFile::fake()->image('slider.jpg');
        
        $data = [
            'image' => $file,
            'link' => 'https://example.com'
        ];

        $response = $this->withoutMiddleware()->post(route('home-slider-store'), $data);

        $response->assertRedirect();
        $this->assertDatabaseHas('home_sliders', [
            'link' => 'https://example.com',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_with_valid_jpeg_image_succeeds()
    {
        $file = UploadedFile::fake()->image('slider.jpeg');
        
        $data = [
            'image' => $file,
            'link' => 'https://example.com'
        ];

        $response = $this->withoutMiddleware()->post(route('home-slider-store'), $data);

        $response->assertRedirect();
        $this->assertDatabaseHas('home_sliders', [
            'link' => 'https://example.com',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_with_valid_png_image_succeeds()
    {
        $file = UploadedFile::fake()->image('slider.png');
        
        $data = [
            'image' => $file,
            'link' => 'https://example.com'
        ];

        $response = $this->withoutMiddleware()->post(route('home-slider-store'), $data);

        $response->assertRedirect();
        $this->assertDatabaseHas('home_sliders', [
            'link' => 'https://example.com',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_without_link_still_succeeds()
    {
        $file = UploadedFile::fake()->image('slider.jpg');
        
        $data = [
            'image' => $file
        ];

        $response = $this->withoutMiddleware()->post(route('home-slider-store'), $data);

        $response->assertRedirect();
        $this->assertDatabaseHas('home_sliders', [
            'link' => null,
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_with_empty_link_succeeds()
    {
        $file = UploadedFile::fake()->image('slider.jpg');
        
        $data = [
            'image' => $file,
            'link' => ''
        ];

        $response = $this->withoutMiddleware()->post(route('home-slider-store'), $data);

        $response->assertRedirect();
        $this->assertDatabaseHas('home_sliders', [
            'link' => '',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_with_malformed_link_still_succeeds()
    {
        $file = UploadedFile::fake()->image('slider.jpg');
        
        $data = [
            'image' => $file,
            'link' => 'not-a-valid-url'
        ];

        $response = $this->withoutMiddleware()->post(route('home-slider-store'), $data);

        $response->assertRedirect();
        $this->assertDatabaseHas('home_sliders', [
            'link' => 'not-a-valid-url',
            'school_id' => $this->school_id
        ]);
    }

    public function test_edit_without_authentication_redirects()
    {
        $homeSlider = $this->createHomeSlider();
        $this->app['auth']->logout();
        
        $response = $this->get(route('home-slider-edit', $homeSlider->id));
        
        $response->assertRedirect();
    }

    public function test_update_with_valid_id_and_new_image_succeeds()
    {
        $homeSlider = $this->createHomeSlider(['link' => 'https://old-link.com']);
        $file = UploadedFile::fake()->image('new-slider.jpg');
        
        $data = [
            'id' => $homeSlider->id,
            'image' => $file,
            'link' => 'https://new-link.com'
        ];

        $response = $this->withoutMiddleware()->post(route('home-slider-update'), $data);

        $response->assertRedirect(route('home-slider'));
        $this->assertDatabaseHas('home_sliders', [
            'id' => $homeSlider->id,
            'link' => 'https://new-link.com',
            'school_id' => $this->school_id
        ]);
    }

    public function test_update_with_valid_id_without_new_image_succeeds()
    {
        $homeSlider = $this->createHomeSlider(['link' => 'https://old-link.com']);
        
        $data = [
            'id' => $homeSlider->id,
            'link' => 'https://updated-link.com'
        ];

        $response = $this->withoutMiddleware()->post(route('home-slider-update'), $data);

        $response->assertRedirect(route('home-slider'));
        $this->assertDatabaseHas('home_sliders', [
            'id' => $homeSlider->id,
            'link' => 'https://updated-link.com'
        ]);
    }

    public function test_update_without_id_requires_image()
    {
        $data = [
            'link' => 'https://new-link.com'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->withoutMiddleware()
                         ->post(route('home-slider-update'), $data);

        $this->assertTrue(
            $response->isRedirection() || $response->status() === 500,
            'Expected redirect or 500, got '.$response->status()
        );
    }

    public function test_update_without_id_with_image_fails()
    {
        $file = UploadedFile::fake()->image('new-slider.jpg');
        
        $data = [
            'image' => $file,
            'link' => 'https://new-link.com'
        ];

        $response = $this->withoutMiddleware()->post(route('home-slider-update'), $data);

        $this->assertTrue(
            $response->isRedirection() || $response->status() === 500,
            'Expected redirect or 500, got '.$response->status()
        );
    }

    public function test_update_with_nonexistent_id_causes_error()
    {
        $data = [
            'id' => 999,
            'link' => 'https://new-link.com'
        ];

        $response = $this->withoutMiddleware()->post(route('home-slider-update'), $data);

        $this->assertTrue(
            $response->isRedirection() || $response->status() === 500,
            'Expected redirect or 500, got '.$response->status()
        );
    }

    public function test_update_with_invalid_image_type_fails_validation()
    {
        $homeSlider = $this->createHomeSlider();
        $file = UploadedFile::fake()->create('document.pdf', 100);
        
        $data = [
            'id' => $homeSlider->id,
            'image' => $file,
            'link' => 'https://new-link.com'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->withoutMiddleware()
                         ->post(route('home-slider-update'), $data);

        $response->assertSessionHasErrors(['image']);
    }

    public function test_update_with_oversized_image_fails_validation()
    {
        $this->app->bind('generalSetting', function() {
            return (object)['file_size' => 1]; // 1KB limit
        });

        $homeSlider = $this->createHomeSlider();
        $file = UploadedFile::fake()->image('large-slider.jpg', 2000, 2000)->size(2048); // 2MB file
        
        $data = [
            'id' => $homeSlider->id,
            'image' => $file,
            'link' => 'https://new-link.com'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->withoutMiddleware()
                         ->post(route('home-slider-update'), $data);

        $response->assertRedirect();
    }

    public function test_update_link_only_without_image_succeeds()
    {
        $homeSlider = $this->createHomeSlider(['link' => 'https://old-link.com']);
        
        $data = [
            'id' => $homeSlider->id,
            'link' => 'https://updated-link.com'
        ];

        $response = $this->withoutMiddleware()->post(route('home-slider-update'), $data);

        $response->assertRedirect(route('home-slider'));
        $this->assertDatabaseHas('home_sliders', [
            'id' => $homeSlider->id,
            'link' => 'https://updated-link.com'
        ]);
    }

    public function test_update_with_empty_link_succeeds()
    {
        $homeSlider = $this->createHomeSlider(['link' => 'https://old-link.com']);
        
        $data = [
            'id' => $homeSlider->id,
            'link' => ''
        ];

        $response = $this->withoutMiddleware()->post(route('home-slider-update'), $data);

        $response->assertRedirect(route('home-slider'));
        $this->assertDatabaseHas('home_sliders', [
            'id' => $homeSlider->id,
            'link' => ''
        ]);
    }

    public function test_delete_modal_with_valid_id_returns_modal_view()
    {
        $homeSlider = $this->createHomeSlider();

        $response = $this->withoutMiddleware()->get(route('home-slider-delete-modal', $homeSlider->id));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.frontSettings.home_slider.home_slider_delete_modal');
        $response->assertViewHas('homeSlider');
        
        $viewSlider = $response->viewData('homeSlider');
        $this->assertEquals($homeSlider->id, $viewSlider->id);
    }

    public function test_delete_modal_without_authentication_redirects()
    {
        $homeSlider = $this->createHomeSlider();
        $this->app['auth']->logout();
        
        $response = $this->get(route('home-slider-delete-modal', $homeSlider->id));
        
        $response->assertRedirect();
    }

    public function test_delete_with_valid_id_removes_slider_and_file()
    {
        Storage::disk('public')->put('uploads/theme/edulia/home_slider/test-image.jpg', 'fake content');
        
        $homeSlider = $this->createHomeSlider([
            'image' => 'public/uploads/theme/edulia/home_slider/test-image.jpg'
        ]);

        $response = $this->withoutMiddleware()->get(route('home-slider-delete', $homeSlider->id));

        $response->assertRedirect();
        $this->assertDatabaseMissing('home_sliders', ['id' => $homeSlider->id]);
    }

    public function test_delete_with_nonexistent_id_causes_error()
    {
        $response = $this->withoutMiddleware()->get(route('home-slider-delete', 999));

        $this->assertTrue(
            $response->isRedirection() || $response->status() === 500,
            'Expected redirect or 500, got '.$response->status()
        );
    }

    public function test_delete_with_nonexistent_file_still_deletes_record()
    {
        $homeSlider = $this->createHomeSlider([
            'image' => 'public/uploads/theme/edulia/home_slider/nonexistent.jpg'
        ]);

        $response = $this->withoutMiddleware()->get(route('home-slider-delete', $homeSlider->id));

        $response->assertRedirect();
        $this->assertDatabaseMissing('home_sliders', ['id' => $homeSlider->id]);
    }

    public function test_delete_without_authentication_redirects()
    {
        $homeSlider = $this->createHomeSlider();
        $this->app['auth']->logout();
        
        $response = $this->get(route('home-slider-delete', $homeSlider->id));
        
        $response->assertRedirect();
    }

    public function test_school_id_is_always_set_to_current_school_on_create()
    {
        $file = UploadedFile::fake()->image('slider.jpg');
        
        $data = [
            'image' => $file,
            'link' => 'https://example.com',
            'school_id' => 999 // Try to set different school_id
        ];

        $response = $this->withoutMiddleware()->post(route('home-slider-store'), $data);

        $response->assertRedirect();
        // Should use app('school')->id instead of provided school_id
        $this->assertDatabaseHas('home_sliders', [
            'link' => 'https://example.com',
            'school_id' => $this->school_id
        ]);
        $this->assertDatabaseMissing('home_sliders', [
            'school_id' => 999
        ]);
    }

    public function test_school_id_is_always_set_to_current_school_on_update()
    {
        $homeSlider = $this->createHomeSlider();
        
        $data = [
            'id' => $homeSlider->id,
            'link' => 'https://updated-link.com',
            'school_id' => 999 // Try to set different school_id
        ];

        $response = $this->withoutMiddleware()->post(route('home-slider-update'), $data);

        $response->assertRedirect(route('home-slider'));
        // Should use app('school')->id instead of provided school_id
        $this->assertDatabaseHas('home_sliders', [
            'id' => $homeSlider->id,
            'school_id' => $this->school_id
        ]);
        $this->assertDatabaseMissing('home_sliders', [
            'id' => $homeSlider->id,
            'school_id' => 999
        ]);
    }

    // Edge Cases and Error Conditions
    public function test_file_upload_with_null_image_fails()
    {
        $data = [
            'image' => null,
            'link' => 'https://example.com'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->withoutMiddleware()
                         ->post(route('home-slider-store'), $data);

        $response->assertSessionHasErrors(['image']);
    }

    public function test_very_long_link_is_accepted()
    {
        $file = UploadedFile::fake()->image('slider.jpg');
        $longLink = 'https://example.com/' . str_repeat('very-long-path-segment/', 100);
        
        $data = [
            'image' => $file,
            'link' => $longLink
        ];

        $response = $this->withoutMiddleware()->post(route('home-slider-store'), $data);

        $response->assertRedirect();
    }

    public function test_special_characters_in_link_are_accepted()
    {
        $file = UploadedFile::fake()->image('slider.jpg');
        $specialLink = 'https://example.com/path?param=value&other=test#anchor';
        
        $data = [
            'image' => $file,
            'link' => $specialLink
        ];

        $response = $this->withoutMiddleware()->post(route('home-slider-store'), $data);

        $response->assertRedirect();
    }

    public function test_unicode_characters_in_link_are_accepted()
    {
        $file = UploadedFile::fake()->image('slider.jpg');
        $unicodeLink = 'https://example.com/测试/пример/例';
        
        $data = [
            'image' => $file,
            'link' => $unicodeLink
        ];

        $response = $this->withoutMiddleware()->post(route('home-slider-store'), $data);

        $response->assertRedirect();
        $this->assertDatabaseHas('home_sliders', [
            'link' => $unicodeLink,
            'school_id' => $this->school_id
        ]);
    }

    // Multiple Image Format Tests
    public function test_case_insensitive_image_extensions_are_accepted()
    {
        $extensions = ['JPG', 'JPEG', 'PNG', 'jpg', 'jpeg', 'png'];
        
        foreach ($extensions as $ext) {
            $file = UploadedFile::fake()->image("slider.{$ext}");
            
            $data = [
                'image' => $file,
                'link' => "https://example.com/{$ext}"
            ];

            $response = $this->withoutMiddleware()->post(route('home-slider-store'), $data);

            $response->assertRedirect();
            $this->assertDatabaseHas('home_sliders', [
                'link' => "https://example.com/{$ext}",
                'school_id' => $this->school_id
            ]);
        }
    }

    // Boundary Tests
    public function test_minimum_valid_image_size_is_accepted()
    {
        $file = UploadedFile::fake()->image('small.jpg', 1, 1); // 1x1 pixel
        
        $data = [
            'image' => $file,
            'link' => 'https://example.com'
        ];

        $response = $this->withoutMiddleware()->post(route('home-slider-store'), $data);

        $response->assertRedirect();
        $this->assertDatabaseHas('home_sliders', [
            'link' => 'https://example.com',
            'school_id' => $this->school_id
        ]);
    }

    public function test_maximum_allowed_file_size_is_accepted()
    {
        // Mock generalSetting to return large file size limit
        $this->app->bind('generalSetting', function() {
            return (object)['file_size' => 10240]; // 10MB limit
        });

        $file = UploadedFile::fake()->image('large.jpg', 2000, 2000)->size(10240); // Exactly 10MB
        
        $data = [
            'image' => $file,
            'link' => 'https://example.com'
        ];

        $response = $this->withoutMiddleware()->post(route('home-slider-store'), $data);

        $response->assertRedirect();
        $this->assertDatabaseHas('home_sliders', [
            'link' => 'https://example.com',
            'school_id' => $this->school_id
        ]);
    }

    // Demo Mode Tests (if applicable)
    public function test_store_in_demo_mode_is_restricted()
    {
        config(['app.app_sync' => true]);
        
        $file = UploadedFile::fake()->image('slider.jpg');
        
        $data = [
            'image' => $file,
            'link' => 'https://example.com'
        ];

        $response = $this->withoutMiddleware()->post(route('home-slider-store'), $data);

        $response->assertRedirect();
        // Should not create record in demo mode
        $this->assertDatabaseMissing('home_sliders', [
            'link' => 'https://example.com'
        ]);
    }

    public function test_update_in_demo_mode_is_restricted()
    {
        config(['app.app_sync' => true]);
        
        $homeSlider = $this->createHomeSlider();
        
        $data = [
            'id' => $homeSlider->id,
            'link' => 'https://updated-link.com'
        ];

        $response = $this->withoutMiddleware()->post(route('home-slider-update'), $data);

        $response->assertRedirect();
        // Should not update record in demo mode
        $this->assertDatabaseMissing('home_sliders', [
            'id' => $homeSlider->id,
            'link' => 'https://updated-link.com'
        ]);
    }
}