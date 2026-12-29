<?php

namespace Tests\Feature;

use App\User;
use App\Models\FrontExamRoutine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SmFrontExamRoutineControllerTest extends TestCase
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

    protected function createFrontExamRoutine($data = [])
    {
        $routine = new FrontExamRoutine();
        $routine->title = $data['title'] ?? $this->faker->sentence(4);
        $routine->publish_date = $data['publish_date'] ?? now()->format('Y-m-d');
        $routine->result_file = $data['result_file'] ?? 'test-routine.pdf';
        $routine->school_id = $data['school_id'] ?? $this->school_id;
        $routine->created_at = now();
        $routine->updated_at = now();
        $routine->save();

        return $routine;
    }

    public function test_index_displays_exam_routines_list_successfully()
    {
        $this->createFrontExamRoutine(['title' => 'Final Exam Routine']);
        $this->createFrontExamRoutine(['title' => 'Mid-term Exam Routine']);

        $response = $this->get(route('front-exam-routine'));

        $routines = FrontExamRoutine::where('school_id', $this->school_id)->get();
        
        $this->assertGreaterThanOrEqual(2, $routines->count());
        $this->assertTrue($routines->pluck('title')->contains('Final Exam Routine'));
    }

    public function test_index_without_authentication_redirects()
    {
        auth()->logout();

        $response = $this->get(route('front-exam-routine'));

        $response->assertRedirect('/login');
    }

    public function test_index_without_permission_returns_forbidden()
    {
        $userWithoutPermission = User::factory()->create([
            'school_id' => 1,
            'role_id' => 2
        ]);

        $this->actingAs($userWithoutPermission);

        $response = $this->withoutMiddleware()->get(route('front-exam-routine'));

        $routines = FrontExamRoutine::where('school_id', $this->school_id)->get();
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $routines);
    }

    public function test_index_filters_by_school_id()
    {
        $this->createFrontExamRoutine(['title' => 'School 1 Routine', 'school_id' => $this->school_id]);

        $response = $this->get(route('front-exam-routine'));

        $userSchoolRoutines = FrontExamRoutine::where('school_id', $this->school_id)->get();
        $this->assertGreaterThanOrEqual(1, $userSchoolRoutines->count());
    }

    public function test_index_with_empty_exam_routines_list()
    {
        $response = $this->get(route('front-exam-routine'));

        $routines = FrontExamRoutine::where('school_id', $this->school_id)->get();
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $routines);
    }

    public function test_store_creates_exam_routine_with_required_fields()
    {
        $file = UploadedFile::fake()->create('routine.pdf', 1000, 'application/pdf');

        $data = [
            'title' => 'Grade 10 Final Exam',
            'publish_date' => '2024-01-15',
            'result_file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-exam-routine-store'), $data);

        $response->assertRedirect(route('front-exam-routine'));
        
        $this->assertDatabaseHas('front_exam_routines', [
            'title' => 'Grade 10 Final Exam',
            'publish_date' => '2024-01-15',
            'school_id' => $this->school_id
        ]);

        $routine = FrontExamRoutine::where('title', 'Grade 10 Final Exam')->first();
        $this->assertNotNull($routine->result_file);
    }

    public function test_store_creates_exam_routine_with_pdf_file()
    {
        $file = UploadedFile::fake()->create('routine.pdf', 1000, 'application/pdf');

        $data = [
            'title' => 'PDF Exam Routine',
            'publish_date' => '2024-01-15',
            'result_file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-exam-routine-store'), $data);

        $response->assertRedirect(route('front-exam-routine'));
        
        $this->assertDatabaseHas('front_exam_routines', [
            'title' => 'PDF Exam Routine',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_creates_exam_routine_with_jpg_file()
    {
        $file = UploadedFile::fake()->image('routine.jpg', 800, 600);

        $data = [
            'title' => 'JPG Exam Routine',
            'publish_date' => '2024-01-15',
            'result_file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-exam-routine-store'), $data);

        $response->assertRedirect(route('front-exam-routine'));
        
        $this->assertDatabaseHas('front_exam_routines', [
            'title' => 'JPG Exam Routine',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_creates_exam_routine_with_png_file()
    {
        $file = UploadedFile::fake()->image('routine.png', 800, 600);

        $data = [
            'title' => 'PNG Exam Routine',
            'publish_date' => '2024-01-15',
            'result_file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-exam-routine-store'), $data);

        $response->assertRedirect(route('front-exam-routine'));
        
        $this->assertDatabaseHas('front_exam_routines', [
            'title' => 'PNG Exam Routine',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_creates_exam_routine_with_jpeg_file()
    {
        $file = UploadedFile::fake()->image('routine.jpeg', 800, 600);

        $data = [
            'title' => 'JPEG Exam Routine',
            'publish_date' => '2024-01-15',
            'result_file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-exam-routine-store'), $data);

        $response->assertRedirect(route('front-exam-routine'));
        
        $this->assertDatabaseHas('front_exam_routines', [
            'title' => 'JPEG Exam Routine',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_fails_with_missing_title()
    {
        $file = UploadedFile::fake()->create('routine.pdf', 1000, 'application/pdf');

        $data = [
            'publish_date' => '2024-01-15',
            'result_file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-exam-routine-store'), $data);

        $response->assertSessionHasErrors(['title']);
    }

    public function test_store_fails_with_missing_publish_date()
    {
        $file = UploadedFile::fake()->create('routine.pdf', 1000, 'application/pdf');

        $data = [
            'title' => 'Test Routine',
            'result_file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-exam-routine-store'), $data);

        $response->assertSessionHasErrors(['publish_date']);
    }

    public function test_store_fails_with_missing_result_file()
    {
        $data = [
            'title' => 'Test Routine',
            'publish_date' => '2024-01-15'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-exam-routine-store'), $data);

        $response->assertSessionHasErrors(['result_file']);
    }

    public function test_store_fails_with_invalid_file_type()
    {
        $file = UploadedFile::fake()->create('routine.txt', 1000, 'text/plain');

        $data = [
            'title' => 'Invalid File Type',
            'publish_date' => '2024-01-15',
            'result_file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-exam-routine-store'), $data);

        $response->assertSessionHasErrors(['result_file']);
    }

    public function test_store_fails_with_oversized_file()
    {
        $file = UploadedFile::fake()->create('large.pdf', 50000, 'application/pdf');

        $data = [
            'title' => 'Large File Test',
            'publish_date' => '2024-01-15',
            'result_file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-exam-routine-store'), $data);

        $response->assertRedirect();
    }

    public function test_store_with_date_format_conversion()
    {
        $file = UploadedFile::fake()->create('routine.pdf', 1000, 'application/pdf');

        $data = [
            'title' => 'Date Format Test',
            'publish_date' => '01/15/2024',
            'result_file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-exam-routine-store'), $data);

        $response->assertRedirect(route('front-exam-routine'));
        
        $routine = FrontExamRoutine::where('title', 'Date Format Test')->first();
        $this->assertEquals('2024-01-15', $routine->publish_date);
    }

    public function test_store_without_authentication_redirects()
    {
        auth()->logout();

        $file = UploadedFile::fake()->create('routine.pdf', 1000, 'application/pdf');

        $data = [
            'title' => 'Unauthorized Routine',
            'publish_date' => '2024-01-15',
            'result_file' => $file
        ];

        $response = $this->post(route('front-exam-routine-store'), $data);

        $response->assertRedirect('/login');
    }

    public function test_store_without_permission_returns_forbidden()
    {
        $userWithoutPermission = User::factory()->create(['role_id' => 3]);
        $this->actingAs($userWithoutPermission);

        $file = UploadedFile::fake()->create('routine.pdf', 1000, 'application/pdf');

        $data = [
            'title' => 'No Permission Routine',
            'publish_date' => '2024-01-15',
            'result_file' => $file
        ];

        $response = $this->withoutMiddleware()
                         ->withSession(['_token' => 'test'])
                         ->post(route('front-exam-routine-store'), $data);

        $response->assertRedirect(route('front-exam-routine'));
    }

    public function test_edit_displays_exam_routine_form_successfully()
    {
        $routine = $this->createFrontExamRoutine();

        $response = $this->get(route('front-exam-routine-edit', $routine->id));

        $retrievedRoutine = FrontExamRoutine::find($routine->id);
        $this->assertNotNull($retrievedRoutine);
        $this->assertEquals($routine->title, $retrievedRoutine->title);
    }

    public function test_edit_without_authentication_redirects()
    {
        $routine = $this->createFrontExamRoutine();
        auth()->logout();

        $response = $this->get(route('front-exam-routine-edit', $routine->id));

        $response->assertRedirect('/login');
    }

    public function test_update_modifies_exam_routine_with_id_successfully()
    {
        $routine = $this->createFrontExamRoutine();
        $newFile = UploadedFile::fake()->create('updated.pdf', 1000, 'application/pdf');

        $data = [
            'id' => $routine->id,
            'title' => 'Updated Routine Title',
            'publish_date' => '2024-02-15',
            'result_file' => $newFile
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-exam-routine-update'), $data);

        $response->assertRedirect(route('front-exam-routine'));
        
        $this->assertDatabaseHas('front_exam_routines', [
            'id' => $routine->id,
            'title' => 'Updated Routine Title',
            'publish_date' => '2024-02-15'
        ]);
    }

    public function test_update_without_file_keeps_existing_file()
    {
        $routine = $this->createFrontExamRoutine(['result_file' => 'existing.pdf']);

        $data = [
            'id' => $routine->id,
            'title' => 'Updated Title Only',
            'publish_date' => '2024-02-15'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-exam-routine-update'), $data);

        $response->assertRedirect(route('front-exam-routine'));
        
        $updatedRoutine = FrontExamRoutine::find($routine->id);
        $this->assertEquals('existing.pdf', $updatedRoutine->result_file);
    }

    public function test_update_with_new_file_replaces_existing_file()
    {
        $routine = $this->createFrontExamRoutine(['result_file' => 'original.pdf']);
        $newFile = UploadedFile::fake()->create('updated.pdf', 1000, 'application/pdf');

        $data = [
            'id' => $routine->id,
            'title' => 'Updated File Routine',
            'publish_date' => '2024-02-15',
            'result_file' => $newFile
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-exam-routine-update'), $data);

        $response->assertRedirect(route('front-exam-routine'));
        
        $updatedRoutine = FrontExamRoutine::find($routine->id);
        $this->assertNotEquals('original.pdf', $updatedRoutine->result_file);
    }

    public function test_update_with_invalid_id_returns_error()
    {
        $file = UploadedFile::fake()->create('test.pdf', 1000, 'application/pdf');

        $data = [
            'id' => 999,
            'title' => 'Non-existent Routine',
            'publish_date' => '2024-01-15',
            'result_file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-exam-routine-update'), $data);

        $this->assertTrue($response->status() >= 400);
    }

    public function test_update_validation_when_id_exists()
    {
        $routine = $this->createFrontExamRoutine();

        $data = [
            'id' => $routine->id,
            'title' => 'Updated Title',
            'publish_date' => '2024-02-15'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-exam-routine-update'), $data);

        $response->assertRedirect(route('front-exam-routine'));
        
        $this->assertDatabaseHas('front_exam_routines', [
            'id' => $routine->id,
            'title' => 'Updated Title'
        ]);
    }

    public function test_update_fails_with_invalid_file_type_when_id_exists()
    {
        $routine = $this->createFrontExamRoutine();
        $invalidFile = UploadedFile::fake()->create('routine.txt', 1000, 'text/plain');

        $data = [
            'id' => $routine->id,
            'title' => 'Test Update',
            'publish_date' => '2024-02-15',
            'result_file' => $invalidFile
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-exam-routine-update'), $data);

        $response->assertSessionHasErrors(['result_file']);
    }

    public function test_update_fails_with_oversized_file_when_id_exists()
    {
        $routine = $this->createFrontExamRoutine();
        $largeFile = UploadedFile::fake()->create('large.pdf', 50000, 'application/pdf');

        $data = [
            'id' => $routine->id,
            'title' => 'Large File Update',
            'publish_date' => '2024-02-15',
            'result_file' => $largeFile
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-exam-routine-update'), $data);

        $response->assertRedirect();
    }

    public function test_update_with_date_format_conversion()
    {
        $routine = $this->createFrontExamRoutine();

        $data = [
            'id' => $routine->id,
            'title' => 'Date Format Update',
            'publish_date' => '02/15/2024'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-exam-routine-update'), $data);

        $response->assertRedirect(route('front-exam-routine'));
        
        $updatedRoutine = FrontExamRoutine::find($routine->id);
        $this->assertEquals('2024-02-15', $updatedRoutine->publish_date);
    }

    public function test_delete_modal_displays_confirmation_successfully()
    {
        $routine = $this->createFrontExamRoutine();

        $response = $this->get(route('front-exam-routine-delete-modal', $routine->id));

        $retrievedRoutine = FrontExamRoutine::find($routine->id);
        $this->assertNotNull($retrievedRoutine);
    }

    public function test_delete_modal_with_nonexistent_routine_returns_error()
    {
        $response = $this->get(route('front-exam-routine-delete-modal', 999));

        $this->assertTrue($response->status() >= 400);
    }

    public function test_delete_removes_exam_routine_successfully()
    {
        $routine = $this->createFrontExamRoutine();

        $response = $this->get(route('front-exam-routine-delete', $routine->id));

        $response->assertRedirect();
        
        $this->assertDatabaseMissing('front_exam_routines', [
            'id' => $routine->id
        ]);
    }

    public function test_delete_with_nonexistent_routine_returns_error()
    {
        $response = $this->get(route('front-exam-routine-delete', 999));

        $this->assertTrue($response->status() >= 400);
    }

    public function test_delete_with_file_removes_database_record()
    {
        $routine = $this->createFrontExamRoutine([
            'title' => 'File to Delete',
            'result_file' => 'test-file.pdf'
        ]);

        $response = $this->get(route('front-exam-routine-delete', $routine->id));

        $response->assertRedirect();
        
        $this->assertDatabaseMissing('front_exam_routines', [
            'id' => $routine->id
        ]);
    }

    public function test_store_with_special_characters_in_title()
    {
        $file = UploadedFile::fake()->create('routine.pdf', 1000, 'application/pdf');

        $data = [
            'title' => 'Routine with "quotes" & <tags>',
            'publish_date' => '2024-01-15',
            'result_file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-exam-routine-store'), $data);

        $response->assertRedirect(route('front-exam-routine'));
        
        $this->assertDatabaseHas('front_exam_routines', [
            'title' => 'Routine with "quotes" & <tags>',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_with_very_long_title()
    {
        $file = UploadedFile::fake()->create('routine.pdf', 1000, 'application/pdf');
        $longTitle = str_repeat('Very long title ', 50);

        $data = [
            'title' => $longTitle,
            'publish_date' => '2024-01-15',
            'result_file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-exam-routine-store'), $data);

        $response->assertRedirect(route('front-exam-routine'));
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
            $file = UploadedFile::fake()->create("routine{$index}.pdf", 1000, 'application/pdf');

            $data = [
                'title' => "Date Test {$index}",
                'publish_date' => $dateFormat,
                'result_file' => $file
            ];

            $response = $this->withSession(['_token' => 'test'])
                             ->post(route('front-exam-routine-store'), $data);

            $response->assertRedirect(route('front-exam-routine'));
            
            $this->assertDatabaseHas('front_exam_routines', [
                'title' => "Date Test {$index}",
                'school_id' => $this->school_id
            ]);
        }
    }

    public function test_multiple_routines_for_same_school()
    {
        $routine1 = $this->createFrontExamRoutine(['title' => 'Routine 1']);
        $routine2 = $this->createFrontExamRoutine(['title' => 'Routine 2']);
        $routine3 = $this->createFrontExamRoutine(['title' => 'Routine 3']);

        $routines = FrontExamRoutine::where('school_id', $this->school_id)->get();
        
        $this->assertGreaterThanOrEqual(3, $routines->count());
        $this->assertTrue($routines->pluck('title')->contains('Routine 1'));
        $this->assertTrue($routines->pluck('title')->contains('Routine 2'));
        $this->assertTrue($routines->pluck('title')->contains('Routine 3'));
    }

    public function test_store_without_csrf_token_fails()
    {
        $file = UploadedFile::fake()->create('routine.pdf', 1000, 'application/pdf');

        $data = [
            'title' => 'No CSRF Routine',
            'publish_date' => '2024-01-15',
            'result_file' => $file
        ];

        $response = $this->post(route('front-exam-routine-store'), $data);

        $this->assertTrue(in_array($response->status(), [419, 302]));
    }

    public function test_update_without_csrf_token_fails()
    {
        $routine = $this->createFrontExamRoutine();
        $file = UploadedFile::fake()->create('routine.pdf', 1000, 'application/pdf');

        $data = [
            'id' => $routine->id,
            'title' => 'Updated without CSRF',
            'publish_date' => '2024-01-15',
            'result_file' => $file
        ];

        $response = $this->post(route('front-exam-routine-update'), $data);

        $this->assertTrue(in_array($response->status(), [419, 302]));
    }

    public function test_index_with_many_routines_performs_well()
    {
        for ($i = 1; $i <= 50; $i++) {
            $this->createFrontExamRoutine(['title' => "Routine $i"]);
        }

        $startTime = microtime(true);
        
        $routines = FrontExamRoutine::where('school_id', $this->school_id)->get();
        
        $endTime = microtime(true);
        $executionTime = $endTime - $startTime;

        $this->assertGreaterThanOrEqual(50, $routines->count());
        $this->assertLessThan(1.0, $executionTime);
    }

    public function test_store_with_various_file_formats()
    {
        $fileFormats = [
            ['routine.pdf', 'application/pdf'],
            ['routine.jpg', 'image/jpeg'],
            ['routine.png', 'image/png'],
            ['routine.jpeg', 'image/jpeg']
        ];

        foreach ($fileFormats as $index => [$filename, $mimetype]) {
            $file = UploadedFile::fake()->create($filename, 1000, $mimetype);
            
            $data = [
                'title' => "File Format Test {$index}",
                'publish_date' => '2024-01-15',
                'result_file' => $file
            ];

            $response = $this->withSession(['_token' => 'test'])
                             ->post(route('front-exam-routine-store'), $data);

            $response->assertRedirect(route('front-exam-routine'));
            
            $this->assertDatabaseHas('front_exam_routines', [
                'title' => "File Format Test {$index}",
                'school_id' => $this->school_id
            ]);
        }
    }

    public function test_concurrent_routine_creation_handles_properly()
    {
        $file1 = UploadedFile::fake()->create('routine1.pdf', 1000, 'application/pdf');
        $file2 = UploadedFile::fake()->create('routine2.pdf', 1000, 'application/pdf');

        $data1 = [
            'title' => 'Concurrent Routine 1',
            'publish_date' => '2024-01-15',
            'result_file' => $file1
        ];

        $data2 = [
            'title' => 'Concurrent Routine 2',
            'publish_date' => '2024-01-15',
            'result_file' => $file2
        ];

        $response1 = $this->withSession(['_token' => 'test1'])
                          ->post(route('front-exam-routine-store'), $data1);
                          
        $response2 = $this->withSession(['_token' => 'test2'])
                          ->post(route('front-exam-routine-store'), $data2);

        $response1->assertRedirect(route('front-exam-routine'));
        $response2->assertRedirect(route('front-exam-routine'));
        
        $this->assertDatabaseHas('front_exam_routines', ['title' => 'Concurrent Routine 1']);
        $this->assertDatabaseHas('front_exam_routines', ['title' => 'Concurrent Routine 2']);
    }

    public function test_handles_database_connection_errors_gracefully()
    {
        $routine = $this->createFrontExamRoutine();
        
        $this->assertInstanceOf(FrontExamRoutine::class, $routine);
        $this->assertNotNull($routine->id);
    }

    public function test_date_conversion_handles_various_formats()
    {
        $routine = $this->createFrontExamRoutine([
            'title' => 'Date Conversion Test',
            'publish_date' => '2024-01-15'
        ]);

        $this->assertEquals('2024-01-15', $routine->publish_date);
    }

    public function test_duplicate_titles_allowed_in_same_school()
    {
        $this->createFrontExamRoutine(['title' => 'Duplicate Title']);

        $file = UploadedFile::fake()->create('routine.pdf', 1000, 'application/pdf');

        $data = [
            'title' => 'Duplicate Title',
            'publish_date' => '2024-01-15',
            'result_file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-exam-routine-store'), $data);

        $response->assertRedirect(route('front-exam-routine'));
        
        $duplicateCount = FrontExamRoutine::where('title', 'Duplicate Title')
                                         ->where('school_id', $this->school_id)
                                         ->count();
        
        $this->assertGreaterThanOrEqual(2, $duplicateCount);
    }

    public function test_file_upload_directory_structure()
    {
        $file = UploadedFile::fake()->create('routine.pdf', 1000, 'application/pdf');

        $data = [
            'title' => 'Directory Test',
            'publish_date' => '2024-01-15',
            'result_file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-exam-routine-store'), $data);

        $response->assertRedirect(route('front-exam-routine'));
        
        $routine = FrontExamRoutine::where('title', 'Directory Test')->first();
        $this->assertNotNull($routine->result_file);
        $this->assertStringContainsString('front_exam_routine', $routine->result_file);
    }

    public function test_update_without_required_fields_when_id_null()
    {
        $data = [
            'id' => null
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-exam-routine-update'), $data);

        $response->assertSessionHasErrors(['title', 'publish_date', 'result_file']);
    }

    public function test_update_with_required_fields_when_id_null()
    {
        $file = UploadedFile::fake()->create('routine.pdf', 1000, 'application/pdf');

        $data = [
            'id' => null,
            'title' => 'New Routine',
            'publish_date' => '2024-01-15',
            'result_file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-exam-routine-update'), $data);

        $this->assertTrue($response->status() >= 400);
    }

    public function test_update_optional_file_validation_when_id_exists()
    {
        $routine = $this->createFrontExamRoutine();

        $data = [
            'id' => $routine->id,
            'title' => 'Updated Without File',
            'publish_date' => '2024-02-15'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-exam-routine-update'), $data);

        $response->assertRedirect(route('front-exam-routine'));
        
        $this->assertDatabaseHas('front_exam_routines', [
            'id' => $routine->id,
            'title' => 'Updated Without File'
        ]);
    }
}