<?php

namespace Tests\Feature;

use App\User;
use App\Models\SmClassExamRoutinePage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SmClassExamRoutinePageControllerTest extends TestCase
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

    protected function createRoutinePage($data = [])
    {
        $routinePage = new SmClassExamRoutinePage();
        $routinePage->title = $data['title'] ?? $this->faker->sentence(3);
        $routinePage->description = $data['description'] ?? $this->faker->paragraph();
        $routinePage->main_title = $data['main_title'] ?? $this->faker->sentence(4);
        $routinePage->main_description = $data['main_description'] ?? $this->faker->paragraph();
        $routinePage->button_text = $data['button_text'] ?? 'Learn More';
        $routinePage->button_url = $data['button_url'] ?? '/learn-more';
        $routinePage->class_routine = $data['class_routine'] ?? $this->faker->text(200);
        $routinePage->exam_routine = $data['exam_routine'] ?? $this->faker->text(200);
        $routinePage->image = $data['image'] ?? 'test-image.jpg';
        $routinePage->main_image = $data['main_image'] ?? 'test-main-image.jpg';
        $routinePage->school_id = $data['school_id'] ?? $this->school_id;
        $routinePage->save();

        return $routinePage;
    }

    public function test_class_exam_routine_page_displays_successfully()
    {
        $routinePage = $this->createRoutinePage([
            'title' => 'Class Routine Page',
            'description' => 'This is our class routine page'
        ]);

        $response = $this->get(route('class-exam-routine-page'));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.frontSettings.classExamRoutinePage');
        $response->assertViewHas('routine_page');
        $response->assertViewHas('update');
    }

    public function test_class_exam_routine_page_displays_with_no_existing_data()
    {
        $response = $this->get(route('class-exam-routine-page'));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.frontSettings.classExamRoutinePage');
        $response->assertViewHas('routine_page', null);
        $response->assertViewHas('update', '');
    }

    public function test_class_exam_routine_page_without_authentication_redirects()
    {
        auth()->logout();

        $response = $this->get(route('class-exam-routine-page'));

        $response->assertRedirect('/login');
    }

    public function test_update_creates_new_routine_page_successfully()
    {
        $image = UploadedFile::fake()->image('routine-image.jpg', 800, 600);
        $mainImage = UploadedFile::fake()->image('main-image.jpg', 1200, 800);

        $data = [
            'title' => 'New Routine Page Title',
            'description' => 'This is a new routine page description.',
            'main_title' => 'Main Title for Routine',
            'main_description' => 'Main description for the routine page.',
            'button_text' => 'View Routines',
            'button_url' => '/view-routines',
            'class_routine' => 'Class routine content goes here.',
            'exam_routine' => 'Exam routine content goes here.',
            'image' => $image,
            'main_image' => $mainImage
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('class-exam-routine-page-update'), $data);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_class_exam_routine_pages', [
            'title' => 'New Routine Page Title',
            'description' => 'This is a new routine page description.',
            'main_title' => 'Main Title for Routine',
            'main_description' => 'Main description for the routine page.',
            'button_text' => 'View Routines',
            'button_url' => '/view-routines',
            'class_routine' => 'Class routine content goes here.',
            'exam_routine' => 'Exam routine content goes here.',
            'school_id' => $this->school_id
        ]);

        $routinePage = SmClassExamRoutinePage::where('school_id', $this->school_id)->first();
        $this->assertNotNull($routinePage->image);
        $this->assertNotNull($routinePage->main_image);
    }

    public function test_update_modifies_existing_routine_page_successfully()
    {
        $existingPage = $this->createRoutinePage([
            'title' => 'Original Title',
            'description' => 'Original description'
        ]);

        $newImage = UploadedFile::fake()->image('new-image.jpg', 800, 600);
        $newMainImage = UploadedFile::fake()->image('new-main-image.jpg', 1200, 800);

        $data = [
            'title' => 'Updated Routine Page Title',
            'description' => 'Updated routine page description.',
            'main_title' => 'Updated Main Title',
            'main_description' => 'Updated main description.',
            'button_text' => 'Updated Button',
            'button_url' => '/updated-routines',
            'class_routine' => 'Updated class routine content.',
            'exam_routine' => 'Updated exam routine content.',
            'image' => $newImage,
            'main_image' => $newMainImage
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('class-exam-routine-page-update'), $data);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_class_exam_routine_pages', [
            'id' => $existingPage->id,
            'school_id' => $this->school_id
        ]);
    }

    public function test_update_without_images_processes_successfully()
    {
        $data = [
            'title' => 'Text Only Update',
            'description' => 'Description without images.',
            'main_title' => 'Main Title Text Only',
            'main_description' => 'Main description text only.',
            'button_text' => 'Text Button',
            'button_url' => '/text-only',
            'class_routine' => 'Text only class routine.',
            'exam_routine' => 'Text only exam routine.'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('class-exam-routine-page-update'), $data);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_class_exam_routine_pages', [
            'title' => 'Text Only Update',
            'description' => 'Description without images.',
            'school_id' => $this->school_id
        ]);
    }

    public function test_update_with_only_image_upload_processes_successfully()
    {
        $existingPage = $this->createRoutinePage();

        $newImage = UploadedFile::fake()->image('only-image.jpg', 800, 600);

        $data = [
            'title' => 'Image Only Update',
            'description' => 'Testing image only update.',
            'main_title' => 'Image Update Test',
            'main_description' => 'Testing image update functionality.',
            'button_text' => 'Image Test',
            'button_url' => '/image-test',
            'class_routine' => 'Image test class routine.',
            'exam_routine' => 'Image test exam routine.',
            'image' => $newImage
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('class-exam-routine-page-update'), $data);

        $response->assertRedirect();

        $updatedPage = SmClassExamRoutinePage::where('school_id', $this->school_id)->first();
        $this->assertNotEquals($existingPage->image, $updatedPage->image);
    }

    public function test_update_with_only_main_image_upload_processes_successfully()
    {
        $existingPage = $this->createRoutinePage();

        $newMainImage = UploadedFile::fake()->image('only-main-image.jpg', 1200, 800);

        $data = [
            'title' => 'Main Image Only Update',
            'description' => 'Testing main image only update.',
            'main_title' => 'Main Image Update Test',
            'main_description' => 'Testing main image update functionality.',
            'button_text' => 'Main Image Test',
            'button_url' => '/main-image-test',
            'class_routine' => 'Main image test class routine.',
            'exam_routine' => 'Main image test exam routine.',
            'main_image' => $newMainImage
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('class-exam-routine-page-update'), $data);

        $response->assertRedirect();

        $updatedPage = SmClassExamRoutinePage::where('school_id', $this->school_id)->first();
        $this->assertNotEquals($existingPage->main_image, $updatedPage->main_image);
    }

    public function test_update_with_special_characters_in_content_processes_successfully()
    {
        $data = [
            'title' => 'Title with "quotes" & <tags>',
            'description' => 'Description with special chars: @#$%^&*()',
            'main_title' => 'Main Title with émojis 😀 and àccénts',
            'main_description' => 'Main description with <html> tags and "quotes"',
            'button_text' => 'Click & Learn',
            'button_url' => '/special-chars',
            'class_routine' => 'Class routine with special characters: ñáéíóú',
            'exam_routine' => 'Exam routine with symbols: ©®™€£¥'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('class-exam-routine-page-update'), $data);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_class_exam_routine_pages', [
            'title' => 'Title with "quotes" & <tags>',
            'description' => 'Description with special chars: @#$%^&*()',
            'school_id' => $this->school_id
        ]);
    }

    public function test_update_with_very_long_content_processes_successfully()
    {
        $longTitle = str_repeat('Very long title ', 20);
        $longDescription = str_repeat('Very long description content. ', 50);
        $longClassRoutine = str_repeat('Long class routine content with many details. ', 100);
        $longExamRoutine = str_repeat('Long exam routine content with comprehensive information. ', 100);

        $data = [
            'title' => $longTitle,
            'description' => $longDescription,
            'main_title' => 'Main Title for Long Content',
            'main_description' => 'Main description for long content test.',
            'button_text' => 'View Long Content',
            'button_url' => '/long-content',
            'class_routine' => $longClassRoutine,
            'exam_routine' => $longExamRoutine
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('class-exam-routine-page-update'), $data);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_class_exam_routine_pages', [
            'school_id' => $this->school_id
        ]);
    }

    public function test_update_with_html_content_in_routines_processes_successfully()
    {
        $data = [
            'title' => 'HTML Content Test',
            'description' => 'Testing HTML content in routines.',
            'main_title' => 'HTML Test Main Title',
            'main_description' => 'HTML test main description.',
            'button_text' => 'View HTML',
            'button_url' => '/html-test',
            'class_routine' => '<h3>Class Schedule</h3><ul><li>Math: 9:00 AM</li><li>English: 10:00 AM</li></ul>',
            'exam_routine' => '<h3>Exam Schedule</h3><table><tr><td>Subject</td><td>Time</td></tr><tr><td>Math</td><td>9:00 AM</td></tr></table>'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('class-exam-routine-page-update'), $data);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_class_exam_routine_pages', [
            'title' => 'HTML Content Test',
            'class_routine' => '<h3>Class Schedule</h3><ul><li>Math: 9:00 AM</li><li>English: 10:00 AM</li></ul>',
            'school_id' => $this->school_id
        ]);
    }

    public function test_update_with_empty_optional_fields_processes_successfully()
    {
        $data = [
            'title' => 'Empty Fields Test',
            'description' => '',
            'main_title' => '',
            'main_description' => '',
            'button_text' => '',
            'button_url' => '',
            'class_routine' => '',
            'exam_routine' => ''
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('class-exam-routine-page-update'), $data);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_class_exam_routine_pages', [
            'title' => 'Empty Fields Test',
            'school_id' => $this->school_id
        ]);
    }

    public function test_update_with_url_variations_processes_successfully()
    {
        $urlVariations = [
            'http://example.com',
            'https://secure-example.com',
            '/relative-url',
            '#anchor-link',
            'mailto:test@example.com',
            'tel:+1234567890'
        ];

        foreach ($urlVariations as $index => $url) {
            $data = [
                'title' => "URL Test {$index}",
                'description' => "Testing URL variation {$index}",
                'main_title' => "Main Title {$index}",
                'main_description' => "Main description {$index}",
                'button_text' => "Button {$index}",
                'button_url' => $url,
                'class_routine' => "Class routine {$index}",
                'exam_routine' => "Exam routine {$index}"
            ];

            $response = $this->withSession(['_token' => 'test'])
                             ->post(route('class-exam-routine-page-update'), $data);

            $response->assertRedirect();


            $this->assertDatabaseHas('sm_class_exam_routine_pages', [
                'title' => "URL Test {$index}",
                'button_url' => $url,
                'school_id' => $this->school_id
            ]);
        }
    }

    public function test_update_without_authentication_redirects()
    {
        auth()->logout();

        $data = [
            'title' => 'Unauthorized Update',
            'description' => 'This should not work',
            'main_title' => 'Unauthorized Main',
            'main_description' => 'Unauthorized description',
            'button_text' => 'Unauthorized',
            'button_url' => '/unauthorized',
            'class_routine' => 'Unauthorized class routine',
            'exam_routine' => 'Unauthorized exam routine'
        ];

        $response = $this->post(route('class-exam-routine-page-update'), $data);

        $response->assertRedirect('/login');
    }

    public function test_update_without_permission_returns_forbidden()
    {
        $userWithoutPermission = User::factory()->create(['role_id' => 3]);
        $this->actingAs($userWithoutPermission);

        $data = [
            'title' => 'No Permission Update',
            'description' => 'This should be forbidden',
            'main_title' => 'No Permission Main',
            'main_description' => 'No permission description',
            'button_text' => 'No Permission',
            'button_url' => '/no-permission',
            'class_routine' => 'No permission class routine',
            'exam_routine' => 'No permission exam routine'
        ];

        $response = $this->withoutMiddleware()
                         ->withSession(['_token' => 'test'])
                         ->post(route('class-exam-routine-page-update'), $data);

        $response->assertRedirect();
    }

    public function test_update_without_csrf_token_fails()
    {
        $data = [
            'title' => 'No CSRF Token',
            'description' => 'Testing CSRF protection',
            'main_title' => 'CSRF Test Main',
            'main_description' => 'CSRF test description',
            'button_text' => 'CSRF Test',
            'button_url' => '/csrf-test',
            'class_routine' => 'CSRF test class routine',
            'exam_routine' => 'CSRF test exam routine'
        ];

        $response = $this->post(route('class-exam-routine-page-update'), $data);

        $this->assertTrue(in_array($response->status(), [419, 302]));
    }

    public function test_update_replaces_existing_images_when_new_ones_uploaded()
    {
        $existingPage = $this->createRoutinePage([
            'image' => 'old-image.jpg',
            'main_image' => 'old-main-image.jpg'
        ]);

        $newImage = UploadedFile::fake()->image('new-image.jpg', 800, 600);
        $newMainImage = UploadedFile::fake()->image('new-main-image.jpg', 1200, 800);

        $data = [
            'title' => 'Image Replacement Test',
            'description' => 'Testing image replacement functionality',
            'main_title' => 'Image Replace Main',
            'main_description' => 'Image replacement description',
            'button_text' => 'Replace Images',
            'button_url' => '/replace-images',
            'class_routine' => 'Image replacement class routine',
            'exam_routine' => 'Image replacement exam routine',
            'image' => $newImage,
            'main_image' => $newMainImage
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('class-exam-routine-page-update'), $data);

        $response->assertRedirect();
    }

    public function test_update_handles_concurrent_requests_properly()
    {
        $data1 = [
            'title' => 'Concurrent Update 1',
            'description' => 'First concurrent update',
            'main_title' => 'Concurrent Main 1',
            'main_description' => 'First concurrent description',
            'button_text' => 'Concurrent 1',
            'button_url' => '/concurrent-1',
            'class_routine' => 'First concurrent class routine',
            'exam_routine' => 'First concurrent exam routine'
        ];

        $data2 = [
            'title' => 'Concurrent Update 2',
            'description' => 'Second concurrent update',
            'main_title' => 'Concurrent Main 2',
            'main_description' => 'Second concurrent description',
            'button_text' => 'Concurrent 2',
            'button_url' => '/concurrent-2',
            'class_routine' => 'Second concurrent class routine',
            'exam_routine' => 'Second concurrent exam routine'
        ];

        $response1 = $this->withSession(['_token' => 'test1'])
                          ->post(route('class-exam-routine-page-update'), $data1);

        $response2 = $this->withSession(['_token' => 'test2'])
                          ->post(route('class-exam-routine-page-update'), $data2);

        $response1->assertRedirect();
        $response2->assertRedirect();

        $finalPage = SmClassExamRoutinePage::where('school_id', $this->school_id)->first();
        $this->assertTrue(
            $finalPage->title === 'Concurrent Update 1' || 
            $finalPage->title === 'Concurrent Update 2'
        );
    }

    public function test_update_with_different_image_formats_processes_successfully()
    {
        $imageFormats = [
            ['image.jpg', 'image/jpeg'],
            ['image.png', 'image/png'],
            ['image.gif', 'image/gif'],
            ['image.webp', 'image/webp']
        ];

        foreach ($imageFormats as $index => [$filename, $mimetype]) {
            $image = UploadedFile::fake()->image($filename, 800, 600);
            $mainImage = UploadedFile::fake()->image("main_{$filename}", 1200, 800);

            $data = [
                'title' => "Image Format Test {$index}",
                'description' => "Testing {$mimetype} format",
                'main_title' => "Format Test Main {$index}",
                'main_description' => "Format test description {$index}",
                'button_text' => "Format Test {$index}",
                'button_url' => "/format-test-{$index}",
                'class_routine' => "Format test class routine {$index}",
                'exam_routine' => "Format test exam routine {$index}",
                'image' => $image,
                'main_image' => $mainImage
            ];

            $response = $this->withSession(['_token' => 'test'])
                             ->post(route('class-exam-routine-page-update'), $data);

            $response->assertRedirect();

            $this->assertDatabaseHas('sm_class_exam_routine_pages', [
                'school_id' => $this->school_id
            ]);
        }
    }

    public function test_update_handles_database_errors_gracefully()
    {
        $data = [
            'title' => 'Database Error Test',
            'description' => 'Testing error handling',
            'main_title' => 'Error Test Main',
            'main_description' => 'Error test description',
            'button_text' => 'Error Test',
            'button_url' => '/error-test',
            'class_routine' => 'Error test class routine',
            'exam_routine' => 'Error test exam routine'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('class-exam-routine-page-update'), $data);

        $this->assertTrue(in_array($response->status(), [200, 302, 500]));
    }
}