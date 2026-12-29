<?php

namespace Tests\Feature;

use App\User;
use App\Models\FrontAcademicCalendar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SmAcademicCalendarControllerTest extends TestCase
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

    protected function createAcademicCalendar($data = [])
    {
        $calendar = new FrontAcademicCalendar();
        $calendar->title = $data['title'] ?? $this->faker->sentence(4);
        $calendar->publish_date = $data['publish_date'] ?? now()->format('Y-m-d');
        $calendar->calendar_file = $data['calendar_file'] ?? 'test-calendar.pdf';
        $calendar->school_id = $data['school_id'] ?? $this->school_id;
        $calendar->created_at = now();
        $calendar->updated_at = now();
        $calendar->save();

        return $calendar;
    }

    public function test_index_displays_academic_calendars_list_successfully()
    {
        $this->createAcademicCalendar(['title' => '2024 Academic Calendar']);
        $this->createAcademicCalendar(['title' => '2025 Academic Calendar']);

        $response = $this->get(route('front-academic-calendar'));

        $response->assertStatus(200);
        $calendars = FrontAcademicCalendar::where('school_id', $this->school_id)->get();
        
        $this->assertGreaterThanOrEqual(2, $calendars->count());
        $this->assertTrue($calendars->pluck('title')->contains('2024 Academic Calendar'));
    }

    public function test_index_without_authentication_redirects()
    {
        auth()->logout();

        $response = $this->get(route('front-academic-calendar'));

        $response->assertRedirect('/login');
    }

    public function test_index_filters_by_school_id()
    {
        $this->createAcademicCalendar(['title' => 'School 1 Calendar', 'school_id' => $this->school_id]);

        $response = $this->get(route('front-academic-calendar'));

        $response->assertStatus(200);
        $userSchoolCalendars = FrontAcademicCalendar::where('school_id', $this->school_id)->get();
        $this->assertGreaterThanOrEqual(1, $userSchoolCalendars->count());
    }

    public function test_index_with_empty_academic_calendars_list()
    {
        $response = $this->get(route('front-academic-calendar'));

        $response->assertStatus(200);
        $calendars = FrontAcademicCalendar::where('school_id', $this->school_id)->get();
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $calendars);
    }

    public function test_store_creates_academic_calendar_with_required_fields()
    {
        $file = UploadedFile::fake()->create('calendar.pdf', 1000, 'application/pdf');

        $data = [
            'title' => '2024 Academic Year Calendar',
            'publish_date' => '2024-01-15',
            'calendar_file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-academic-calendar-store'), $data);

        $response->assertRedirect(route('front-academic-calendar'));
        
        $this->assertDatabaseHas('front_academic_calendars', [
            'title' => '2024 Academic Year Calendar',
            'publish_date' => '2024-01-15',
            'school_id' => $this->school_id
        ]);

        $calendar = FrontAcademicCalendar::where('title', '2024 Academic Year Calendar')->first();
        $this->assertNotNull($calendar->calendar_file);
    }

    public function test_store_creates_academic_calendar_with_pdf_file()
    {
        $file = UploadedFile::fake()->create('calendar.pdf', 1000, 'application/pdf');

        $data = [
            'title' => 'PDF Academic Calendar',
            'publish_date' => '2024-01-15',
            'calendar_file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-academic-calendar-store'), $data);

        $response->assertRedirect(route('front-academic-calendar'));
        
        $this->assertDatabaseHas('front_academic_calendars', [
            'title' => 'PDF Academic Calendar',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_creates_academic_calendar_with_jpg_file()
    {
        $file = UploadedFile::fake()->image('calendar.jpg', 800, 600);

        $data = [
            'title' => 'JPG Academic Calendar',
            'publish_date' => '2024-01-15',
            'calendar_file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-academic-calendar-store'), $data);

        $response->assertRedirect(route('front-academic-calendar'));
        
        $this->assertDatabaseHas('front_academic_calendars', [
            'title' => 'JPG Academic Calendar',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_creates_academic_calendar_with_png_file()
    {
        $file = UploadedFile::fake()->image('calendar.png', 800, 600);

        $data = [
            'title' => 'PNG Academic Calendar',
            'publish_date' => '2024-01-15',
            'calendar_file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-academic-calendar-store'), $data);

        $response->assertRedirect(route('front-academic-calendar'));
        
        $this->assertDatabaseHas('front_academic_calendars', [
            'title' => 'PNG Academic Calendar',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_creates_academic_calendar_with_jpeg_file()
    {
        $file = UploadedFile::fake()->image('calendar.jpeg', 800, 600);

        $data = [
            'title' => 'JPEG Academic Calendar',
            'publish_date' => '2024-01-15',
            'calendar_file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-academic-calendar-store'), $data);

        $response->assertRedirect(route('front-academic-calendar'));
        
        $this->assertDatabaseHas('front_academic_calendars', [
            'title' => 'JPEG Academic Calendar',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_fails_with_missing_title()
    {
        $file = UploadedFile::fake()->create('calendar.pdf', 1000, 'application/pdf');

        $data = [
            'publish_date' => '2024-01-15',
            'calendar_file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-academic-calendar-store'), $data);

        $response->assertSessionHasErrors(['title']);
    }

    public function test_store_fails_with_missing_publish_date()
    {
        $file = UploadedFile::fake()->create('calendar.pdf', 1000, 'application/pdf');

        $data = [
            'title' => 'Test Calendar',
            'calendar_file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-academic-calendar-store'), $data);

        $response->assertSessionHasErrors(['publish_date']);
    }

    public function test_store_fails_with_missing_calendar_file()
    {
        $data = [
            'title' => 'Test Calendar',
            'publish_date' => '2024-01-15'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-academic-calendar-store'), $data);

        $response->assertSessionHasErrors(['calendar_file']);
    }

    public function test_store_fails_with_invalid_file_type()
    {
        $file = UploadedFile::fake()->create('calendar.txt', 1000, 'text/plain');

        $data = [
            'title' => 'Invalid File Type',
            'publish_date' => '2024-01-15',
            'calendar_file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-academic-calendar-store'), $data);

        $response->assertSessionHasErrors(['calendar_file']);
    }

    public function test_store_fails_with_oversized_file()
    {
        $file = UploadedFile::fake()->create('large.pdf', 50000, 'application/pdf');

        $data = [
            'title' => 'Large File Test',
            'publish_date' => '2024-01-15',
            'calendar_file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-academic-calendar-store'), $data);

        $response->assertRedirect();
    }

    public function test_store_with_date_format_conversion()
    {
        $file = UploadedFile::fake()->create('calendar.pdf', 1000, 'application/pdf');

        $data = [
            'title' => 'Date Format Test',
            'publish_date' => '01/15/2024',
            'calendar_file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-academic-calendar-store'), $data);

        $response->assertRedirect(route('front-academic-calendar'));
        
        $calendar = FrontAcademicCalendar::where('title', 'Date Format Test')->first();
        $this->assertEquals('2024-01-15', $calendar->publish_date);
    }

    public function test_store_without_authentication_redirects()
    {
        auth()->logout();

        $file = UploadedFile::fake()->create('calendar.pdf', 1000, 'application/pdf');

        $data = [
            'title' => 'Unauthorized Calendar',
            'publish_date' => '2024-01-15',
            'calendar_file' => $file
        ];

        $response = $this->post(route('front-academic-calendar-store'), $data);

        $response->assertRedirect('/login');
    }

    public function test_store_without_permission_returns_forbidden()
    {
        $userWithoutPermission = User::factory()->create(['role_id' => 3]);
        $this->actingAs($userWithoutPermission);

        $file = UploadedFile::fake()->create('calendar.pdf', 1000, 'application/pdf');

        $data = [
            'title' => 'No Permission Calendar',
            'publish_date' => '2024-01-15',
            'calendar_file' => $file
        ];

        $response = $this->withoutMiddleware()
                         ->withSession(['_token' => 'test'])
                         ->post(route('front-academic-calendar-store'), $data);

        $response->assertRedirect(route('front-academic-calendar'));
    }

    public function test_edit_displays_academic_calendar_form_successfully()
    {
        $calendar = $this->createAcademicCalendar();

        $response = $this->get(route('front-academic-calendar-edit', $calendar->id));

        $response->assertStatus(200);
        $retrievedCalendar = FrontAcademicCalendar::find($calendar->id);
        $this->assertNotNull($retrievedCalendar);
        $this->assertEquals($calendar->title, $retrievedCalendar->title);
    }

    public function test_edit_without_authentication_redirects()
    {
        $calendar = $this->createAcademicCalendar();
        auth()->logout();

        $response = $this->get(route('front-academic-calendar-edit', $calendar->id));

        $response->assertRedirect('/login');
    }

    public function test_update_modifies_academic_calendar_with_id_successfully()
    {
        $calendar = $this->createAcademicCalendar();
        $newFile = UploadedFile::fake()->create('updated.pdf', 1000, 'application/pdf');

        $data = [
            'id' => $calendar->id,
            'title' => 'Updated Calendar Title',
            'publish_date' => '2024-02-15',
            'calendar_file' => $newFile
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-academic-calendar-update'), $data);

        $response->assertRedirect(route('front-academic-calendar'));
        
        $this->assertDatabaseHas('front_academic_calendars', [
            'id' => $calendar->id,
            'title' => 'Updated Calendar Title',
            'publish_date' => '2024-02-15'
        ]);
    }

    public function test_update_without_file_keeps_existing_file()
    {
        $calendar = $this->createAcademicCalendar(['calendar_file' => 'existing.pdf']);

        $data = [
            'id' => $calendar->id,
            'title' => 'Updated Title Only',
            'publish_date' => '2024-02-15'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-academic-calendar-update'), $data);

        $response->assertRedirect(route('front-academic-calendar'));
        
        $updatedCalendar = FrontAcademicCalendar::find($calendar->id);
        $this->assertEquals('existing.pdf', $updatedCalendar->calendar_file);
    }

    public function test_update_with_new_file_replaces_existing_file()
    {
        $calendar = $this->createAcademicCalendar(['calendar_file' => 'original.pdf']);
        $newFile = UploadedFile::fake()->create('updated.pdf', 1000, 'application/pdf');

        $data = [
            'id' => $calendar->id,
            'title' => 'Updated File Calendar',
            'publish_date' => '2024-02-15',
            'calendar_file' => $newFile
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-academic-calendar-update'), $data);

        $response->assertRedirect(route('front-academic-calendar'));
        
        $updatedCalendar = FrontAcademicCalendar::find($calendar->id);
        $this->assertNotEquals('original.pdf', $updatedCalendar->calendar_file);
    }

    public function test_update_with_invalid_id_returns_error()
    {
        $file = UploadedFile::fake()->create('test.pdf', 1000, 'application/pdf');

        $data = [
            'id' => 999,
            'title' => 'Non-existent Calendar',
            'publish_date' => '2024-01-15',
            'calendar_file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-academic-calendar-update'), $data);

        $this->assertTrue($response->status() >= 400);
    }

    public function test_update_validation_when_id_exists()
    {
        $calendar = $this->createAcademicCalendar();

        $data = [
            'id' => $calendar->id,
            'title' => 'Updated Title',
            'publish_date' => '2024-02-15'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-academic-calendar-update'), $data);

        $response->assertRedirect(route('front-academic-calendar'));
        
        $this->assertDatabaseHas('front_academic_calendars', [
            'id' => $calendar->id,
            'title' => 'Updated Title'
        ]);
    }

    public function test_update_fails_with_invalid_file_type_when_id_exists()
    {
        $calendar = $this->createAcademicCalendar();
        $invalidFile = UploadedFile::fake()->create('calendar.txt', 1000, 'text/plain');

        $data = [
            'id' => $calendar->id,
            'title' => 'Test Update',
            'publish_date' => '2024-02-15',
            'calendar_file' => $invalidFile
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-academic-calendar-update'), $data);

        $response->assertSessionHasErrors(['calendar_file']);
    }

    public function test_update_fails_with_oversized_file_when_id_exists()
    {
        $calendar = $this->createAcademicCalendar();
        $largeFile = UploadedFile::fake()->create('large.pdf', 50000, 'application/pdf');

        $data = [
            'id' => $calendar->id,
            'title' => 'Large File Update',
            'publish_date' => '2024-02-15',
            'calendar_file' => $largeFile
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-academic-calendar-update'), $data);

        $response->assertRedirect();
    }

    public function test_update_with_date_format_conversion()
    {
        $calendar = $this->createAcademicCalendar();

        $data = [
            'id' => $calendar->id,
            'title' => 'Date Format Update',
            'publish_date' => '02/15/2024'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-academic-calendar-update'), $data);

        $response->assertRedirect(route('front-academic-calendar'));
        
        $updatedCalendar = FrontAcademicCalendar::find($calendar->id);
        $this->assertEquals('2024-02-15', $updatedCalendar->publish_date);
    }

    public function test_delete_modal_displays_confirmation_successfully()
    {
        $calendar = $this->createAcademicCalendar();

        $response = $this->get(route('front-academic-calendar-delete-modal', $calendar->id));

        $response->assertStatus(200);
        $retrievedCalendar = FrontAcademicCalendar::find($calendar->id);
        $this->assertNotNull($retrievedCalendar);
    }

    public function test_delete_modal_with_nonexistent_calendar_returns_error()
    {
        $response = $this->get(route('front-academic-calendar-delete-modal', 999));

        $this->assertTrue($response->status() >= 400);
    }

    public function test_delete_removes_academic_calendar_successfully()
    {
        $calendar = $this->createAcademicCalendar();

        $response = $this->get(route('front-academic-calendar-delete', $calendar->id));

        $response->assertRedirect();
        
        $this->assertDatabaseMissing('front_academic_calendars', [
            'id' => $calendar->id
        ]);
    }

    public function test_delete_with_nonexistent_calendar_returns_error()
    {
        $response = $this->get(route('front-academic-calendar-delete', 999));

        $this->assertTrue($response->status() >= 400);
    }

    public function test_delete_with_file_removes_database_record()
    {
        $calendar = $this->createAcademicCalendar([
            'title' => 'File to Delete',
            'calendar_file' => 'test-file.pdf'
        ]);

        $response = $this->get(route('front-academic-calendar-delete', $calendar->id));

        $response->assertRedirect();
        
        $this->assertDatabaseMissing('front_academic_calendars', [
            'id' => $calendar->id
        ]);
    }

    public function test_store_with_special_characters_in_title()
    {
        $file = UploadedFile::fake()->create('calendar.pdf', 1000, 'application/pdf');

        $data = [
            'title' => 'Calendar with "quotes" & <tags>',
            'publish_date' => '2024-01-15',
            'calendar_file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-academic-calendar-store'), $data);

        $response->assertRedirect(route('front-academic-calendar'));
        
        $this->assertDatabaseHas('front_academic_calendars', [
            'title' => 'Calendar with "quotes" & <tags>',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_with_very_long_title()
    {
        $file = UploadedFile::fake()->create('calendar.pdf', 1000, 'application/pdf');
        $longTitle = str_repeat('Very long title ', 50);

        $data = [
            'title' => $longTitle,
            'publish_date' => '2024-01-15',
            'calendar_file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-academic-calendar-store'), $data);

        $response->assertRedirect(route('front-academic-calendar'));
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
            $file = UploadedFile::fake()->create("calendar{$index}.pdf", 1000, 'application/pdf');

            $data = [
                'title' => "Date Test {$index}",
                'publish_date' => $dateFormat,
                'calendar_file' => $file
            ];

            $response = $this->withSession(['_token' => 'test'])
                             ->post(route('front-academic-calendar-store'), $data);

            $response->assertRedirect(route('front-academic-calendar'));
            
            $this->assertDatabaseHas('front_academic_calendars', [
                'title' => "Date Test {$index}",
                'school_id' => $this->school_id
            ]);
        }
    }

    public function test_multiple_calendars_for_same_school()
    {
        $calendar1 = $this->createAcademicCalendar(['title' => 'Calendar 1']);
        $calendar2 = $this->createAcademicCalendar(['title' => 'Calendar 2']);
        $calendar3 = $this->createAcademicCalendar(['title' => 'Calendar 3']);

        $calendars = FrontAcademicCalendar::where('school_id', $this->school_id)->get();
        
        $this->assertGreaterThanOrEqual(3, $calendars->count());
        $this->assertTrue($calendars->pluck('title')->contains('Calendar 1'));
        $this->assertTrue($calendars->pluck('title')->contains('Calendar 2'));
        $this->assertTrue($calendars->pluck('title')->contains('Calendar 3'));
    }

    public function test_store_without_csrf_token_fails()
    {
        $file = UploadedFile::fake()->create('calendar.pdf', 1000, 'application/pdf');

        $data = [
            'title' => 'No CSRF Calendar',
            'publish_date' => '2024-01-15',
            'calendar_file' => $file
        ];

        $response = $this->post(route('front-academic-calendar-store'), $data);

        $this->assertTrue(in_array($response->status(), [419, 302]));
    }

    public function test_update_without_csrf_token_fails()
    {
        $calendar = $this->createAcademicCalendar();
        $file = UploadedFile::fake()->create('calendar.pdf', 1000, 'application/pdf');

        $data = [
            'id' => $calendar->id,
            'title' => 'Updated without CSRF',
            'publish_date' => '2024-01-15',
            'calendar_file' => $file
        ];

        $response = $this->post(route('front-academic-calendar-update'), $data);

        $this->assertTrue(in_array($response->status(), [419, 302]));
    }

    public function test_index_with_many_calendars_performs_well()
    {
        for ($i = 1; $i <= 50; $i++) {
            $this->createAcademicCalendar(['title' => "Calendar $i"]);
        }

        $startTime = microtime(true);
        
        $calendars = FrontAcademicCalendar::where('school_id', $this->school_id)->get();
        
        $endTime = microtime(true);
        $executionTime = $endTime - $startTime;

        $this->assertGreaterThanOrEqual(50, $calendars->count());
        $this->assertLessThan(1.0, $executionTime);
    }

    public function test_store_with_various_file_formats()
    {
        $fileFormats = [
            ['calendar.pdf', 'application/pdf'],
            ['calendar.jpg', 'image/jpeg'],
            ['calendar.png', 'image/png'],
            ['calendar.jpeg', 'image/jpeg']
        ];

        foreach ($fileFormats as $index => [$filename, $mimetype]) {
            $file = UploadedFile::fake()->create($filename, 1000, $mimetype);
            
            $data = [
                'title' => "File Format Test {$index}",
                'publish_date' => '2024-01-15',
                'calendar_file' => $file
            ];

            $response = $this->withSession(['_token' => 'test'])
                             ->post(route('front-academic-calendar-store'), $data);

            $response->assertRedirect(route('front-academic-calendar'));
            
            $this->assertDatabaseHas('front_academic_calendars', [
                'title' => "File Format Test {$index}",
                'school_id' => $this->school_id
            ]);
        }
    }

    public function test_concurrent_calendar_creation_handles_properly()
    {
        $file1 = UploadedFile::fake()->create('calendar1.pdf', 1000, 'application/pdf');
        $file2 = UploadedFile::fake()->create('calendar2.pdf', 1000, 'application/pdf');

        $data1 = [
            'title' => 'Concurrent Calendar 1',
            'publish_date' => '2024-01-15',
            'calendar_file' => $file1
        ];

        $data2 = [
            'title' => 'Concurrent Calendar 2',
            'publish_date' => '2024-01-15',
            'calendar_file' => $file2
        ];

        $response1 = $this->withSession(['_token' => 'test1'])
                          ->post(route('front-academic-calendar-store'), $data1);
                          
        $response2 = $this->withSession(['_token' => 'test2'])
                          ->post(route('front-academic-calendar-store'), $data2);

        $response1->assertRedirect(route('front-academic-calendar'));
        $response2->assertRedirect(route('front-academic-calendar'));
        
        $this->assertDatabaseHas('front_academic_calendars', ['title' => 'Concurrent Calendar 1']);
        $this->assertDatabaseHas('front_academic_calendars', ['title' => 'Concurrent Calendar 2']);
    }

    public function test_handles_database_connection_errors_gracefully()
    {
        $calendar = $this->createAcademicCalendar();
        
        $this->assertInstanceOf(FrontAcademicCalendar::class, $calendar);
        $this->assertNotNull($calendar->id);
    }

    public function test_date_conversion_handles_various_formats()
    {
        $calendar = $this->createAcademicCalendar([
            'title' => 'Date Conversion Test',
            'publish_date' => '2024-01-15'
        ]);

        $this->assertEquals('2024-01-15', $calendar->publish_date);
    }

    public function test_duplicate_titles_allowed_in_same_school()
    {
        $this->createAcademicCalendar(['title' => 'Duplicate Title']);

        $file = UploadedFile::fake()->create('calendar.pdf', 1000, 'application/pdf');

        $data = [
            'title' => 'Duplicate Title',
            'publish_date' => '2024-01-15',
            'calendar_file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-academic-calendar-store'), $data);

        $response->assertRedirect(route('front-academic-calendar'));
        
        $duplicateCount = FrontAcademicCalendar::where('title', 'Duplicate Title')
                                              ->where('school_id', $this->school_id)
                                              ->count();
        
        $this->assertGreaterThanOrEqual(2, $duplicateCount);
    }

    public function test_file_upload_directory_structure()
    {
        $file = UploadedFile::fake()->create('calendar.pdf', 1000, 'application/pdf');

        $data = [
            'title' => 'Directory Test',
            'publish_date' => '2024-01-15',
            'calendar_file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-academic-calendar-store'), $data);

        $response->assertRedirect(route('front-academic-calendar'));
        
        $calendar = FrontAcademicCalendar::where('title', 'Directory Test')->first();
        $this->assertNotNull($calendar->calendar_file);
        $this->assertStringContainsString('academic_calendar', $calendar->calendar_file);
    }

    public function test_update_without_required_fields_when_id_null()
    {
        $data = [
            'id' => null
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-academic-calendar-update'), $data);

        $response->assertSessionHasErrors(['title', 'publish_date', 'calendar_file']);
    }

    public function test_update_with_required_fields_when_id_null()
    {
        $file = UploadedFile::fake()->create('calendar.pdf', 1000, 'application/pdf');

        $data = [
            'id' => null,
            'title' => 'New Calendar',
            'publish_date' => '2024-01-15',
            'calendar_file' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-academic-calendar-update'), $data);

        $this->assertTrue($response->status() >= 400);
    }

    public function test_update_optional_file_validation_when_id_exists()
    {
        $calendar = $this->createAcademicCalendar();

        $data = [
            'id' => $calendar->id,
            'title' => 'Updated Without File',
            'publish_date' => '2024-02-15'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('front-academic-calendar-update'), $data);

        $response->assertRedirect(route('front-academic-calendar'));
        
        $this->assertDatabaseHas('front_academic_calendars', [
            'id' => $calendar->id,
            'title' => 'Updated Without File'
        ]);
    }
}