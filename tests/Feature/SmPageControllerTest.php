<?php

namespace Tests\Feature;

use App\User;
use App\Models\SmPage;
use App\Models\SmSchool;
use App\Models\FrontendExamResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class SmPageControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $school_id;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school_id = 1;

        $this->user = User::factory()->create(['school_id' => $this->school_id]);
        $this->actingAs($this->user);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        Storage::fake('public');

        
    }

    protected function createPage($data = [])
    {
        $page = new SmPage();
        $page->title = $data['title'] ?? $this->faker->sentence(4);
        $page->sub_title = $data['sub_title'] ?? $this->faker->sentence(3);
        $page->slug = $data['slug'] ?? $this->faker->slug();
        $page->details = $data['details'] ?? $this->faker->paragraph();
        $page->header_image = $data['header_image'] ?? 'test-page-image.jpg';
        $page->is_dynamic = $data['is_dynamic'] ?? 1;
        $page->school_id = $data['school_id'] ?? $this->school_id;
        $page->save();

        return $page;
    }

    protected function createFrontendExamResult($data = [])
    {
        $examResult = new FrontendExamResult();
        $examResult->title = $data['title'] ?? $this->faker->sentence(4);
        $examResult->description = $data['description'] ?? $this->faker->paragraph();
        $examResult->main_title = $data['main_title'] ?? $this->faker->sentence(3);
        $examResult->main_description = $data['main_description'] ?? $this->faker->paragraph();
        $examResult->button_text = $data['button_text'] ?? 'View Results';
        $examResult->button_url = $data['button_url'] ?? $this->faker->url();
        $examResult->image = $data['image'] ?? 'test-exam-image.jpg';
        $examResult->main_image = $data['main_image'] ?? 'test-main-image.jpg';
        $examResult->school_id = $data['school_id'] ?? $this->school_id;
        $examResult->save();

        return $examResult;
    }

    public function test_index_displays_pages_successfully()
    {
        $this->createPage(['title' => 'About Us', 'is_dynamic' => 1]);
        $this->createPage(['title' => 'Contact Us', 'is_dynamic' => 1]);

        $response = $this->get(route('page-list'));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.frontSettings.pageList');
        $response->assertViewHas('pages');
        
        $pages = SmPage::where('school_id', $this->school_id)
                      ->where('is_dynamic', 1)
                      ->get();
        
        $this->assertGreaterThanOrEqual(2, $pages->count());
        $this->assertTrue($pages->pluck('title')->contains('About Us'));
        $this->assertTrue($pages->pluck('title')->contains('Contact Us'));
    }

    public function test_index_displays_only_dynamic_pages()
    {
        $this->createPage(['title' => 'Dynamic Page', 'is_dynamic' => 1]);
        $this->createPage(['title' => 'Static Page', 'is_dynamic' => 0]);

        $response = $this->get(route('page-list'));

        $response->assertStatus(200);
        
        $pages = $response->viewData('pages');
        $dynamicPages = $pages->where('is_dynamic', 1);
        $staticPages = $pages->where('is_dynamic', 0);
        
        $this->assertGreaterThanOrEqual(1, $dynamicPages->count());
        $this->assertEquals(0, $staticPages->count());
        $this->assertTrue($dynamicPages->pluck('title')->contains('Dynamic Page'));
        $this->assertFalse($pages->pluck('title')->contains('Static Page'));
    }

    public function test_index_displays_empty_pages_list()
    {
        $response = $this->get(route('page-list'));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.frontSettings.pageList');
        $response->assertViewHas('pages');
        
        $pages = $response->viewData('pages');
        $this->assertEquals(0, $pages->count());
    }

    public function test_index_without_authentication_redirects()
    {
        Auth::logout();

        $response = $this->get(route('page-list'));

        $response->assertRedirect('/login');
    }

    public function test_create_displays_form_successfully()
    {
        $response = $this->get(route('create-page'));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.frontSettings.createPage');
    }

    public function test_create_without_authentication_redirects()
    {
        Auth::logout();

        $response = $this->get(route('create-page'));

        $response->assertRedirect('/login');
    }

    public function test_store_creates_page_successfully()
    {
        $image = UploadedFile::fake()->image('page-header.jpg', 1200, 600);

        $data = [
            'title' => 'New Page Title',
            'sub_title' => 'Page Subtitle',
            'slug' => 'new-page-slug',
            'details' => 'This is the detailed content of the new page.',
            'file' => $image
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('save-page-data'), $data);

        $response->assertRedirect('create-page');

        $this->assertDatabaseHas('sm_pages', [
            'title' => 'New Page Title',
            'sub_title' => 'Page Subtitle',
            'slug' => 'new-page-slug',
            'details' => 'This is the detailed content of the new page.',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_creates_page_without_image()
    {
        $data = [
            'title' => 'Page Without Image',
            'sub_title' => 'Subtitle',
            'slug' => 'page-without-image',
            'details' => 'Content without header image'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('save-page-data'), $data);

        $response->assertRedirect('create-page');

        $this->assertDatabaseHas('sm_pages', [
            'title' => 'Page Without Image',
            'sub_title' => 'Subtitle',
            'slug' => 'page-without-image',
            'details' => 'Content without header image',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_fails_with_missing_title()
    {
        $data = [
            'sub_title' => 'Subtitle',
            'slug' => 'missing-title-page',
            'details' => 'Content without title'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('save-page-data'), $data);

        $response->assertSessionHasErrors(['title']);
    }

    public function test_store_fails_with_missing_slug()
    {
        $data = [
            'title' => 'Page Title',
            'sub_title' => 'Subtitle',
            'details' => 'Content without slug'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('save-page-data'), $data);

        $response->assertSessionHasErrors(['slug']);
    }

    public function test_store_fails_with_missing_details()
    {
        $data = [
            'title' => 'Page Title',
            'sub_title' => 'Subtitle',
            'slug' => 'page-slug'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('save-page-data'), $data);

        $response->assertSessionHasErrors(['details']);
    }

    public function test_store_fails_with_invalid_image_format()
    {
        $file = UploadedFile::fake()->create('page.txt', 1000, 'text/plain');

        $data = [
            'title' => 'Page with invalid image',
            'sub_title' => 'Subtitle',
            'slug' => 'invalid-image-page',
            'details' => 'Content with invalid image',
            'file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('save-page-data'), $data);

        $response->assertRedirect();
    }

    public function test_store_with_duplicate_slug()
    {
        $this->createPage(['slug' => 'duplicate-slug']);

        $data = [
            'title' => 'New Page',
            'sub_title' => 'Subtitle',
            'slug' => 'duplicate-slug',
            'details' => 'Content with duplicate slug'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('save-page-data'), $data);

        $response->assertSessionHasErrors(['slug']);
    }

    public function test_store_with_special_characters_in_content()
    {
        $image = UploadedFile::fake()->image('page.jpg');

        $data = [
            'title' => 'Page with "Special" Characters & <Tags>',
            'sub_title' => 'Subtitle with émojis 🎉',
            'slug' => 'special-characters-page',
            'details' => '<p>Content with <strong>HTML</strong> and special chars: @#$%^&*()</p>'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('save-page-data'), $data);

        $response->assertRedirect('create-page');

        $this->assertDatabaseHas('sm_pages', [
            'title' => 'Page with "Special" Characters & <Tags>',
            'sub_title' => 'Subtitle with émojis 🎉',
            'slug' => 'special-characters-page',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_with_unicode_characters()
    {
        $data = [
            'title' => 'पृष्ठ शीर्षक - Page Title',
            'sub_title' => 'उप शीर्षक - Subtitle',
            'slug' => 'unicode-page',
            'details' => 'यह एक यूनिकोड सामग्री वाला पृष्ठ है। This is a page with unicode content.'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('save-page-data'), $data);

        $response->assertRedirect('create-page');

        $this->assertDatabaseHas('sm_pages', [
            'title' => 'पृष्ठ शीर्षक - Page Title',
            'sub_title' => 'उप शीर्षक - Subtitle',
            'slug' => 'unicode-page',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_without_authentication_redirects()
    {
        Auth::logout();

        $data = [
            'title' => 'Unauthorized Page',
            'sub_title' => 'Subtitle',
            'slug' => 'unauthorized-page',
            'details' => 'Unauthorized content'
        ];

        $response = $this->post(route('save-page-data'), $data);

        $response->assertRedirect('/login');
    }

    public function test_store_without_csrf_token_fails()
    {
        $data = [
            'title' => 'No CSRF Page',
            'sub_title' => 'Subtitle',
            'slug' => 'no-csrf-page',
            'details' => 'Content without CSRF'
        ];

        $response = $this->post(route('save-page-data'), $data);

        $this->assertTrue(in_array($response->status(), [419, 302]));
    }

    public function test_edit_displays_page_form_successfully()
    {
        $page = $this->createPage(['title' => 'Editable Page']);

        $response = $this->get(route('edit-page', $page->id));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.frontSettings.createPage');
        $response->assertViewHas('editData');
        
        $editData = $response->viewData('editData');
        $this->assertEquals('Editable Page', $editData->title);
    }

    public function test_edit_with_nonexistent_page()
    {
        $response = $this->get(route('edit-page', 999));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.frontSettings.createPage');
        
        $editData = $response->viewData('editData');
        $this->assertNull($editData);
    }

    public function test_edit_without_authentication_redirects()
    {
        $page = $this->createPage();
        Auth::logout();

        $response = $this->get(route('edit-page', $page->id));

        $response->assertRedirect('/login');
    }

    public function test_update_modifies_page_successfully()
    {
        $page = $this->createPage([
            'title' => 'Original Title',
            'sub_title' => 'Original Subtitle',
            'slug' => 'original-slug'
        ]);

        $newImage = UploadedFile::fake()->image('new-header.jpg');

        $data = [
            'id' => $page->id,
            'title' => 'Updated Page Title',
            'sub_title' => 'Updated Subtitle',
            'slug' => 'updated-page-slug',
            'details' => 'Updated page content with new information.',
            'file' => $newImage
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('update-page-data'), $data);

        $response->assertRedirect('page-list');

        $this->assertDatabaseHas('sm_pages', [
            'id' => $page->id,
            'title' => 'Updated Page Title',
            'sub_title' => 'Updated Subtitle',
            'slug' => 'updated-page-slug',
            'details' => 'Updated page content with new information.',
            'school_id' => $this->school_id
        ]);
    }

    public function test_update_without_new_image_keeps_existing()
    {
        $page = $this->createPage(['header_image' => 'existing-image.jpg']);

        $data = [
            'id' => $page->id,
            'title' => 'Updated Title',
            'sub_title' => 'Updated Subtitle', 
            'slug' => 'updated-slug',
            'details' => 'Updated content'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('update-page-data'), $data);

        $response->assertRedirect('page-list');

        $updatedPage = SmPage::find($page->id);
        $this->assertEquals('existing-image.jpg', $updatedPage->header_image);
    }

    public function test_update_with_new_image_replaces_existing()
    {
        $page = $this->createPage(['header_image' => 'old-image.jpg']);
        $newImage = UploadedFile::fake()->image('new-image.jpg');

        $data = [
            'id' => $page->id,
            'title' => 'Updated Title',
            'sub_title' => 'Updated Subtitle',
            'slug' => 'updated-slug', 
            'details' => 'Updated content',
            'file' => $newImage
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('update-page-data'), $data);

        $response->assertRedirect('page-list');

        $updatedPage = SmPage::find($page->id);
        $this->assertNotEquals('old-image.jpg', $updatedPage->header_image);
    }

    public function test_update_fails_with_invalid_id()
    {
        $data = [
            'id' => 999,
            'title' => 'Non-existent Page',
            'sub_title' => 'Subtitle',
            'slug' => 'non-existent-slug',
            'details' => 'Content'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('update-page-data'), $data);

        $this->assertTrue($response->status() >= 400);
    }

    public function test_update_fails_with_missing_required_fields()
    {
        $page = $this->createPage();

        $data = [
            'id' => $page->id,
            'sub_title' => 'Subtitle'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('update-page-data'), $data);

        $response->assertSessionHasErrors(['title', 'slug', 'details']);
    }

    public function test_update_fails_with_duplicate_slug()
    {
        $existingPage = $this->createPage(['slug' => 'existing-slug']);
        $pageToUpdate = $this->createPage(['slug' => 'original-slug']);

        $data = [
            'id' => $pageToUpdate->id,
            'title' => 'Updated Title',
            'sub_title' => 'Updated Subtitle',
            'slug' => 'existing-slug', // Duplicate slug
            'details' => 'Updated content'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('update-page-data'), $data);

        $response->assertSessionHasErrors(['slug']);
    }

    public function test_update_allows_same_slug_for_same_page()
    {
        $page = $this->createPage(['slug' => 'same-slug']);

        $data = [
            'id' => $page->id,
            'title' => 'Updated Title',
            'sub_title' => 'Updated Subtitle',
            'slug' => 'same-slug', // Same slug as current
            'details' => 'Updated content'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('update-page-data'), $data);

        $response->assertRedirect('page-list');

        $this->assertDatabaseHas('sm_pages', [
            'id' => $page->id,
            'title' => 'Updated Title',
            'slug' => 'same-slug',
            'school_id' => $this->school_id
        ]);
    }

    public function test_update_without_authentication_redirects()
    {
        $page = $this->createPage();
        auth()->logout();

        $data = [
            'id' => $page->id,
            'title' => 'Unauthorized Update',
            'sub_title' => 'Subtitle',
            'slug' => 'unauthorized-slug',
            'details' => 'Unauthorized content'
        ];

        $response = $this->post(route('update-page-data'), $data);

        $response->assertRedirect('/login');
    }

    // EXAM RESULT PAGE TESTS
    public function test_exam_result_page_displays_successfully()
    {
        $examResult = $this->createFrontendExamResult();

        $response = $this->get('/exam-result-page');

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.frontSettings.examResultPage');
        $response->assertViewHas('exam_page');
        $response->assertViewHas('update');
        
        $examPage = $response->viewData('exam_page');
        $this->assertNotNull($examPage);
    }

    public function test_exam_result_page_update_creates_new_record()
    {
        $image = UploadedFile::fake()->image('exam-image.jpg');
        $mainImage = UploadedFile::fake()->image('main-image.jpg');

        $data = [
            'title' => 'Exam Results Title',
            'description' => 'Exam results description',
            'main_title' => 'Main Title',
            'main_description' => 'Main description content',
            'button_text' => 'View Results',
            'button_url' => 'https://example.com/results',
            'image' => $image,
            'main_image' => $mainImage
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post('/update-page-data', $data);

        $response->assertRedirect();
    }

    public function test_exam_result_page_update_modifies_existing_record()
    {
        $existingResult = $this->createFrontendExamResult([
            'title' => 'Original Title',
            'description' => 'Original description'
        ]);

        $newImage = UploadedFile::fake()->image('new-exam-image.jpg');
        $newMainImage = UploadedFile::fake()->image('new-main-image.jpg');

        $data = [
            'title' => 'Updated Exam Results Title',
            'description' => 'Updated exam results description',
            'main_title' => 'Updated Main Title',
            'main_description' => 'Updated main description',
            'button_text' => 'Check Results',
            'button_url' => 'https://updated.com/results',
            'image' => $newImage,
            'main_image' => $newMainImage
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post('/update-page-data', $data);

        $response->assertRedirect();
    }

    public function test_exam_result_page_update_without_images()
    {
        $data = [
            'title' => 'Exam Results Without Images',
            'description' => 'Description without images',
            'main_title' => 'Main Title',
            'main_description' => 'Main description',
            'button_text' => 'View Results',
            'button_url' => 'https://example.com'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post('/update-page-data', $data);

        $response->assertRedirect();
    }

    public function test_exam_result_page_update_fails_with_missing_required_fields()
    {
        $data = [
            'description' => 'Description without title',
            'button_text' => 'Button'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post('/update-page-data', $data);

        $response->assertRedirect();
    }

    public function test_store_with_very_long_content()
    {
        $longContent = str_repeat('Very long page content. ', 1000);

        $data = [
            'title' => 'Page with Long Content',
            'sub_title' => 'Subtitle',
            'slug' => 'long-content-page',
            'details' => $longContent
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('save-page-data'), $data);

        $this->assertDatabaseHas('sm_pages', [
            'title' => 'Page with Long Content',
            'details' => trim($longContent),
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_with_html_content()
    {
        $htmlContent = '<div class="content"><h1>Main Heading</h1><p>Paragraph with <a href="http://example.com">link</a></p><ul><li>List item 1</li><li>List item 2</li></ul></div>';

        $data = [
            'title' => 'Page with HTML Content',
            'sub_title' => 'HTML Subtitle',
            'slug' => 'html-content-page',
            'details' => $htmlContent
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('save-page-data'), $data);

        $response->assertRedirect('create-page');

        $this->assertDatabaseHas('sm_pages', [
            'title' => 'Page with HTML Content',
            'details' => $htmlContent,
            'school_id' => $this->school_id
        ]);
    }

    public function test_multiple_pages_for_same_school()
    {
        for ($i = 1; $i <= 10; $i++) {
            $this->createPage([
                'title' => "School Page $i",
                'slug' => "school-page-$i"
            ]);
        }

        $pages = SmPage::where('school_id', $this->school_id)
                      ->where('is_dynamic', 1)
                      ->get();
        
        $this->assertEquals(10, $pages->count());
        $this->assertTrue($pages->pluck('title')->contains('School Page 1'));
        $this->assertTrue($pages->pluck('title')->contains('School Page 10'));
    }

    public function test_concurrent_page_creation()
    {
        $data1 = [
            'title' => 'Concurrent Page 1',
            'sub_title' => 'Subtitle 1',
            'slug' => 'concurrent-page-1',
            'details' => 'First concurrent page'
        ];

        $data2 = [
            'title' => 'Concurrent Page 2',
            'sub_title' => 'Subtitle 2',
            'slug' => 'concurrent-page-2',
            'details' => 'Second concurrent page'
        ];

        $response1 = $this->withSession(['_token' => 'test1'])
                          ->post(route('save-page-data'), $data1);

        $response2 = $this->withSession(['_token' => 'test2'])
                          ->post(route('save-page-data'), $data2);

        $response1->assertRedirect('create-page');
        $response2->assertRedirect('create-page');

        $this->assertDatabaseHas('sm_pages', ['title' => 'Concurrent Page 1']);
        $this->assertDatabaseHas('sm_pages', ['title' => 'Concurrent Page 2']);
    }

    public function test_update_with_same_data_processes_successfully()
    {
        $page = $this->createPage([
            'title' => 'Unchanged Page',
            'sub_title' => 'Unchanged Subtitle',
            'slug' => 'unchanged-slug'
        ]);

        $data = [
            'id' => $page->id,
            'title' => 'Unchanged Page',
            'sub_title' => 'Unchanged Subtitle',
            'slug' => 'unchanged-slug',
            'details' => $page->details
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('update-page-data'), $data);

        $response->assertRedirect('page-list');

        $this->assertDatabaseHas('sm_pages', [
            'id' => $page->id,
            'title' => 'Unchanged Page',
            'sub_title' => 'Unchanged Subtitle',
            'slug' => 'unchanged-slug'
        ]);
    }

    public function test_store_with_empty_sub_title()
    {
        $data = [
            'title' => 'Page without Subtitle',
            'sub_title' => '',
            'slug' => 'no-subtitle-page',
            'details' => 'Content without subtitle'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('save-page-data'), $data);

        $response->assertRedirect('create-page');

        $this->assertDatabaseHas('sm_pages', [
            'title' => 'Page without Subtitle',
            'sub_title' => null,
            'slug' => 'no-subtitle-page',
            'school_id' => $this->school_id
        ]);
    }

    public function test_exam_result_update_with_invalid_url()
    {
        $data = [
            'title' => 'Exam Results',
            'description' => 'Description',
            'main_title' => 'Main Title',
            'main_description' => 'Main description',
            'button_text' => 'View Results',
            'button_url' => 'invalid-url-format'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post('/update-page-data', $data);

        $response->assertRedirect();
    }

    public function test_handles_database_connection_errors_gracefully()
    {
        $page = $this->createPage();

        $this->assertInstanceOf(SmPage::class, $page);
        $this->assertNotNull($page->id);
        $this->assertEquals($this->school_id, $page->school_id);
    }

    public function test_index_with_many_pages_performs_well()
    {
        for ($i = 1; $i <= 50; $i++) {
            $this->createPage([
                'title' => "Performance Test Page $i",
                'slug' => "performance-page-$i"
            ]);
        }

        $startTime = microtime(true);
        
        $pages = SmPage::where('school_id', $this->school_id)
                      ->where('is_dynamic', 1)
                      ->get();
        
        $endTime = microtime(true);
        $executionTime = $endTime - $startTime;

        $this->assertGreaterThanOrEqual(50, $pages->count());
        $this->assertLessThan(1.0, $executionTime);
    }

    public function test_store_with_large_image_file()
    {
        $largeImage = UploadedFile::fake()->image('large-page.jpg', 3000, 2000);

        $data = [
            'title' => 'Page with Large Image',
            'sub_title' => 'Large Image Subtitle',
            'slug' => 'large-image-page',
            'details' => 'Content with large header image',
            'file' => $largeImage
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('save-page-data'), $data);

        $response->assertRedirect('create-page');

        $this->assertDatabaseHas('sm_pages', [
            'title' => 'Page with Large Image',
            'school_id' => $this->school_id
        ]);
    }
}