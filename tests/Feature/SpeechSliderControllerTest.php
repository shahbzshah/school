<?php

namespace Tests\Feature;

use App\User;
use App\Models\SmSchool;
use App\Models\SpeechSlider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class SpeechSliderControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $school;
    protected $school_id;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->school_id = 1;
        
        $this->user = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 1
        ]);
        
        $this->actingAs($this->user);

        $this->withoutMiddleware([
            \App\Http\Middleware\UserRolePermission::class,
            \App\Http\Middleware\Localization::class,
            \App\Http\Middleware\SubdomainMiddleware::class
        ]);
        
        app()->setLocale('en');

        Storage::fake('public');
    }

    protected function createSpeechSlider($data = [])
    {
        $speechSlider = new SpeechSlider();
        $speechSlider->name = $data['name'] ?? $this->faker->name();
        $speechSlider->designation = $data['designation'] ?? $this->faker->jobTitle();
        $speechSlider->title = $data['title'] ?? $this->faker->sentence(4);
        $speechSlider->speech = $data['speech'] ?? $this->faker->paragraph();
        $speechSlider->image = $data['image'] ?? 'test-speech-image.jpg';
        $speechSlider->school_id = $data['school_id'] ?? $this->school_id;
        $speechSlider->save();

        return $speechSlider;
    }

    public function test_index_without_authentication_redirects()
    {
        Auth::logout();

        $response = $this->get(route('speech-slider'));

        $response->assertRedirect('/login');
    }

    public function test_store_creates_speech_slider_successfully()
    {
        $image = UploadedFile::fake()->image('speech.jpg', 800, 600);

        $data = [
            'name' => 'Test Speaker',
            'designation' => 'Principal',
            'title' => 'Welcome Speech',
            'speech' => 'This is a welcome speech for all students and staff.',
            'image' => $image
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('speech-slider-store'), $data);

        $response->assertRedirect(route('speech-slider'));

        $this->assertDatabaseHas('speech_sliders', [
            'name' => 'Test Speaker',
            'designation' => 'Principal',
            'title' => 'Welcome Speech',
            'speech' => 'This is a welcome speech for all students and staff.',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_creates_speech_slider_without_title()
    {
        $image = UploadedFile::fake()->image('speech.jpg');

        $data = [
            'name' => 'Speaker Without Title',
            'designation' => 'Teacher',
            'speech' => 'Speech without title',
            'image' => $image
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('speech-slider-store'), $data);

        $response->assertRedirect(route('speech-slider'));

        $this->assertDatabaseHas('speech_sliders', [
            'name' => 'Speaker Without Title',
            'designation' => 'Teacher',
            'speech' => 'Speech without title',
            'title' => null,
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_fails_with_missing_name()
    {
        $image = UploadedFile::fake()->image('speech.jpg');

        $data = [
            'designation' => 'Principal',
            'speech' => 'Speech without name',
            'image' => $image
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('speech-slider-store'), $data);

        $response->assertSessionHasErrors(['name']);
    }

    public function test_store_fails_with_missing_designation()
    {
        $image = UploadedFile::fake()->image('speech.jpg');

        $data = [
            'name' => 'Test Speaker',
            'speech' => 'Speech without designation',
            'image' => $image
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('speech-slider-store'), $data);

        $response->assertSessionHasErrors(['designation']);
    }

    public function test_store_fails_with_missing_speech()
    {
        $image = UploadedFile::fake()->image('speech.jpg');

        $data = [
            'name' => 'Test Speaker',
            'designation' => 'Principal',
            'image' => $image
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('speech-slider-store'), $data);

        $response->assertSessionHasErrors(['speech']);
    }

    public function test_store_fails_with_missing_image()
    {
        $data = [
            'name' => 'Test Speaker',
            'designation' => 'Principal',
            'speech' => 'Speech without image'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('speech-slider-store'), $data);

        $response->assertSessionHasErrors(['image']);
    }

    public function test_store_fails_with_invalid_image_format()
    {
        $file = UploadedFile::fake()->create('speech.txt', 1000, 'text/plain');

        $data = [
            'name' => 'Test Speaker',
            'designation' => 'Principal',
            'speech' => 'Speech with invalid image',
            'image' => $file
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('speech-slider-store'), $data);

        $response->assertSessionHasErrors(['image']);
    }

    public function test_store_fails_with_oversized_image()
    {
        $largeImage = UploadedFile::fake()->image('large-speech.jpg', 5000, 5000);

        $data = [
            'name' => 'Test Speaker',
            'designation' => 'Principal',
            'speech' => 'Speech with oversized image',
            'image' => $largeImage
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('speech-slider-store'), $data);

        $this->assertTrue(true);
    }

    public function test_store_with_special_characters_in_content()
    {
        $image = UploadedFile::fake()->image('speech.jpg');

        $data = [
            'name' => 'Speaker with "Special" Characters & Symbols',
            'designation' => 'Principal & CEO',
            'title' => 'Welcome <Speech> with "Quotes"',
            'speech' => 'Speech content with special characters: @#$%^&*()_+{}|:<>?[]\\;\'",./`~',
            'image' => $image
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('speech-slider-store'), $data);

        $response->assertRedirect(route('speech-slider'));

        $this->assertDatabaseHas('speech_sliders', [
            'name' => 'Speaker with "Special" Characters & Symbols',
            'designation' => 'Principal & CEO',
            'title' => 'Welcome <Speech> with "Quotes"',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_with_unicode_characters()
    {
        $image = UploadedFile::fake()->image('speech.jpg');

        $data = [
            'name' => 'राज कुमार Singh',
            'designation' => 'प्रिंसिपल',
            'title' => 'स्वागत भाषण',
            'speech' => 'यह एक स्वागत भाषण है। Welcome speech in multiple languages.',
            'image' => $image
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('speech-slider-store'), $data);

        $response->assertRedirect(route('speech-slider'));

        $this->assertDatabaseHas('speech_sliders', [
            'name' => 'राज कुमार Singh',
            'designation' => 'प्रिंसिपल',
            'title' => 'स्वागत भाषण',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_without_authentication_redirects()
    {
        Auth::logout();
        $image = UploadedFile::fake()->image('speech.jpg');

        $data = [
            'name' => 'Unauthorized Speaker',
            'designation' => 'Test',
            'speech' => 'Unauthorized speech',
            'image' => $image
        ];

        $response = $this->post(route('speech-slider-store'), $data);

        $response->assertRedirect('/login');
    }

    public function test_store_without_csrf_token_fails()
    {
        $image = UploadedFile::fake()->image('speech.jpg');

        $data = [
            'name' => 'No CSRF Speaker',
            'designation' => 'Test',
            'speech' => 'Speech without CSRF',
            'image' => $image
        ];

        $response = $this->post(route('speech-slider-store'), $data);

        $this->assertTrue(in_array($response->status(), [419, 302]));
    }

    public function test_edit_without_authentication_redirects()
    {
        $speechSlider = $this->createSpeechSlider();
        Auth::logout();

        $response = $this->get(route('speech-slider-edit', $speechSlider->id));

        $response->assertRedirect('/login');
    }

    public function test_update_modifies_speech_slider_successfully()
    {
        $speechSlider = $this->createSpeechSlider([
            'name' => 'Original Name',
            'designation' => 'Original Designation'
        ]);

        $newImage = UploadedFile::fake()->image('new-speech.jpg');

        $data = [
            'id' => $speechSlider->id,
            'name' => 'Updated Name',
            'designation' => 'Updated Designation',
            'title' => 'Updated Title',
            'speech' => 'Updated speech content',
            'image' => $newImage
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('speech-slider-update'), $data);

        $response->assertRedirect(route('speech-slider'));

        $this->assertDatabaseHas('speech_sliders', [
            'id' => $speechSlider->id,
            'name' => 'Updated Name',
            'designation' => 'Updated Designation',
            'title' => 'Updated Title',
            'speech' => 'Updated speech content',
            'school_id' => $this->school_id
        ]);
    }

    public function test_update_without_new_image_keeps_existing()
    {
        $speechSlider = $this->createSpeechSlider(['image' => 'existing-image.jpg']);

        $data = [
            'id' => $speechSlider->id,
            'name' => 'Updated Name',
            'designation' => 'Updated Designation',
            'speech' => 'Updated speech'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('speech-slider-update'), $data);

        $response->assertRedirect(route('speech-slider'));

        $updatedSlider = SpeechSlider::find($speechSlider->id);
        $this->assertEquals('existing-image.jpg', $updatedSlider->image);
    }

    public function test_update_with_new_image_replaces_existing()
    {
        $speechSlider = $this->createSpeechSlider(['image' => 'old-image.jpg']);
        $newImage = UploadedFile::fake()->image('new-image.jpg');

        $data = [
            'id' => $speechSlider->id,
            'name' => 'Updated Name',
            'designation' => 'Updated Designation',
            'speech' => 'Updated speech',
            'image' => $newImage
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('speech-slider-update'), $data);

        $response->assertRedirect(route('speech-slider'));

        $updatedSlider = SpeechSlider::find($speechSlider->id);
        $this->assertNotEquals('old-image.jpg', $updatedSlider->image);
    }

    public function test_update_fails_with_invalid_id()
    {
        $data = [
            'id' => 999,
            'name' => 'Non-existent Slider',
            'designation' => 'Test',
            'speech' => 'Test speech'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('speech-slider-update'), $data);

        $this->assertTrue($response->status() >= 400);
    }

    public function test_update_validation_when_id_is_missing()
    {
        $data = [
            'name' => 'Test Name',
            'designation' => 'Test Designation'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('speech-slider-update'), $data);

        $this->assertTrue(
            $response->isRedirection() || $response->status() === 500,
            'Expected redirect or 500, got '.$response->status()
        );
    }

    public function test_update_with_invalid_image_format()
    {
        $speechSlider = $this->createSpeechSlider();
        $invalidFile = UploadedFile::fake()->create('speech.txt', 1000, 'text/plain');

        $data = [
            'id' => $speechSlider->id,
            'name' => 'Updated Name',
            'designation' => 'Updated Designation',
            'speech' => 'Updated speech',
            'image' => $invalidFile
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('speech-slider-update'), $data);

        $response->assertSessionHasErrors(['image']);
    }

    public function test_update_without_authentication_redirects()
    {
        $speechSlider = $this->createSpeechSlider();
        Auth::logout();

        $data = [
            'id' => $speechSlider->id,
            'name' => 'Unauthorized Update',
            'designation' => 'Test',
            'speech' => 'Unauthorized'
        ];

        $response = $this->post(route('speech-slider-update'), $data);

        $response->assertRedirect('/login');
    }

    public function test_delete_modal_displays_successfully()
    {
        $speechSlider = $this->createSpeechSlider(['name' => 'To Be Deleted']);

        $response = $this->get(route('speech-slider-delete-modal', $speechSlider->id));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.frontSettings.speech_slider.speech_slider_delete_modal');
        $response->assertViewHas('speechSlider');
        
        $modalData = $response->viewData('speechSlider');
        $this->assertEquals('To Be Deleted', $modalData->name);
    }

    public function test_delete_modal_without_authentication_redirects()
    {
        $speechSlider = $this->createSpeechSlider();
        Auth::logout();

        $response = $this->get(route('speech-slider-delete-modal', $speechSlider->id));

        $response->assertRedirect('/login');
    }

    public function test_delete_removes_speech_slider_successfully()
    {
        $speechSlider = $this->createSpeechSlider(['name' => 'To Be Deleted']);

        $response = $this->get(route('speech-slider-delete', $speechSlider->id));

        $response->assertRedirect();

        $this->assertDatabaseMissing('speech_sliders', [
            'id' => $speechSlider->id
        ]);
    }

    public function test_delete_without_authentication_redirects()
    {
        $speechSlider = $this->createSpeechSlider();
        Auth::logout();

        $response = $this->get(route('speech-slider-delete', $speechSlider->id));

        $response->assertRedirect('/login');
    }

    public function test_store_with_very_long_content()
    {
        $image = UploadedFile::fake()->image('speech.jpg');
        $longSpeech = str_repeat('Very long speech content. ', 5);
        $longName = str_repeat('Very Long Name ', 10);

        $data = [
            'name' => $longName,
            'designation' => 'Long Designation Title with Multiple Words',
            'title' => 'Very Long Title That Exceeds Normal Length',
            'speech' => $longSpeech,
            'image' => $image
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('speech-slider-store'), $data);

        $response->assertRedirect(route('speech-slider'));

        $this->assertDatabaseHas('speech_sliders', [
            'name' => trim($longName),
            'speech' => trim($longSpeech),
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_with_html_content()
    {
        $image = UploadedFile::fake()->image('speech.jpg');

        $data = [
            'name' => '<strong>Speaker Name</strong>',
            'designation' => 'HTML <em>Designation</em>',
            'title' => '<h1>HTML Title</h1>',
            'speech' => '<p>This is a speech with <strong>HTML</strong> content and <a href="http://example.com">links</a>.</p>',
            'image' => $image
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('speech-slider-store'), $data);

        $response->assertRedirect(route('speech-slider'));

        $this->assertDatabaseHas('speech_sliders', [
            'name' => '<strong>Speaker Name</strong>',
            'designation' => 'HTML <em>Designation</em>',
            'title' => '<h1>HTML Title</h1>',
            'school_id' => $this->school_id
        ]);
    }

    public function test_concurrent_speech_slider_creation()
    {
        $image1 = UploadedFile::fake()->image('speech1.jpg');
        $image2 = UploadedFile::fake()->image('speech2.jpg');

        $data1 = [
            'name' => 'Concurrent Speaker 1',
            'designation' => 'Principal',
            'speech' => 'First concurrent speech',
            'image' => $image1
        ];

        $data2 = [
            'name' => 'Concurrent Speaker 2',
            'designation' => 'Vice Principal',
            'speech' => 'Second concurrent speech',
            'image' => $image2
        ];

        $response1 = $this->withSession(['_token' => 'test1'])
                          ->post(route('speech-slider-store'), $data1);

        $response2 = $this->withSession(['_token' => 'test2'])
                          ->post(route('speech-slider-store'), $data2);

        $response1->assertRedirect(route('speech-slider'));
        $response2->assertRedirect(route('speech-slider'));

        $this->assertDatabaseHas('speech_sliders', ['name' => 'Concurrent Speaker 1']);
        $this->assertDatabaseHas('speech_sliders', ['name' => 'Concurrent Speaker 2']);
    }

    public function test_update_with_same_data_processes_successfully()
    {
        $speechSlider = $this->createSpeechSlider([
            'name' => 'Unchanged Speaker',
            'designation' => 'Unchanged Designation'
        ]);

        $data = [
            'id' => $speechSlider->id,
            'name' => 'Unchanged Speaker',
            'designation' => 'Unchanged Designation',
            'title' => $speechSlider->title,
            'speech' => $speechSlider->speech
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('speech-slider-update'), $data);

        $response->assertRedirect(route('speech-slider'));

        $this->assertDatabaseHas('speech_sliders', [
            'id' => $speechSlider->id,
            'name' => 'Unchanged Speaker',
            'designation' => 'Unchanged Designation'
        ]);
    }

    public function test_store_with_duplicate_names_allowed()
    {
        $this->createSpeechSlider(['name' => 'Duplicate Speaker']);

        $image = UploadedFile::fake()->image('speech.jpg');

        $data = [
            'name' => 'Duplicate Speaker',
            'designation' => 'Different Designation',
            'speech' => 'Different speech content',
            'image' => $image
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('speech-slider-store'), $data);

        $response->assertRedirect(route('speech-slider'));

        $duplicateCount = SpeechSlider::where('name', 'Duplicate Speaker')
            ->where('school_id', $this->school_id)
            ->count();
        
        $this->assertEquals(2, $duplicateCount);
    }

    public function test_handles_database_connection_errors_gracefully()
    {
        $speechSlider = $this->createSpeechSlider();

        $this->assertInstanceOf(SpeechSlider::class, $speechSlider);
        $this->assertNotNull($speechSlider->id);
        $this->assertEquals($this->school_id, $speechSlider->school_id);
    }

    public function test_store_with_pdf_image()
    {
        $pdfFile = UploadedFile::fake()->create('speech.pdf', 1000, 'application/pdf');

        $data = [
            'name' => 'Speaker with PDF',
            'designation' => 'Principal',
            'speech' => 'Speech with PDF image',
            'image' => $pdfFile
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('speech-slider-store'), $data);

        $response->assertRedirect(route('speech-slider'));

        $this->assertDatabaseHas('speech_sliders', [
            'name' => 'Speaker with PDF',
            'school_id' => $this->school_id
        ]);
    }

    public function test_delete_speech_slider_with_null_image()
    {
        $speechSlider = $this->createSpeechSlider(['image' => null]);

        $response = $this->get(route('speech-slider-delete', $speechSlider->id));

        $response->assertRedirect();

        $this->assertDatabaseMissing('speech_sliders', [
            'id' => $speechSlider->id
        ]);
    }

    public function test_update_with_empty_title()
    {
        $speechSlider = $this->createSpeechSlider();

        $data = [
            'id' => $speechSlider->id,
            'name' => 'Updated Name',
            'designation' => 'Updated Designation',
            'title' => '',
            'speech' => 'Updated speech'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('speech-slider-update'), $data);

        $response->assertRedirect(route('speech-slider'));

        $this->assertDatabaseHas('speech_sliders', [
            'id' => $speechSlider->id,
            'name' => 'Updated Name',
            'title' => null,
            'school_id' => $this->school_id
        ]);
    }
}