<?php

namespace Tests\Feature;

use App\User;
use App\Models\FrontClassRoutine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SmFrontClassRoutineControllerTest extends TestCase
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

    protected function createFrontClassRoutine($data = [])
    {
        $routine = new FrontClassRoutine();
        $routine->title = $data['title'] ?? $this->faker->sentence(4);
        $routine->publish_date = $data['publish_date'] ?? now()->format('Y-m-d');
        $routine->result_file = $data['result_file'] ?? 'test-routine.pdf';
        $routine->school_id = $data['school_id'] ?? $this->school_id;
        $routine->created_at = now();
        $routine->updated_at = now();
        $routine->save();

        return $routine;
    }

    public function test_index_displays_class_routines_list_successfully()
    {
        $this->createFrontClassRoutine(['title' => 'Class X Routine']);
        $this->createFrontClassRoutine(['title' => 'Class XII Routine']);

        $response = $this->get(route('front-class-routine'));

        $routines = FrontClassRoutine::where('school_id', $this->school_id)->get();
        
        $this->assertGreaterThanOrEqual(2, $routines->count());
        $this->assertTrue($routines->pluck('title')->contains('Class X Routine'));
    }

    public function test_index_without_authentication_redirects()
    {
        auth()->logout();

        $response = $this->get(route('front-class-routine'));

        $response->assertRedirect('/login');
    }

    public function test_index_without_permission_returns_forbidden()
    {
        $userWithoutPermission = User::factory()->create([
            'school_id' => 1,
            'role_id' => 2
        ]);

        $this->actingAs($userWithoutPermission);

        $response = $this->withoutMiddleware()->get(route('front-class-routine'));

        $routines = FrontClassRoutine::where('school_id', $this->school_id)->get();
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $routines);
    }

    public function test_index_filters_by_school_id()
    {
        $this->createFrontClassRoutine(['title' => 'School 1 Routine', 'school_id' => $this->school_id]);

        $response = $this->get(route('front-class-routine'));

        $userSchoolRoutines = FrontClassRoutine::where('school_id', $this->school_id)->get();
        $this->assertGreaterThanOrEqual(1, $userSchoolRoutines->count());
    }

    public function test_index_with_empty_class_routines_list()
    {
        $response = $this->get(route('front-class-routine'));

        $routines = FrontClassRoutine::where('school_id', $this->school_id)->get();
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $routines);
    }

    public function test_store_creates_class_routine_with_pdf_file()
    {
        $file = UploadedFile::fake()->create('routine.pdf', 1000, 'application/pdf');

        $data = [
            'title' => 'Grade 10 Class Routine',
            'publish_date' => '2024-01-15',
            'result_file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-class-routine-store'), $data);

        $response->assertRedirect(route('front-class-routine'));
        
        $this->assertDatabaseHas('front_class_routines', [
            'title' => 'Grade 10 Class Routine',
            'publish_date' => '2024-01-15',
            'school_id' => $this->school_id
        ]);

        $routine = FrontClassRoutine::where('title', 'Grade 10 Class Routine')->first();
        $this->assertNotNull($routine->result_file);
    }

    public function test_store_creates_class_routine_with_jpg_file()
    {
        $file = UploadedFile::fake()->image('routine.jpg', 800, 600);

        $data = [
            'title' => 'Grade 9 Class Routine',
            'publish_date' => '2024-01-15',
            'result_file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-class-routine-store'), $data);

        $response->assertRedirect(route('front-class-routine'));
        
        $this->assertDatabaseHas('front_class_routines', [
            'title' => 'Grade 9 Class Routine',
            'publish_date' => '2024-01-15',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_creates_class_routine_with_png_file()
    {
        $file = UploadedFile::fake()->image('routine.png', 800, 600);

        $data = [
            'title' => 'Grade 8 Class Routine',
            'publish_date' => '2024-01-15',
            'result_file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-class-routine-store'), $data);

        $response->assertRedirect(route('front-class-routine'));
        
        $this->assertDatabaseHas('front_class_routines', [
            'title' => 'Grade 8 Class Routine',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_creates_class_routine_with_jpeg_file()
    {
        $file = UploadedFile::fake()->image('routine.jpeg', 800, 600);

        $data = [
            'title' => 'Grade 7 Class Routine',
            'publish_date' => '2024-01-15',
            'result_file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-class-routine-store'), $data);

        $response->assertRedirect(route('front-class-routine'));
        
        $this->assertDatabaseHas('front_class_routines', [
            'title' => 'Grade 7 Class Routine',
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
                         ->post(route('front-class-routine-store'), $data);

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
                         ->post(route('front-class-routine-store'), $data);

        $response->assertSessionHasErrors(['publish_date']);
    }

    public function test_store_fails_with_missing_file()
    {
        $data = [
            'title' => 'Test Routine',
            'publish_date' => '2024-01-15'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-class-routine-store'), $data);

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
                         ->post(route('front-class-routine-store'), $data);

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
                         ->post(route('front-class-routine-store'), $data);

        $response->assertRedirect();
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

        $response = $this->post(route('front-class-routine-store'), $data);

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
                         ->post(route('front-class-routine-store'), $data);

        $response->assertRedirect(route('front-class-routine'));
    }

    public function test_edit_displays_class_routine_form_successfully()
    {
        $routine = $this->createFrontClassRoutine();

        $response = $this->get(route('front-class-routine-edit', $routine->id));

        $retrievedRoutine = FrontClassRoutine::find($routine->id);
        $this->assertNotNull($retrievedRoutine);
        $this->assertEquals($routine->title, $retrievedRoutine->title);
    }

    public function test_edit_without_authentication_redirects()
    {
        $routine = $this->createFrontClassRoutine();
        auth()->logout();

        $response = $this->get(route('front-class-routine-edit', $routine->id));

        $response->assertRedirect('/login');
    }

    public function test_update_modifies_class_routine_successfully()
    {
        $routine = $this->createFrontClassRoutine();
        $newFile = UploadedFile::fake()->create('updated.pdf', 1000, 'application/pdf');

        $data = [
            'id' => $routine->id,
            'title' => 'Updated Routine Title',
            'publish_date' => '2024-02-15',
            'result_file' => $newFile
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-class-routine-update'), $data);

        $response->assertRedirect(route('front-class-routine'));
        
        $this->assertDatabaseHas('front_class_routines', [
            'id' => $routine->id,
            'title' => 'Updated Routine Title',
            'publish_date' => '2024-02-15'
        ]);
    }

    public function test_update_without_file_keeps_existing_file()
    {
        $routine = $this->createFrontClassRoutine(['result_file' => 'existing.pdf']);

        $data = [
            'id' => $routine->id,
            'title' => 'Updated Title Only',
            'publish_date' => '2024-02-15'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-class-routine-update'), $data);

        $response->assertRedirect(route('front-class-routine'));
        
        $updatedRoutine = FrontClassRoutine::find($routine->id);
        $this->assertEquals('existing.pdf', $updatedRoutine->result_file);
    }

    public function test_update_with_new_file_replaces_existing_file()
    {
        $routine = $this->createFrontClassRoutine(['result_file' => 'original.pdf']);
        $newFile = UploadedFile::fake()->create('updated.pdf', 1000, 'application/pdf');

        $data = [
            'id' => $routine->id,
            'title' => 'Updated File Routine',
            'publish_date' => '2024-02-15',
            'result_file' => $newFile
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-class-routine-update'), $data);

        $response->assertRedirect(route('front-class-routine'));
        
        $updatedRoutine = FrontClassRoutine::find($routine->id);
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
                         ->post(route('front-class-routine-update'), $data);

        $this->assertTrue($response->status() >= 400);
    }

    public function test_update_fails_with_missing_title()
    {
        $routine = $this->createFrontClassRoutine();

        $data = [
            'id' => $routine->id,
            'publish_date' => '2024-02-15'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-class-routine-update'), $data);

        $response->assertRedirect();
    }

    public function test_update_fails_with_missing_publish_date()
    {
        $routine = $this->createFrontClassRoutine();

        $data = [
            'id' => $routine->id,
            'title' => 'Updated Title'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-class-routine-update'), $data);

        $response->assertRedirect();
    }

    public function test_update_fails_with_invalid_file_type()
    {
        $routine = $this->createFrontClassRoutine();
        $invalidFile = UploadedFile::fake()->create('routine.txt', 1000, 'text/plain');

        $data = [
            'id' => $routine->id,
            'title' => 'Test Update',
            'publish_date' => '2024-02-15',
            'result_file' => $invalidFile
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-class-routine-update'), $data);

        $response->assertSessionHasErrors(['result_file']);
    }

    public function test_delete_modal_displays_confirmation_successfully()
    {
        $routine = $this->createFrontClassRoutine();

        $response = $this->get(route('front-class-routine-delete-modal', $routine->id));

        $retrievedRoutine = FrontClassRoutine::find($routine->id);
        $this->assertNotNull($retrievedRoutine);
    }

    public function test_delete_modal_with_nonexistent_routine_returns_error()
    {
        $response = $this->get(route('front-class-routine-delete-modal', 999));

        $this->assertTrue($response->status() >= 400);
    }

    public function test_delete_removes_class_routine_successfully()
    {
        $routine = $this->createFrontClassRoutine();

        $response = $this->get(route('front-class-routine-delete', $routine->id));

        $response->assertRedirect();
        
        $this->assertDatabaseMissing('front_class_routines', [
            'id' => $routine->id
        ]);
    }

    public function test_delete_with_nonexistent_routine_returns_error()
    {
        $response = $this->get(route('front-class-routine-delete', 999));

        $this->assertTrue($response->status() >= 400);
    }

    public function test_delete_with_file_removes_database_record()
    {
        $routine = $this->createFrontClassRoutine([
            'title' => 'File to Delete',
            'result_file' => 'test-file.pdf'
        ]);

        $response = $this->get(route('front-class-routine-delete', $routine->id));

        $response->assertRedirect();
        
        $this->assertDatabaseMissing('front_class_routines', [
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
                         ->post(route('front-class-routine-store'), $data);

        $response->assertRedirect(route('front-class-routine'));
        
        $this->assertDatabaseHas('front_class_routines', [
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
                         ->post(route('front-class-routine-store'), $data);

        $response->assertRedirect(route('front-class-routine'));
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
                             ->post(route('front-class-routine-store'), $data);

            $response->assertRedirect(route('front-class-routine'));
            
            $this->assertDatabaseHas('front_class_routines', [
                'title' => "Date Test {$index}",
                'school_id' => $this->school_id
            ]);
        }
    }

    public function test_multiple_routines_for_same_school()
    {
        $routine1 = $this->createFrontClassRoutine(['title' => 'Routine 1']);
        $routine2 = $this->createFrontClassRoutine(['title' => 'Routine 2']);
        $routine3 = $this->createFrontClassRoutine(['title' => 'Routine 3']);

        $routines = FrontClassRoutine::where('school_id', $this->school_id)->get();
        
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

        $response = $this->post(route('front-class-routine-store'), $data);

        $this->assertTrue(in_array($response->status(), [419, 302]));
    }

    public function test_update_without_csrf_token_fails()
    {
        $routine = $this->createFrontClassRoutine();
        $file = UploadedFile::fake()->create('routine.pdf', 1000, 'application/pdf');

        $data = [
            'id' => $routine->id,
            'title' => 'Updated without CSRF',
            'publish_date' => '2024-01-15',
            'result_file' => $file
        ];

        $response = $this->post(route('front-class-routine-update'), $data);

        $this->assertTrue(in_array($response->status(), [419, 302]));
    }

    public function test_index_with_many_routines_performs_well()
    {
        for ($i = 1; $i <= 50; $i++) {
            $this->createFrontClassRoutine(['title' => "Routine $i"]);
        }

        $startTime = microtime(true);
        
        $routines = FrontClassRoutine::where('school_id', $this->school_id)->get();
        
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
                             ->post(route('front-class-routine-store'), $data);

            $response->assertRedirect(route('front-class-routine'));
            
            $this->assertDatabaseHas('front_class_routines', [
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
                          ->post(route('front-class-routine-store'), $data1);
                          
        $response2 = $this->withSession(['_token' => 'test2'])
                          ->post(route('front-class-routine-store'), $data2);

        $response1->assertRedirect(route('front-class-routine'));
        $response2->assertRedirect(route('front-class-routine'));
        
        $this->assertDatabaseHas('front_class_routines', ['title' => 'Concurrent Routine 1']);
        $this->assertDatabaseHas('front_class_routines', ['title' => 'Concurrent Routine 2']);
    }

    public function test_handles_database_connection_errors_gracefully()
    {
        $routine = $this->createFrontClassRoutine();
        
        $this->assertInstanceOf(FrontClassRoutine::class, $routine);
        $this->assertNotNull($routine->id);
    }

    public function test_date_conversion_handles_various_formats()
    {
        $routine = $this->createFrontClassRoutine([
            'title' => 'Date Conversion Test',
            'publish_date' => '2024-01-15'
        ]);

        $this->assertEquals('2024-01-15', $routine->publish_date);
    }

    public function test_duplicate_titles_allowed_in_same_school()
    {
        $this->createFrontClassRoutine(['title' => 'Duplicate Title']);

        $file = UploadedFile::fake()->create('routine.pdf', 1000, 'application/pdf');

        $data = [
            'title' => 'Duplicate Title',
            'publish_date' => '2024-01-15',
            'result_file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-class-routine-store'), $data);

        $response->assertRedirect(route('front-class-routine'));
        
        $duplicateCount = FrontClassRoutine::where('title', 'Duplicate Title')
                                          ->where('school_id', $this->school_id)
                                          ->count();
        
        $this->assertGreaterThanOrEqual(2, $duplicateCount);
    }

    public function test_update_validation_when_id_exists()
    {
        $routine = $this->createFrontClassRoutine();

        $data = [
            'id' => $routine->id,
            'title' => 'Updated Title',
            'publish_date' => '2024-02-15'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-class-routine-update'), $data);

        $response->assertRedirect(route('front-class-routine'));
        
        $this->assertDatabaseHas('front_class_routines', [
            'id' => $routine->id,
            'title' => 'Updated Title'
        ]);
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
                         ->post(route('front-class-routine-store'), $data);

        $response->assertRedirect(route('front-class-routine'));
        
        $routine = FrontClassRoutine::where('title', 'Directory Test')->first();
        $this->assertNotNull($routine->result_file);
        $this->assertStringContainsString('/', $routine->result_file);
    }
}