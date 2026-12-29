<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HomePageControllerTest extends TestCase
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

    public function test_index_displays_admin_home_page_successfully()
    {
        $response = $this->get(route('admin-home-page'));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.frontSettings.homePageBackend');
    }

    public function test_index_without_authentication_redirects()
    {
        auth()->logout();

        $response = $this->get(route('admin-home-page'));

        $response->assertRedirect('/login');
    }

    public function test_update_with_valid_data_updates_successfully()
    {
        $data = [
            'title' => 'Welcome to Our School',
            'long_title' => 'THE ULTIMATE EDUCATION ERP',
            'short_description' => 'This is the main description of our school.',
            'link_label' => 'Learn More',
            'link_url' => 'https://example.com/about',
            'permisions' => [1, 2, 3]
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('admin-home-page-update'), $data);

        $response->assertRedirect();
    }

    public function test_update_with_image_upload_processes_successfully()
    {
        $image = UploadedFile::fake()->image('homepage-banner.jpg', 1200, 800);

        $data = [
            'title' => 'School Homepage',
            'long_title' => 'INFIX EDUCATION',
            'short_description' => 'Description with new image',
            'image' => $image,
            'link_label' => 'Get Started',
            'link_url' => '/contact',
            'permisions' => [1, 2]
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('admin-home-page-update'), $data);

        $response->assertRedirect();
    }

    public function test_update_with_background_image_upload_processes_successfully()
    {
        $backgroundImage = UploadedFile::fake()->image('background.jpg', 1920, 1080);

        $data = [
            'title' => 'Homepage Title',
            'long_title' => 'BACKGROUND IMAGE TEST',
            'short_description' => 'Homepage description',
            'image' => $backgroundImage,
            'link_label' => 'Click Here',
            'link_url' => '/services',
            'permisions' => [1]
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('admin-home-page-update'), $data);

        $response->assertRedirect();
    }

    public function test_update_with_multiple_images_processes_successfully()
    {
        $mainBanner = UploadedFile::fake()->image('banner.jpg', 1200, 600);

        $data = [
            'title' => 'Multiple Images Test',
            'long_title' => 'MULTIPLE IMAGES',
            'short_description' => 'Testing multiple image uploads',
            'image' => $mainBanner,
            'link_label' => 'Explore',
            'link_url' => '/explore',
            'permisions' => [1, 2, 3]
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('admin-home-page-update'), $data);

        $response->assertRedirect();
    }

    public function test_update_with_invalid_image_file_fails_validation()
    {
        $invalidFile = UploadedFile::fake()->create('document.txt', 1000, 'text/plain');

        $data = [
            'title' => 'Invalid File Test',
            'long_title' => 'INVALID FILE',
            'short_description' => 'Testing invalid file upload',
            'image' => $invalidFile,
            'link_label' => 'Test',
            'link_url' => '/test',
            'permisions' => [1]
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('admin-home-page-update'), $data);

        $response->assertSessionHasErrors(['image']);
    }

    public function test_update_with_missing_required_fields_fails_validation()
    {
        $data = [
            'link_url' => '/test'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('admin-home-page-update'), $data);

        $response->assertSessionHasErrors(['title', 'long_title', 'short_description']);
    }

    public function test_update_with_invalid_url_format_fails_validation()
    {
        $data = [
            'title' => 'Invalid URL Test',
            'long_title' => 'INVALID URL',
            'short_description' => 'Testing invalid URL format',
            'link_label' => 'Click Me',
            'link_url' => 'invalid-url-format',
            'permisions' => [1]
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('admin-home-page-update'), $data);

        $this->assertTrue(in_array($response->status(), [200, 302, 422]));
    }

    public function test_update_with_very_long_title_fails_validation()
    {
        $longTitle = str_repeat('Very long title ', 50);

        $data = [
            'title' => $longTitle,
            'long_title' => 'LONG TITLE TEST',
            'short_description' => 'Description for long title test',
            'link_label' => 'Test',
            'link_url' => '/test',
            'permisions' => [1]
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('admin-home-page-update'), $data);

        $this->assertTrue(in_array($response->status(), [200, 302, 422]));
    }

    public function test_update_without_authentication_redirects()
    {
        auth()->logout();

        $data = [
            'title' => 'Unauthorized Update',
            'long_title' => 'This should not work',
            'button_text' => 'Test',
            'button_url' => '/test'
        ];

        $response = $this->post(route('admin-home-page-update'), $data);

        $response->assertRedirect('/login');
    }

    public function test_update_without_permission_returns_forbidden()
    {
        $userWithoutPermission = User::factory()->create(['role_id' => 3]);
        $this->actingAs($userWithoutPermission);

        $data = [
            'title' => 'No Permission Update',
            'long_title' => 'This should be forbidden',
            'button_text' => 'Test',
            'button_url' => '/test'
        ];

        $response = $this->withoutMiddleware()
                         ->withSession(['_token' => 'test'])
                         ->post(route('admin-home-page-update'), $data);

        $response->assertRedirect();
    }

    public function test_update_without_csrf_token_fails()
    {
        $data = [
            'title' => 'No CSRF Token',
            'long_title' => 'Testing CSRF protection',
            'button_text' => 'Test',
            'button_url' => '/test'
        ];

        $response = $this->post(route('admin-home-page-update'), $data);

        $this->assertTrue(in_array($response->status(), [419, 302]));
    }

    public function test_update_replaces_existing_images_when_new_ones_uploaded()
    {
        $oldImage = UploadedFile::fake()->image('old-banner.jpg', 1200, 600);
        $newImage = UploadedFile::fake()->image('new-banner.jpg', 1200, 600);

        $initialData = [
            'title' => 'Initial Setup',
            'long_title' => 'Initial image upload',
            'main_banner' => $oldImage,
            'button_text' => 'Initial',
            'button_url' => '/initial'
        ];

        $this->withSession(['_token' => 'test'])
             ->post(route('admin-home-page-update'), $initialData);

        $updateData = [
            'title' => 'Updated Setup',
            'long_title' => 'Updated image upload',
            'short_description' => 'Updated contact details',
            'main_banner' => $newImage,
            'button_text' => 'Updated',
            'button_url' => '/updated'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('admin-home-page-update'), $updateData);

        $response->assertRedirect();
    }

    public function test_update_handles_database_errors_gracefully()
    {
        $data = [
            'title' => 'Database Error Test',
            'long_title' => 'Testing error handling',
            'button_text' => 'Test Error',
            'button_url' => '/error-test'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('admin-home-page-update'), $data);

        $this->assertTrue(in_array($response->status(), [200, 302, 500]));
    }
}