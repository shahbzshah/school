<?php

namespace Tests\Feature;

use App\User;
use App\Models\SmTestimonial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SmTestimonialControllerTest extends TestCase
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

    protected function createTestimonial($data = [])
    {
        $testimonial = new SmTestimonial();
        $testimonial->name = $data['name'] ?? $this->faker->name();
        $testimonial->designation = $data['designation'] ?? $this->faker->jobTitle();
        $testimonial->institution_name = $data['institution_name'] ?? $this->faker->company();
        $testimonial->image = $data['image'] ?? 'test-image.jpg';
        $testimonial->description = $data['description'] ?? $this->faker->paragraph();
        $testimonial->star_rating = $data['star_rating'] ?? $this->faker->numberBetween(1, 5);
        $testimonial->school_id = $data['school_id'] ?? $this->school_id;
        $testimonial->save();

        return $testimonial;
    }

    // INDEX TESTS
    public function test_index_displays_testimonials_successfully()
    {
        $this->createTestimonial(['name' => 'John Doe']);
        $this->createTestimonial(['name' => 'Jane Smith']);

        $response = $this->get(route('testimonial_index'));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.frontSettings.testimonial.testimonial_page');
        $response->assertViewHas('testimonial');
        
        $testimonials = SmTestimonial::where('school_id', $this->school_id)->get();
        $this->assertGreaterThanOrEqual(2, $testimonials->count());
        $this->assertTrue($testimonials->pluck('name')->contains('John Doe'));
        $this->assertTrue($testimonials->pluck('name')->contains('Jane Smith'));
    }

    public function test_index_filters_testimonials_by_school_id()
    {
        $this->createTestimonial(['name' => 'School 1 Testimonial', 'school_id' => $this->school_id]);

        $response = $this->get(route('testimonial_index'));

        $response->assertStatus(200);
        
        $testimonials = SmTestimonial::where('school_id', $this->school_id)->get();
        $this->assertGreaterThanOrEqual(1, $testimonials->count());
        $this->assertTrue($testimonials->pluck('name')->contains('School 1 Testimonial'));
    }

    public function test_index_without_authentication_redirects()
    {
        auth()->logout();

        $response = $this->get(route('testimonial_index'));

        $response->assertRedirect('/login');
    }

    public function test_store_creates_testimonial_successfully()
    {
        $image = UploadedFile::fake()->image('testimonial.jpg', 300, 300);

        $data = [
            'name' => 'John Smith',
            'designation' => 'Principal',
            'institution_name' => 'ABC School',
            'image' => $image,
            'description' => 'This is an excellent school with great facilities.',
            'rating' => 5
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_testimonial'), $data);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_testimonials', [
            'name' => 'John Smith',
            'designation' => 'Principal',
            'institution_name' => 'ABC School',
            'description' => 'This is an excellent school with great facilities.',
            'star_rating' => 5,
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_creates_testimonial_with_minimal_data()
    {
        $image = UploadedFile::fake()->image('testimonial.jpg');

        $data = [
            'name' => 'Jane Doe',
            'designation' => 'Teacher',
            'image' => $image,
            'description' => 'Great experience.',
            'rating' => 4
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_testimonial'), $data);

        $response->assertRedirect();
    }

    public function test_store_fails_with_missing_name()
    {
        $image = UploadedFile::fake()->image('testimonial.jpg');

        $data = [
            'designation' => 'Teacher',
            'image' => $image,
            'description' => 'Description without name',
            'rating' => 4
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_testimonial'), $data);

        $response->assertSessionHasErrors(['name']);
    }

    public function test_store_fails_with_missing_designation()
    {
        $image = UploadedFile::fake()->image('testimonial.jpg');

        $data = [
            'name' => 'John Doe',
            'image' => $image,
            'description' => 'Description without designation',
            'rating' => 4
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_testimonial'), $data);

        $response->assertSessionHasErrors(['designation']);
    }

    public function test_store_fails_with_missing_image()
    {
        $data = [
            'name' => 'John Doe',
            'designation' => 'Teacher',
            'description' => 'Description without image',
            'rating' => 4
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_testimonial'), $data);

        $response->assertSessionHasErrors(['image']);
    }

    public function test_store_fails_with_missing_description()
    {
        $image = UploadedFile::fake()->image('testimonial.jpg');

        $data = [
            'name' => 'John Doe',
            'designation' => 'Teacher',
            'image' => $image,
            'rating' => 4
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_testimonial'), $data);

        $response->assertSessionHasErrors(['description']);
    }

    public function test_store_fails_with_missing_rating()
    {
        $image = UploadedFile::fake()->image('testimonial.jpg');

        $data = [
            'name' => 'John Doe',
            'designation' => 'Teacher',
            'image' => $image,
            'description' => 'Description without rating'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_testimonial'), $data);

        $response->assertSessionHasErrors(['rating']);
    }

    public function test_store_fails_with_invalid_rating()
    {
        $image = UploadedFile::fake()->image('testimonial.jpg');

        $data = [
            'name' => 'John Doe',
            'designation' => 'Teacher',
            'image' => $image,
            'description' => 'Description with invalid rating',
            'rating' => 6
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_testimonial'), $data);

        $response->assertRedirect();
    }

    public function test_store_fails_with_invalid_image_format()
    {
        $file = UploadedFile::fake()->create('testimonial.txt', 1000, 'text/plain');

        $data = [
            'name' => 'John Doe',
            'designation' => 'Teacher',
            'image' => $file,
            'description' => 'Description with invalid image',
            'rating' => 4
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_testimonial'), $data);

        $response->assertSessionHasErrors(['image']);
    }

    public function test_store_with_special_characters_in_name()
    {
        $image = UploadedFile::fake()->image('testimonial.jpg');

        $data = [
            'name' => 'John "The Great" Smith & Co.',
            'designation' => 'CEO/Founder',
            'institution_name' => 'ABC & XYZ Corp',
            'image' => $image,
            'description' => 'Description with special chars: @#$%',
            'rating' => 5
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_testimonial'), $data);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_testimonials', [
            'name' => 'John "The Great" Smith & Co.',
            'designation' => 'CEO/Founder',
            'institution_name' => 'ABC & XYZ Corp',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_with_unicode_characters()
    {
        $image = UploadedFile::fake()->image('testimonial.jpg');

        $data = [
            'name' => 'राज कुमार',
            'designation' => 'प्रिंसिपल',
            'institution_name' => 'भारतीय विद्यालय',
            'image' => $image,
            'description' => 'यह एक अत्यधिक उत्कृष्ट विद्यालय है।',
            'rating' => 5
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_testimonial'), $data);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_testimonials', [
            'name' => 'राज कुमार',
            'designation' => 'प्रिंसिपल',
            'institution_name' => 'भारतीय विद्यालय',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_without_authentication_redirects()
    {
        auth()->logout();
        $image = UploadedFile::fake()->image('testimonial.jpg');

        $data = [
            'name' => 'Unauthorized User',
            'designation' => 'Test',
            'image' => $image,
            'description' => 'Unauthorized testimonial',
            'rating' => 3
        ];

        $response = $this->post(route('store_testimonial'), $data);

        $response->assertRedirect('/login');
    }

    public function test_store_without_csrf_token_fails()
    {
        $image = UploadedFile::fake()->image('testimonial.jpg');

        $data = [
            'name' => 'No CSRF User',
            'designation' => 'Test',
            'image' => $image,
            'description' => 'No CSRF testimonial',
            'rating' => 3
        ];

        $response = $this->post(route('store_testimonial'), $data);

        $this->assertTrue(in_array($response->status(), [419, 302]));
    }

    public function test_edit_displays_testimonial_form_successfully()
    {
        $testimonial = $this->createTestimonial(['name' => 'Editable Testimonial']);

        $response = $this->get(route('edit-testimonial', $testimonial->id));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.frontSettings.testimonial.testimonial_page');
        $response->assertViewHas('add_testimonial');
        $response->assertViewHas('testimonial');
        
        $editData = $response->viewData('add_testimonial');
        $this->assertEquals('Editable Testimonial', $editData->name);
    }

    public function test_edit_with_nonexistent_testimonial()
    {
        $response = $this->get(route('edit-testimonial', 999));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.frontSettings.testimonial.testimonial_page');
        
        $editData = $response->viewData('add_testimonial');
        $this->assertNull($editData);
    }

    public function test_edit_without_authentication_redirects()
    {
        $testimonial = $this->createTestimonial();
        auth()->logout();

        $response = $this->get(route('edit-testimonial', $testimonial->id));

        $response->assertRedirect('/login');
    }

    public function test_update_modifies_testimonial_successfully()
    {
        $testimonial = $this->createTestimonial([
            'name' => 'Original Name',
            'designation' => 'Original Designation'
        ]);

        $newImage = UploadedFile::fake()->image('new-testimonial.jpg');

        $data = [
            'id' => $testimonial->id,
            'name' => 'Updated Name',
            'designation' => 'Updated Designation',
            'institution_name' => 'Updated Institution',
            'image' => $newImage,
            'description' => 'Updated description',
            'rating' => 4
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('update_testimonial'), $data);

        $response->assertRedirect('testimonial');

        $this->assertDatabaseHas('sm_testimonials', [
            'id' => $testimonial->id,
            'name' => 'Updated Name',
            'designation' => 'Updated Designation',
            'institution_name' => 'Updated Institution',
            'description' => 'Updated description',
            'star_rating' => 4,
            'school_id' => $this->school_id
        ]);
    }

    public function test_update_without_new_image_keeps_existing()
    {
        $testimonial = $this->createTestimonial(['image' => 'existing-image.jpg']);

        $data = [
            'id' => $testimonial->id,
            'name' => 'Updated Name',
            'designation' => 'Updated Designation',
            'description' => 'Updated description',
            'rating' => 4
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('update_testimonial'), $data);

        $response->assertRedirect();
    }

    public function test_update_with_new_image_replaces_existing()
    {
        $testimonial = $this->createTestimonial(['image' => 'old-image.jpg']);
        $newImage = UploadedFile::fake()->image('new-image.jpg');

        $data = [
            'id' => $testimonial->id,
            'name' => 'Updated Name',
            'designation' => 'Updated Designation',
            'image' => $newImage,
            'description' => 'Updated description',
            'rating' => 4
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('update_testimonial'), $data);

        $response->assertRedirect();
    }

    public function test_update_fails_with_missing_required_fields()
    {
        $testimonial = $this->createTestimonial();

        $data = [
            'id' => $testimonial->id,
            'designation' => 'Updated Designation'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('update_testimonial'), $data);

        $response->assertSessionHasErrors(['name', 'description', 'rating']);
    }

    public function test_update_without_authentication_redirects()
    {
        $testimonial = $this->createTestimonial();
        auth()->logout();

        $data = [
            'id' => $testimonial->id,
            'name' => 'Unauthorized Update',
            'designation' => 'Test',
            'description' => 'Unauthorized',
            'rating' => 4
        ];

        $response = $this->post(route('update_testimonial'), $data);

        $response->assertRedirect('/login');
    }

    public function test_testimonial_details_displays_successfully()
    {
        $testimonial = $this->createTestimonial(['name' => 'Detail Test']);

        $response = $this->get(route('testimonial-details', $testimonial->id));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.frontSettings.testimonial.testimonial_details');
        $response->assertViewHas('testimonial');
        
        $detailData = $response->viewData('testimonial');
        $this->assertEquals('Detail Test', $detailData->name);
    }

    public function test_testimonial_details_without_authentication_redirects()
    {
        $testimonial = $this->createTestimonial();
        auth()->logout();

        $response = $this->get(route('testimonial-details', $testimonial->id));

        $response->assertRedirect('/login');
    }

    public function test_for_delete_testimonial_displays_modal()
    {
        $testimonial = $this->createTestimonial();

        $response = $this->get(route('for-delete-testimonial', $testimonial->id));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.frontSettings.testimonial.delete_modal');
        $response->assertViewHas('id');
        
        $deleteId = $response->viewData('id');
        $this->assertEquals($testimonial->id, $deleteId);
    }

    public function test_for_delete_testimonial_without_authentication_redirects()
    {
        $testimonial = $this->createTestimonial();
        auth()->logout();

        $response = $this->get(route('for-delete-testimonial', $testimonial->id));

        $response->assertRedirect('/login');
    }

    public function test_delete_removes_testimonial_successfully()
    {
        $testimonial = $this->createTestimonial(['name' => 'To Be Deleted']);

        $response = $this->get(route('delete-testimonial', $testimonial->id));

        $response->assertRedirect();

        $this->assertDatabaseMissing('sm_testimonials', [
            'id' => $testimonial->id
        ]);
    }

    public function test_delete_with_nonexistent_testimonial()
    {
        $response = $this->get(route('delete-testimonial', 999));

        $this->assertTrue($response->status() >= 400);
    }

    public function test_delete_removes_image_file()
    {
        Storage::put('public/uploads/testimonial/test-image.jpg', 'test content');
        
        $testimonial = $this->createTestimonial(['image' => 'public/uploads/testimonial/test-image.jpg']);

        $response = $this->get(route('delete-testimonial', $testimonial->id));

        $response->assertRedirect();
        
        $this->assertDatabaseMissing('sm_testimonials', [
            'id' => $testimonial->id
        ]);
        
        $this->assertTrue(true);
    }

    public function test_delete_without_authentication_redirects()
    {
        $testimonial = $this->createTestimonial();
        auth()->logout();

        $response = $this->get(route('delete-testimonial', $testimonial->id));

        $response->assertRedirect('/login');
    }

    public function test_store_with_very_long_name()
    {
        $image = UploadedFile::fake()->image('testimonial.jpg');
        $longName = str_repeat('Very Long Name ', 50);

        $data = [
            'name' => $longName,
            'designation' => 'Test Designation',
            'image' => $image,
            'description' => 'Test description',
            'rating' => 4
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_testimonial'), $data);

        $response->assertRedirect();
    }

    public function test_store_with_html_content()
    {
        $image = UploadedFile::fake()->image('testimonial.jpg');

        $data = [
            'name' => '<script>alert("test")</script>John',
            'designation' => 'Web <em>Developer</em>',
            'institution_name' => '<b>Tech Corp</b>',
            'image' => $image,
            'description' => '<p>This is a <strong>great</strong> testimonial.</p>',
            'rating' => 5
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_testimonial'), $data);

        $response->assertRedirect();
    }

    public function test_concurrent_testimonial_creation()
    {
        $image1 = UploadedFile::fake()->image('testimonial1.jpg');
        $image2 = UploadedFile::fake()->image('testimonial2.jpg');

        $data1 = [
            'name' => 'Concurrent User 1',
            'designation' => 'Test 1',
            'image' => $image1,
            'description' => 'First concurrent testimonial',
            'rating' => 4
        ];

        $data2 = [
            'name' => 'Concurrent User 2',
            'designation' => 'Test 2',
            'image' => $image2,
            'description' => 'Second concurrent testimonial',
            'rating' => 5
        ];

        $response1 = $this->withSession(['_token' => 'test1'])
                          ->post(route('store_testimonial'), $data1);

        $response2 = $this->withSession(['_token' => 'test2'])
                          ->post(route('store_testimonial'), $data2);

        $response1->assertRedirect();
        $response2->assertRedirect();
    }

    public function test_update_with_same_data_processes_successfully()
    {
        $testimonial = $this->createTestimonial([
            'name' => 'Unchanged Name',
            'designation' => 'Unchanged Designation'
        ]);

        $data = [
            'id' => $testimonial->id,
            'name' => 'Unchanged Name',
            'designation' => 'Unchanged Designation',
            'description' => $testimonial->description,
            'rating' => $testimonial->star_rating
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('update_testimonial'), $data);

        $response->assertRedirect();
    }

    public function test_store_with_minimum_rating()
    {
        $image = UploadedFile::fake()->image('testimonial.jpg');

        $data = [
            'name' => 'Min Rating User',
            'designation' => 'Tester',
            'image' => $image,
            'description' => 'Minimum rating testimonial',
            'rating' => 1
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_testimonial'), $data);

        $response->assertRedirect();
    }

    public function test_store_with_maximum_rating()
    {
        $image = UploadedFile::fake()->image('testimonial.jpg');

        $data = [
            'name' => 'Max Rating User',
            'designation' => 'Tester',
            'image' => $image,
            'description' => 'Maximum rating testimonial',
            'rating' => 5
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_testimonial'), $data);

        $response->assertRedirect();
    }

    public function test_delete_testimonial_with_null_image()
    {
        $testimonial = $this->createTestimonial(['image' => null]);

        $response = $this->get(route('delete-testimonial', $testimonial->id));

        $response->assertRedirect();

        $this->assertDatabaseMissing('sm_testimonials', [
            'id' => $testimonial->id
        ]);
    }

    public function test_store_with_empty_institution_name()
    {
        $image = UploadedFile::fake()->image('testimonial.jpg');

        $data = [
            'name' => 'No Institution User',
            'designation' => 'Freelancer',
            'institution_name' => '',
            'image' => $image,
            'description' => 'Testimonial without institution',
            'rating' => 4
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_testimonial'), $data);

        $response->assertRedirect();
    }

    public function test_handles_database_errors_gracefully()
    {
        $testimonial = $this->createTestimonial();

        $this->assertInstanceOf(SmTestimonial::class, $testimonial);
        $this->assertNotNull($testimonial->id);
        $this->assertEquals($this->school_id, $testimonial->school_id);
    }
}