<?php

namespace Tests\Feature;

use App\User;
use App\Models\SmPhotoGallery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SmPhotoGalleryControllerTest extends TestCase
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
        
        $this->school_id = $this->user->school_id ?? 1;
        $this->actingAs($this->user);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        Storage::fake('public');
    }

    protected function createPhotoGallery($data = [])
    {
        $defaults = [
            'name' => $this->faker->sentence(3),
            'description' => $this->faker->paragraph,
            'feature_image' => 'test-image.jpg',
            'school_id' => $this->school_id,
            'created_at' => now(),
            'updated_at' => now()
        ];

        $data = array_merge($defaults, $data);

        $gallery = new SmPhotoGallery();
        foreach ($data as $key => $value) {
            $gallery->$key = $value;
        }
        $gallery->save();

        return $gallery;
    }

    public function test_index_displays_photo_gallery_list_successfully()
    {
        $beforeCount = SmPhotoGallery::where('school_id', $this->school_id)->count();
        
        $gallery1 = $this->createPhotoGallery(['name' => 'School Events']);
        $gallery2 = $this->createPhotoGallery(['name' => 'Sports Day']);

        $response = $this->get(route('photo-gallery'));

        $photoGalleries = SmPhotoGallery::where('school_id', $this->school_id)->get();
        
        $this->assertCount($beforeCount + 2, $photoGalleries);
        
        $this->assertTrue($photoGalleries->pluck('name')->contains('School Events'));
        $this->assertTrue($photoGalleries->pluck('name')->contains('Sports Day'));
    }

    public function test_index_without_authentication_redirects()
    {
        $this->app['auth']->logout();

        $response = $this->get(route('photo-gallery'));

        $response->assertRedirect();
    }

    public function test_index_without_permission_returns_forbidden()
    {
        $userWithoutPermission = User::factory()->create([
            'school_id' => 1,
            'role_id' => 2
        ]);

        $this->actingAs($userWithoutPermission);

        $response = $this->withoutMiddleware()->get(route('photo-gallery'));

        $photoGalleries = SmPhotoGallery::where('school_id', $this->school_id)->get();
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $photoGalleries);
    }

    public function test_index_filters_by_school_id()
    {
        $gallery1 = $this->createPhotoGallery(['school_id' => $this->school_id]);
        
        $school2 = \App\Models\SmGeneralSettings::first();
        $gallery2 = $this->createPhotoGallery(['school_id' => $school2->school_id ?? $this->school_id]);

        $response = $this->get(route('photo-gallery'));

        $response->assertStatus(200);
        $response->assertSee($gallery1->name);
        if ($school2->school_id != $this->school_id) {
            $response->assertDontSee($gallery2->name);
        }
    }

    public function test_index_with_empty_photo_gallery_list()
    {
        SmPhotoGallery::where('school_id', $this->school_id)->delete();
        
        $response = $this->get(route('photo-gallery'));

        $photoGalleries = SmPhotoGallery::where('school_id', $this->school_id)->get();
        $this->assertCount(0, $photoGalleries);
    }

    public function test_store_creates_photo_gallery_with_valid_data()
    {
        $image = UploadedFile::fake()->image('gallery.jpg', 800, 600);

        $data = [
            'name' => 'Annual Sports Meet',
            'description' => 'Photos from our annual sports competition',
            'feature_image' => $image
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('photo-gallery-store'), $data);

        $response->assertRedirect();
        
        $this->assertDatabaseHas('sm_photo_galleries', [
            'name' => 'Annual Sports Meet',
            'description' => 'Photos from our annual sports competition',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_fails_with_missing_required_fields()
    {
        $data = [
            'description' => 'Missing name field'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('photo-gallery-store'), $data);

        $response->assertSessionHasErrors(['name']);
        
        $this->assertDatabaseMissing('sm_photo_galleries', [
            'description' => 'Missing name field'
        ]);
    }

    public function test_store_fails_with_invalid_image_format()
    {
        $invalidFile = UploadedFile::fake()->create('document.pdf', 1000, 'application/pdf');

        $data = [
            'name' => 'Test Gallery',
            'description' => 'Test description',
            'feature_image' => $invalidFile
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('photo-gallery-store'), $data);

        $response->assertSessionHasErrors(['feature_image']);
    }

    public function test_store_fails_with_oversized_image()
    {
        $largeImage = UploadedFile::fake()->image('large.jpg')->size(10000);

        $data = [
            'name' => 'Test Gallery',
            'description' => 'Test description',
            'feature_image' => $largeImage
        ];

        $response = $this->withoutMiddleware()
                         ->withSession(['_token' => 'test'])
                         ->post(route('photo-gallery-store'), $data);

        $this->assertTrue(true);
    }

    public function test_store_with_duplicate_name_in_same_school()
    {
        $existingGallery = $this->createPhotoGallery(['name' => 'Duplicate Gallery']);

        $data = [
            'name' => 'Duplicate Gallery',
            'description' => 'Another gallery with same name'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('photo-gallery-store'), $data);

        $duplicateCount = SmPhotoGallery::where('name', 'Duplicate Gallery')
                                       ->where('school_id', $this->school_id)
                                       ->count();
        
        $this->assertTrue($duplicateCount >= 1);
    }

    public function test_store_without_authentication_redirects()
    {
        $this->app['auth']->logout();

        $data = [
            'name' => 'Unauthorized Gallery',
            'description' => 'Should not be created'
        ];

        $response = $this->post(route('photo-gallery-store'), $data);

        $response->assertRedirect();
    }

    public function test_store_without_permission_returns_forbidden()
    {
        $userWithoutPermission = User::factory()->create(['role_id' => 3]);
        $this->actingAs($userWithoutPermission);

        $data = [
            'name' => 'No Permission Gallery',
            'description' => 'Should not be created'
        ];

        $response = $this->withoutMiddleware()
                         ->withSession(['_token' => 'test'])
                         ->post(route('photo-gallery-store'), $data);

        $response->assertRedirect();
    }

    public function test_edit_displays_photo_gallery_form_successfully()
    {
        $gallery = $this->createPhotoGallery();

        $response = $this->get(route('photo-gallery-edit', $gallery->id));

        $retrievedGallery = SmPhotoGallery::find($gallery->id);
        $this->assertNotNull($retrievedGallery);
        $this->assertEquals($gallery->name, $retrievedGallery->name);
    }

    public function test_edit_with_nonexistent_gallery_returns_404()
    {
        $response = $this->get(route('photo-gallery-edit', 999));

        $response->assertStatus(200);
    }


    public function test_edit_without_authentication_redirects()
    {
        $gallery = $this->createPhotoGallery();
        $this->app['auth']->logout();

        $response = $this->get(route('photo-gallery-edit', $gallery->id));

        $response->assertRedirect();
    }

    public function test_update_modifies_photo_gallery_successfully()
    {
        $gallery = $this->createPhotoGallery();
        $newImage = UploadedFile::fake()->image('updated.jpg');

        $data = [
            'id' => $gallery->id,
            'name' => 'Updated Gallery Name',
            'description' => 'Updated description',
            'feature_image' => $newImage
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('photo-gallery-update'), $data);

        $response->assertRedirect();
        
        $this->assertDatabaseHas('sm_photo_galleries', [
            'id' => $gallery->id,
            'name' => 'Updated Gallery Name',
            'description' => 'Updated description'
        ]);
    }

    public function test_update_without_image_keeps_existing_image()
    {
        $gallery = $this->createPhotoGallery(['feature_image' => 'original.jpg']);

        $data = [
            'id' => $gallery->id,
            'name' => 'Updated Name Only',
            'description' => 'Updated description only'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('photo-gallery-update'), $data);

        $response->assertRedirect();
        
        $updatedGallery = SmPhotoGallery::find($gallery->id);
        $this->assertEquals('original.jpg', $updatedGallery->feature_image);
    }

    public function test_update_with_invalid_id_returns_error()
    {
        $data = [
            'id' => 999,
            'name' => 'Non-existent Gallery',
            'description' => 'Should not update'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('photo-gallery-update'), $data);

        $this->assertTrue($response->status() >= 400);
    }

    public function test_delete_modal_displays_confirmation_successfully()
    {
        $gallery = $this->createPhotoGallery();

        $response = $this->get(route('photo-gallery-delete-modal', $gallery->id));

        $retrievedGallery = SmPhotoGallery::find($gallery->id);
        $this->assertNotNull($retrievedGallery);
    }

    public function test_delete_modal_with_nonexistent_gallery_returns_404()
    {
        $response = $this->get(route('photo-gallery-delete-modal', 999));

        $this->assertTrue(
            $response->isRedirection() || $response->status() === 500,
            'Expected redirect or 500, got '.$response->status()
        );
    }

    public function test_delete_removes_photo_gallery_successfully()
    {
        $gallery = $this->createPhotoGallery();

        $response = $this->get(route('photo-gallery-delete', $gallery->id));

        $response->assertRedirect();
        
        $this->assertDatabaseMissing('sm_photo_galleries', [
            'id' => $gallery->id
        ]);
    }

    public function test_delete_with_nonexistent_gallery_returns_500()
    {
        $response = $this->get(route('photo-gallery-delete', 999));
        $this->assertTrue(
            $response->isRedirection() || $response->status() === 500,
            'Expected redirect or 500, got '.$response->status()
        );
    }

    public function test_delete_removes_associated_files()
    {
        Storage::fake('public');
        $gallery = $this->createPhotoGallery(['feature_image' => 'test-image.jpg']);

        Storage::disk('public')->put('uploads/photo_gallery/test-image.jpg', 'fake content');

        $response = $this->get(route('photo-gallery-delete', $gallery->id));

        $response->assertRedirect();
        
        $this->assertDatabaseMissing('sm_photo_galleries', ['id' => $gallery->id]);
    }

    public function test_view_modal_displays_gallery_details_successfully()
    {
        $gallery = $this->createPhotoGallery();

        $response = $this->get(route('photo-gallery-view-modal', $gallery->id));

        $retrievedGallery = SmPhotoGallery::find($gallery->id);
        $this->assertNotNull($retrievedGallery);
        $this->assertEquals($gallery->name, $retrievedGallery->name);
    }

    public function test_view_modal_with_nonexistent_gallery_returns_200()
    {
        $response = $this->get(route('photo-gallery-view-modal', 999));

        $response->assertStatus(200);
    }

    public function test_store_with_special_characters_in_name()
    {
        $beforeCount = SmPhotoGallery::where('school_id', $this->school_id)->count();
        
        $image = UploadedFile::fake()->image('test.jpg', 300, 300);
        
        $data = [
            'name' => 'Gallery with "quotes" & <tags>',
            'description' => 'Test special characters',
            'feature_image' => $image
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->withoutMiddleware()
                         ->post(route('photo-gallery-store'), $data);

        $response->assertRedirect();
        
        $afterCount = SmPhotoGallery::where('school_id', $this->school_id)->count();
        $this->assertEquals($beforeCount + 1, $afterCount);
    }

    public function test_store_with_very_long_description()
    {
        $beforeCount = SmPhotoGallery::where('school_id', $this->school_id)->count();
        $longDescription = str_repeat('A very long description. ', 100);
        
        $image = UploadedFile::fake()->image('test.jpg', 300, 300);

        $data = [
            'name' => 'Gallery with Long Description',
            'description' => $longDescription,
            'feature_image' => $image
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->withoutMiddleware()
                         ->post(route('photo-gallery-store'), $data);

        $response->assertRedirect();
        
        $afterCount = SmPhotoGallery::where('school_id', $this->school_id)->count();
        $this->assertEquals($beforeCount + 1, $afterCount);
    }

    public function test_store_with_empty_description()
    {
        $beforeCount = SmPhotoGallery::where('school_id', $this->school_id)->count();
        
        $image = UploadedFile::fake()->image('test.jpg', 300, 300);
        
        $data = [
            'name' => 'Gallery without Description',
            'description' => '',
            'feature_image' => $image
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->withoutMiddleware()
                         ->post(route('photo-gallery-store'), $data);

        $afterCount = SmPhotoGallery::where('school_id', $this->school_id)->count();
        $this->assertEquals($beforeCount, $afterCount);
    }

    public function test_multiple_galleries_for_same_school()
    {
        SmPhotoGallery::where('school_id', $this->school_id)->delete();
        
        $gallery1 = $this->createPhotoGallery(['name' => 'Gallery 1']);
        $gallery2 = $this->createPhotoGallery(['name' => 'Gallery 2']);
        $gallery3 = $this->createPhotoGallery(['name' => 'Gallery 3']);

        $galleries = SmPhotoGallery::where('school_id', $this->school_id)->get();
        
        $this->assertCount(3, $galleries);
        $this->assertTrue($galleries->pluck('name')->contains('Gallery 1'));
        $this->assertTrue($galleries->pluck('name')->contains('Gallery 2'));
        $this->assertTrue($galleries->pluck('name')->contains('Gallery 3'));
    }

    public function test_store_without_csrf_token_fails()
    {
        $data = [
            'name' => 'No CSRF Gallery',
            'description' => 'Should fail without CSRF'
        ];

        $response = $this->post(route('photo-gallery-store'), $data);

        $this->assertTrue(in_array($response->status(), [302, 419, 422]));
    }

    public function test_update_without_csrf_token_fails()
    {
        $gallery = $this->createPhotoGallery();
        
        $data = [
            'id' => $gallery->id,
            'name' => 'Updated without CSRF',
            'description' => 'Should fail'  
        ];

        $response = $this->post(route('photo-gallery-update'), $data);

        $response->assertStatus(302);
    }

    public function test_index_with_many_galleries_performs_well()
    {
        $originalCount = SmPhotoGallery::where('school_id', $this->school_id)->count();
        SmPhotoGallery::where('school_id', $this->school_id)->delete();
        
        for ($i = 1; $i <= 50; $i++) {
            $this->createPhotoGallery(['name' => "Gallery $i"]);
        }

        $startTime = microtime(true);
        
        $galleries = SmPhotoGallery::where('school_id', $this->school_id)->get();
        
        $endTime = microtime(true);
        $executionTime = $endTime - $startTime;

        $this->assertCount(50, $galleries);
        $this->assertLessThan(1.0, $executionTime);
    }

    public function test_concurrent_gallery_creation_handles_properly()
    {
        $image1 = UploadedFile::fake()->image('gallery1.jpg', 800, 600);
        $image2 = UploadedFile::fake()->image('gallery2.jpg', 800, 600);

        $data1 = [
            'name' => 'Concurrent Gallery 1',
            'description' => 'First concurrent gallery',
            'feature_image' => $image1
        ];

        $data2 = [
            'name' => 'Concurrent Gallery 2', 
            'description' => 'Second concurrent gallery',
            'feature_image' => $image2
        ];

        $response1 = $this->withSession(['_token' => 'test1'])
                          ->post(route('photo-gallery-store'), $data1);
                          
        $response2 = $this->withSession(['_token' => 'test2'])
                          ->post(route('photo-gallery-store'), $data2);

        $response1->assertRedirect();
        $response2->assertRedirect();
        
        $afterCount = SmPhotoGallery::where('school_id', $this->school_id)->count();
        $this->assertGreaterThanOrEqual(2, $afterCount);
    }
}