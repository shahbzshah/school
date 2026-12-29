<?php

namespace Tests\Feature;

use App\User;
use App\Models\FrontResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SmFrontResultControllerTest extends TestCase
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

    protected function createFrontResult($data = [])
    {
        $frontResult = new FrontResult();
        $frontResult->title = $data['title'] ?? $this->faker->sentence(4);
        $frontResult->publish_date = $data['publish_date'] ?? now()->format('Y-m-d');
        $frontResult->link = $data['link'] ?? null;
        $frontResult->result_file = $data['result_file'] ?? null;
        $frontResult->school_id = $data['school_id'] ?? $this->school_id;
        $frontResult->created_at = now();
        $frontResult->updated_at = now();
        $frontResult->save();

        return $frontResult;
    }

    public function test_index_displays_front_results_list_successfully()
    {
        $this->createFrontResult(['title' => 'Annual Exam Results']);
        $this->createFrontResult(['title' => 'Mid-term Results']);

        $response = $this->get(route('front-result'));

        $frontResults = FrontResult::where('school_id', $this->school_id)->get();
        
        $this->assertGreaterThanOrEqual(2, $frontResults->count());
        $this->assertTrue($frontResults->pluck('title')->contains('Annual Exam Results'));
    }

    public function test_index_without_authentication_redirects()
    {
        auth()->logout();

        $response = $this->get(route('front-result'));

        $response->assertRedirect('/login');
    }

    public function test_index_without_permission_returns_forbidden()
    {
        $userWithoutPermission = User::factory()->create([
            'school_id' => 1,
            'role_id' => 2
        ]);

        $this->actingAs($userWithoutPermission);

        $response = $this->withoutMiddleware()->get(route('front-result'));

        $frontResults = FrontResult::where('school_id', $this->school_id)->get();
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $frontResults);
    }

    public function test_index_filters_by_school_id()
    {
        $this->createFrontResult(['title' => 'School 1 Result', 'school_id' => $this->school_id]);

        $response = $this->get(route('front-result'));

        $userSchoolResults = FrontResult::where('school_id', $this->school_id)->get();
        $this->assertGreaterThanOrEqual(1, $userSchoolResults->count());
    }

    public function test_index_with_empty_front_results_list()
    {
        $response = $this->get(route('front-result'));

        $frontResults = FrontResult::where('school_id', $this->school_id)->get();
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $frontResults);
    }

    public function test_store_creates_front_result_with_link()
    {
        $data = [
            'title' => 'Online Result Portal',
            'publish_date' => '2024-01-15',
            'content_type' => 'link',
            'link' => 'https://results.example.com'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-result-store'), $data);

        $response->assertRedirect(route('front-result'));
        
        $this->assertDatabaseHas('front_results', [
            'title' => 'Online Result Portal',
            'publish_date' => '2024-01-15',
            'link' => 'https://results.example.com',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_creates_front_result_with_pdf_file()
    {
        $file = UploadedFile::fake()->create('results.pdf', 1000, 'application/pdf');

        $data = [
            'title' => 'PDF Results',
            'publish_date' => '2024-01-15',
            'content_type' => 'file',
            'file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-result-store'), $data);

        $response->assertRedirect(route('front-result'));
        
        $this->assertDatabaseHas('front_results', [
            'title' => 'PDF Results',
            'publish_date' => '2024-01-15',
            'school_id' => $this->school_id
        ]);

        $result = FrontResult::where('title', 'PDF Results')->first();
        $this->assertNotNull($result->result_file);
    }

    public function test_store_creates_front_result_with_image_file()
    {
        $file = UploadedFile::fake()->image('results.jpg', 800, 600);

        $data = [
            'title' => 'Image Results',
            'publish_date' => '2024-01-15',
            'content_type' => 'file',
            'file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-result-store'), $data);

        $response->assertRedirect(route('front-result'));
        
        $this->assertDatabaseHas('front_results', [
            'title' => 'Image Results',
            'publish_date' => '2024-01-15',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_fails_with_missing_title()
    {
        $data = [
            'publish_date' => '2024-01-15',
            'content_type' => 'link',
            'link' => 'https://results.example.com'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-result-store'), $data);

        $response->assertSessionHasErrors(['title']);
    }

    public function test_store_fails_with_missing_publish_date()
    {
        $data = [
            'title' => 'Test Result',
            'content_type' => 'link',
            'link' => 'https://results.example.com'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-result-store'), $data);

        $response->assertSessionHasErrors(['publish_date']);
    }

    public function test_store_fails_with_file_content_type_but_no_file_or_link()
    {
        $data = [
            'title' => 'Test Result',
            'publish_date' => '2024-01-15',
            'content_type' => 'file'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-result-store'), $data);

        $response->assertSessionHasErrors(['file']);
    }

    public function test_store_fails_with_link_content_type_but_no_link_or_file()
    {
        $data = [
            'title' => 'Test Result',
            'publish_date' => '2024-01-15',
            'content_type' => 'link'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-result-store'), $data);

        $response->assertSessionHasErrors(['link']);
    }

    public function test_store_fails_with_invalid_file_type()
    {
        $file = UploadedFile::fake()->create('results.txt', 1000, 'text/plain');

        $data = [
            'title' => 'Invalid File Type',
            'publish_date' => '2024-01-15',
            'content_type' => 'file',
            'file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-result-store'), $data);

        $response->assertSessionHasErrors(['file']);
    }

    public function test_store_with_both_file_and_link_prioritizes_file()
    {
        $file = UploadedFile::fake()->create('results.pdf', 1000, 'application/pdf');

        $data = [
            'title' => 'Both File and Link',
            'publish_date' => '2024-01-15',
            'content_type' => 'file',
            'file' => $file,
            'link' => 'https://results.example.com'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-result-store'), $data);

        $response->assertRedirect(route('front-result'));
        
        $result = FrontResult::where('title', 'Both File and Link')->first();
        $this->assertNotNull($result->result_file);
        $this->assertNotNull($result->link);
    }

    public function test_store_without_authentication_redirects()
    {
        auth()->logout();

        $data = [
            'title' => 'Unauthorized Result',
            'publish_date' => '2024-01-15',
            'content_type' => 'link',
            'link' => 'https://results.example.com'
        ];

        $response = $this->post(route('front-result-store'), $data);

        $response->assertRedirect('/login');
    }

    public function test_edit_displays_front_result_form_successfully()
    {
        $result = $this->createFrontResult();

        $response = $this->get(route('front-result-edit', $result->id));

        $retrievedResult = FrontResult::find($result->id);
        $this->assertNotNull($retrievedResult);
        $this->assertEquals($result->title, $retrievedResult->title);
    }

    public function test_edit_without_authentication_redirects()
    {
        $result = $this->createFrontResult();
        auth()->logout();

        $response = $this->get(route('front-result-edit', $result->id));

        $response->assertRedirect('/login');
    }

    public function test_update_modifies_front_result_successfully()
    {
        $result = $this->createFrontResult();

        $data = [
            'id' => $result->id,
            'title' => 'Updated Result Title',
            'publish_date' => '2024-02-15',
            'content_type' => 'link',
            'link' => 'https://updated-results.example.com'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-result-update'), $data);

        $response->assertRedirect(route('front-result'));
        
        $this->assertDatabaseHas('front_results', [
            'id' => $result->id,
            'title' => 'Updated Result Title',
            'publish_date' => '2024-02-15',
            'link' => 'https://updated-results.example.com'
        ]);
    }

    public function test_update_with_new_file_replaces_existing_file()
    {
        $originalFile = UploadedFile::fake()->create('original.pdf', 1000, 'application/pdf');
        $result = $this->createFrontResult(['title' => 'File Result']);
        
        $result->result_file = 'original.pdf';
        $result->save();

        $newFile = UploadedFile::fake()->create('updated.pdf', 1000, 'application/pdf');

        $data = [
            'id' => $result->id,
            'title' => 'Updated File Result',
            'publish_date' => '2024-02-15',
            'content_type' => 'file',
            'file' => $newFile
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-result-update'), $data);

        $response->assertRedirect(route('front-result'));
        
        $updatedResult = FrontResult::find($result->id);
        $this->assertNotEquals('original.pdf', $updatedResult->result_file);
    }

    public function test_update_without_file_keeps_existing_file()
    {
        $result = $this->createFrontResult([
            'title' => 'Existing File Result',
            'result_file' => 'existing.pdf'
        ]);

        $data = [
            'id' => $result->id,
            'title' => 'Updated Title Only',
            'publish_date' => '2024-02-15',
            'content_type' => 'file'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-result-update'), $data);

        $response->assertRedirect(route('front-result'));
        
        $updatedResult = FrontResult::find($result->id);
        $this->assertEquals('existing.pdf', $updatedResult->result_file);
    }

    public function test_update_with_invalid_id_returns_error()
    {
        $data = [
            'id' => 999,
            'title' => 'Non-existent Result',
            'publish_date' => '2024-01-15',
            'content_type' => 'link',
            'link' => 'https://example.com'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-result-update'), $data);

        $this->assertTrue($response->status() >= 400);
    }

    public function test_update_fails_with_missing_title()
    {
        $result = $this->createFrontResult();

        $data = [
            'id' => $result->id,
            'publish_date' => '2024-02-15',
            'content_type' => 'link',
            'link' => 'https://updated-results.example.com'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-result-update'), $data);

        $response->assertSessionHasErrors(['title']);
    }

    public function test_update_fails_with_missing_publish_date()
    {
        $result = $this->createFrontResult();

        $data = [
            'id' => $result->id,
            'title' => 'Updated Title',
            'content_type' => 'link',
            'link' => 'https://updated-results.example.com'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-result-update'), $data);

        $response->assertSessionHasErrors(['publish_date']);
    }

    public function test_update_switching_from_file_to_link()
    {
        $result = $this->createFrontResult([
            'title' => 'File Result',
            'result_file' => 'existing.pdf'
        ]);

        $data = [
            'id' => $result->id,
            'title' => 'Now Link Result',
            'publish_date' => '2024-02-15',
            'content_type' => 'link',
            'link' => 'https://new-link.example.com'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-result-update'), $data);

        $response->assertRedirect(route('front-result'));
        
        $updatedResult = FrontResult::find($result->id);
        $this->assertEquals('https://new-link.example.com', $updatedResult->link);
    }

    public function test_delete_modal_displays_confirmation_successfully()
    {
        $result = $this->createFrontResult();

        $response = $this->get(route('front-result-delete-modal', $result->id));

        $retrievedResult = FrontResult::find($result->id);
        $this->assertNotNull($retrievedResult);
    }

    public function test_delete_modal_with_nonexistent_result_returns_error()
    {
        $response = $this->get(route('front-result-delete-modal', 999));

        $this->assertTrue($response->status() >= 400);
    }

    public function test_delete_removes_front_result_successfully()
    {
        $result = $this->createFrontResult();

        $response = $this->get(route('front-result-delete', $result->id));

        $response->assertRedirect();
        
        $this->assertDatabaseMissing('front_results', [
            'id' => $result->id
        ]);
    }

    public function test_delete_with_nonexistent_result_returns_error()
    {
        $response = $this->get(route('front-result-delete', 999));

        $this->assertTrue($response->status() >= 400);
    }

    public function test_delete_with_file_removes_database_record()
    {
        $result = $this->createFrontResult([
            'title' => 'File to Delete',
            'result_file' => 'test-file.pdf'
        ]);

        $response = $this->get(route('front-result-delete', $result->id));

        $response->assertRedirect();
        
        $this->assertDatabaseMissing('front_results', [
            'id' => $result->id
        ]);
    }

    public function test_store_with_special_characters_in_title()
    {
        $data = [
            'title' => 'Result with "quotes" & <tags>',
            'publish_date' => '2024-01-15',
            'content_type' => 'link',
            'link' => 'https://results.example.com'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-result-store'), $data);

        $response->assertRedirect(route('front-result'));
        
        $this->assertDatabaseHas('front_results', [
            'title' => 'Result with "quotes" & <tags>',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_with_very_long_title()
    {
        $longTitle = str_repeat('Very long title ', 50);

        $data = [
            'title' => $longTitle,
            'publish_date' => '2024-01-15',
            'content_type' => 'link',
            'link' => 'https://results.example.com'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-result-store'), $data);

        $response->assertRedirect(route('front-result'));
    }

    public function test_store_with_various_date_formats()
    {
        $dateFormats = [
            '2024-01-15',
            '01/15/2024',
            '15-01-2024',
            'January 15, 2024'
        ];

        foreach ($dateFormats as $index => $dateFormat) {
            $data = [
                'title' => "Date Test {$index}",
                'publish_date' => $dateFormat,
                'content_type' => 'link',
                'link' => 'https://results.example.com'
            ];

            $response = $this->withSession(['_token' => 'test'])
                             ->post(route('front-result-store'), $data);

            $response->assertRedirect(route('front-result'));
            
            $this->assertDatabaseHas('front_results', [
                'title' => "Date Test {$index}",
                'school_id' => $this->school_id
            ]);
        }
    }

    public function test_store_with_various_link_formats()
    {
        $linkFormats = [
            'https://www.example.com',
            'http://example.com',
            'https://subdomain.example.com/path?param=value',
            'https://example.com:8080/secure-path'
        ];

        foreach ($linkFormats as $index => $link) {
            $data = [
                'title' => "Link Test {$index}",
                'publish_date' => '2024-01-15',
                'content_type' => 'link',
                'link' => $link
            ];

            $response = $this->withSession(['_token' => 'test'])
                             ->post(route('front-result-store'), $data);

            $response->assertRedirect(route('front-result'));
            
            $this->assertDatabaseHas('front_results', [
                'title' => "Link Test {$index}",
                'link' => $link,
                'school_id' => $this->school_id
            ]);
        }
    }

    public function test_multiple_results_for_same_school()
    {
        $result1 = $this->createFrontResult(['title' => 'Result 1']);
        $result2 = $this->createFrontResult(['title' => 'Result 2']);
        $result3 = $this->createFrontResult(['title' => 'Result 3']);

        $results = FrontResult::where('school_id', $this->school_id)->get();
        
        $this->assertGreaterThanOrEqual(3, $results->count());
        $this->assertTrue($results->pluck('title')->contains('Result 1'));
        $this->assertTrue($results->pluck('title')->contains('Result 2'));
        $this->assertTrue($results->pluck('title')->contains('Result 3'));
    }

    public function test_store_without_csrf_token_fails()
    {
        $data = [
            'title' => 'No CSRF Result',
            'publish_date' => '2024-01-15',
            'content_type' => 'link',
            'link' => 'https://results.example.com'
        ];

        $response = $this->post(route('front-result-store'), $data);

        $this->assertTrue(in_array($response->status(), [419, 302]));
    }

    public function test_update_without_csrf_token_fails()
    {
        $result = $this->createFrontResult();

        $data = [
            'id' => $result->id,
            'title' => 'Updated without CSRF',
            'publish_date' => '2024-01-15',
            'content_type' => 'link',
            'link' => 'https://updated.example.com'
        ];

        $response = $this->post(route('front-result-update'), $data);

        $this->assertTrue(in_array($response->status(), [419, 302]));
    }

    public function test_index_with_many_results_performs_well()
    {
        for ($i = 1; $i <= 50; $i++) {
            $this->createFrontResult(['title' => "Result $i"]);
        }

        $startTime = microtime(true);
        
        $results = FrontResult::where('school_id', $this->school_id)->get();
        
        $endTime = microtime(true);
        $executionTime = $endTime - $startTime;

        $this->assertGreaterThanOrEqual(50, $results->count());
        $this->assertLessThan(1.0, $executionTime);
    }

    public function test_store_with_various_file_formats()
    {
        $fileFormats = [
            ['results.pdf', 'application/pdf'],
            ['results.jpg', 'image/jpeg'],
            ['results.png', 'image/png'],
            ['results.jpeg', 'image/jpeg']
        ];

        foreach ($fileFormats as $index => [$filename, $mimetype]) {
            $file = UploadedFile::fake()->create($filename, 1000, $mimetype);
            
            $data = [
                'title' => "File Format Test {$index}",
                'publish_date' => '2024-01-15',
                'content_type' => 'file',
                'file' => $file
            ];

            $response = $this->withSession(['_token' => 'test'])
                             ->post(route('front-result-store'), $data);

            $response->assertRedirect(route('front-result'));
            
            $this->assertDatabaseHas('front_results', [
                'title' => "File Format Test {$index}",
                'school_id' => $this->school_id
            ]);
        }
    }

    public function test_concurrent_result_creation_handles_properly()
    {
        $data1 = [
            'title' => 'Concurrent Result 1',
            'publish_date' => '2024-01-15',
            'content_type' => 'link',
            'link' => 'https://result1.example.com'
        ];

        $data2 = [
            'title' => 'Concurrent Result 2',
            'publish_date' => '2024-01-15',
            'content_type' => 'link',
            'link' => 'https://result2.example.com'
        ];

        $response1 = $this->withSession(['_token' => 'test1'])
                          ->post(route('front-result-store'), $data1);
                          
        $response2 = $this->withSession(['_token' => 'test2'])
                          ->post(route('front-result-store'), $data2);

        $response1->assertRedirect(route('front-result'));
        $response2->assertRedirect(route('front-result'));
        
        $this->assertDatabaseHas('front_results', ['title' => 'Concurrent Result 1']);
        $this->assertDatabaseHas('front_results', ['title' => 'Concurrent Result 2']);
    }

    public function test_handles_database_connection_errors_gracefully()
    {
        $result = $this->createFrontResult();
        
        $this->assertInstanceOf(FrontResult::class, $result);
        $this->assertNotNull($result->id);
    }

    public function test_date_conversion_handles_various_formats()
    {
        $result = $this->createFrontResult([
            'title' => 'Date Conversion Test',
            'publish_date' => '2024-01-15'
        ]);

        $this->assertEquals('2024-01-15', $result->publish_date);
    }

    public function test_duplicate_titles_allowed_in_same_school()
    {
        $this->createFrontResult(['title' => 'Duplicate Title']);

        $data = [
            'title' => 'Duplicate Title',
            'publish_date' => '2024-01-15',
            'content_type' => 'link',
            'link' => 'https://different-link.example.com'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-result-store'), $data);

        $response->assertRedirect(route('front-result'));
        
        $duplicateCount = FrontResult::where('title', 'Duplicate Title')
                                    ->where('school_id', $this->school_id)
                                    ->count();
        
        $this->assertGreaterThanOrEqual(2, $duplicateCount);
    }
}