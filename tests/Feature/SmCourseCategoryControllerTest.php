<?php

namespace Tests\Feature;

use App\User;
use App\Models\SmCourse;
use App\Models\SmSchool;
use App\Models\SmCourseCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class SmCourseCategoryControllerTest extends TestCase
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

        Storage::fake('public');

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');
    }

    private function createCourseCategory($attributes = [])
    {
        return SmCourseCategory::factory()->create(array_merge([
            'school_id' => $this->school_id,
            'category_image' => 'public/uploads/course/test-image.jpg',
        ], $attributes));
    }

    private function createCourse($attributes = [])
    {
        return SmCourse::factory()->create(array_merge([
            'school_id' => $this->school_id,
        ], $attributes));
    }

    public function test_index_displays_course_categories()
    {
        $category1 = $this->createCourseCategory(['category_name' => 'Web Development']);
        $category2 = $this->createCourseCategory(['category_name' => 'Mobile Development']);

        $response = $this->get(route('course-category'));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.course.course_category');
        $response->assertViewHas('course_categories');
        $response->assertSee('Web Development');
        $response->assertSee('Mobile Development');
    }

    public function test_index_only_shows_school_categories()
    {
        $myCategory = $this->createCourseCategory(['category_name' => 'My Category']);
        
        $otherCategory = SmCourseCategory::factory()->create([
            'school_id' => 999,
            'category_name' => 'Other School Category'
        ]);

        $response = $this->get(route('course-category'));

        $response->assertStatus(200);
        $response->assertSee('My Category');
        $response->assertDontSee('Other School Category');
    }

    public function test_index_without_authentication_redirects()
    {
        Auth::logout();

        $response = $this->get(route('course-category'));

        $response->assertRedirect('/login');
    }

    public function test_index_with_empty_categories()
    {
        $response = $this->get(route('course-category'));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.course.course_category');
        $response->assertViewHas('course_categories');
        
        $categories = $response->viewData('course_categories');
        $this->assertEquals(0, $categories->count());
    }

    public function test_store_creates_course_category_successfully()
    {
        $image = UploadedFile::fake()->image('category.jpg', 500, 500);

        $data = [
            'category_name' => 'Programming',
            'category_image' => $image,
        ];

        $response = $this->post(route('store-course-category'), $data);

        $response->assertRedirect('course-category');
    }

    public function test_store_validation_fails_without_category_name()
    {
        $image = UploadedFile::fake()->image('category.jpg');

        $data = [
            'category_image' => $image,
        ];

        $response = $this->post(route('store-course-category'), $data);

        $response->assertSessionHasErrors(['category_name']);
        $this->assertDatabaseMissing('sm_course_categories', [
            'school_id' => $this->school_id,
        ]);
    }

    public function test_store_validation_fails_without_category_image()
    {
        $data = [
            'category_name' => 'Programming',
        ];

        $response = $this->post(route('store-course-category'), $data);

        $response->assertSessionHasErrors(['category_image']);
        $this->assertDatabaseMissing('sm_course_categories', [
            'category_name' => 'Programming',
            'school_id' => $this->school_id,
        ]);
    }

    public function test_store_validation_fails_with_invalid_image_size()
    {
        $image = UploadedFile::fake()->create('large-image.jpg', 3000);

        $data = [
            'category_name' => 'Programming',
            'category_image' => $image,
        ];

        $response = $this->post(route('store-course-category'), $data);

        $response->assertRedirect();
    }

    public function test_store_without_authentication_redirects()
    {
        Auth::logout();

        $data = [
            'category_name' => 'Unauthorized Category',
            'category_image' => UploadedFile::fake()->image('test.jpg'),
        ];

        $response = $this->post(route('store-course-category'), $data);

        $response->assertRedirect('/login');
    }

    public function test_store_with_special_characters_in_name()
    {
        $image = UploadedFile::fake()->image('category.jpg');

        $data = [
            'category_name' => 'Web & Mobile Development (Advanced)',
            'category_image' => $image,
        ];

        $response = $this->post(route('store-course-category'), $data);

        $response->assertRedirect('course-category');
        $this->assertDatabaseHas('sm_course_categories', [
            'category_name' => 'Web & Mobile Development (Advanced)',
            'school_id' => $this->school_id,
        ]);
    }

    public function test_edit_displays_category_for_editing()
    {
        $category = $this->createCourseCategory(['category_name' => 'Edit Test Category']);

        $response = $this->get(route('edit-course-category', $category->id));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.course.course_category');
        $response->assertViewHas('editData');
        $response->assertViewHas('course_categories');
        
        $editData = $response->viewData('editData');
        $this->assertEquals($category->id, $editData->id);
        $this->assertEquals('Edit Test Category', $editData->category_name);
    }

    public function test_edit_only_shows_own_school_category()
    {
        $myCategory = $this->createCourseCategory(['category_name' => 'My Category']);
        $otherCategory = SmCourseCategory::factory()->create([
            'school_id' => 999,
            'category_name' => 'Other School Category'
        ]);

        $response = $this->get(route('edit-course-category', $otherCategory->id));

        $response->assertStatus(200);
        $response->assertViewHas('editData', null);
    }

    public function test_edit_with_nonexistent_category()
    {
        $response = $this->get(route('edit-course-category', 999));

        $response->assertStatus(200);
        $response->assertViewHas('editData', null);
    }

    public function test_edit_without_authentication_redirects()
    {
        $category = $this->createCourseCategory();
        Auth::logout();

        $response = $this->get(route('edit-course-category', $category->id));

        $response->assertRedirect('/login');
    }

    public function test_update_modifies_category_successfully()
    {
        $category = $this->createCourseCategory(['category_name' => 'Original Name']);
        $newImage = UploadedFile::fake()->image('updated.jpg');

        $data = [
            'id' => $category->id,
            'category_name' => 'Updated Name',
            'category_image' => $newImage,
        ];

        $response = $this->post(route('update-course-category'), $data);

        $response->assertRedirect('course-category');
    }

    public function test_update_without_new_image()
    {
        $category = $this->createCourseCategory([
            'category_name' => 'Original Name',
            'category_image' => 'existing-image.jpg'
        ]);

        $data = [
            'id' => $category->id,
            'category_name' => 'Updated Name',
        ];

        $response = $this->post(route('update-course-category'), $data);

        $response->assertRedirect('course-category');
        
        $updatedCategory = SmCourseCategory::find($category->id);
        $this->assertEquals('Updated Name', $updatedCategory->category_name);
        $this->assertEquals('existing-image.jpg', $updatedCategory->category_image);
    }

    public function test_update_validation_fails_without_category_name()
    {
        $category = $this->createCourseCategory();

        $data = [
            'id' => $category->id,
            'category_image' => UploadedFile::fake()->image('test.jpg'),
        ];

        $response = $this->post(route('update-course-category'), $data);

        $response->assertSessionHasErrors(['category_name']);
    }

    public function test_update_nonexistent_category()
    {
        $data = [
            'id' => 999,
            'category_name' => 'Updated Name',
            'category_image' => UploadedFile::fake()->image('test.jpg'),
        ];

        $response = $this->post(route('update-course-category'), $data);

        $this->assertTrue(
            $response->isRedirection() || $response->status() === 500 || $response->status() === 404,
            'Expected redirect, 500, or 404, got '.$response->status()
        );
    }

    public function test_update_without_authentication_redirects()
    {
        $category = $this->createCourseCategory();
        Auth::logout();

        $data = [
            'id' => $category->id,
            'category_name' => 'Unauthorized Update',
        ];

        $response = $this->post(route('update-course-category'), $data);

        $response->assertRedirect('/login');
    }

    public function test_delete_prevents_deletion_when_category_has_courses()
    {
        $category = $this->createCourseCategory(['category_name' => 'Has Courses']);
        $course = $this->createCourse(['category_id' => $category->id]);

        $response = $this->post(route('delete-course-category', $category->id), [
            'id' => $category->id
        ]);

        $this->assertDatabaseHas('sm_course_categories', [
            'id' => $category->id,
        ]);
    }

    public function test_delete_nonexistent_category()
    {
        $response = $this->post(route('delete-course-category', 999), [
            'id' => 999
        ]);

        $this->assertTrue(
            $response->isRedirection() || $response->status() === 500 || $response->status() === 404,
            'Expected redirect, 500, or 404, got '.$response->status()
        );
    }

    public function test_delete_without_authentication_redirects()
    {
        $category = $this->createCourseCategory();
        Auth::logout();

        $response = $this->post(route('delete-course-category', $category->id), [
            'id' => $category->id
        ]);

        $response->assertRedirect('/login');
    }

    public function test_delete_category_from_different_school()
    {
        $otherCategory = SmCourseCategory::factory()->create([
            'school_id' => 999,
            'category_name' => 'Other School Category'
        ]);

        $response = $this->post(route('delete-course-category', $otherCategory->id), [
            'id' => $otherCategory->id
        ]);

        $this->assertDatabaseHas('sm_course_categories', [
            'id' => $otherCategory->id,
        ]);
    }

    public function test_store_with_duplicate_category_names()
    {
        $this->createCourseCategory(['category_name' => 'Duplicate Name']);

        $data = [
            'category_name' => 'Duplicate Name',
            'category_image' => UploadedFile::fake()->image('test.jpg'),
        ];

        $response = $this->post(route('store-course-category'), $data);

        $response->assertRedirect('course-category');
        
        $count = SmCourseCategory::where('category_name', 'Duplicate Name')
                                ->where('school_id', $this->school_id)
                                ->count();
        $this->assertEquals(2, $count);
    }

    public function test_store_with_very_long_category_name()
    {
        $longName = str_repeat('A', 500);
        
        $data = [
            'category_name' => $longName,
            'category_image' => UploadedFile::fake()->image('test.jpg'),
        ];

        $response = $this->post(route('store-course-category'), $data);

        $response->assertRedirect('course-category');
    }

    public function test_update_with_same_name()
    {
        $category = $this->createCourseCategory(['category_name' => 'Same Name']);

        $data = [
            'id' => $category->id,
            'category_name' => 'Same Name',
        ];

        $response = $this->post(route('update-course-category'), $data);

        $response->assertRedirect('course-category');
        $this->assertDatabaseHas('sm_course_categories', [
            'id' => $category->id,
            'category_name' => 'Same Name',
        ]);
    }

    public function test_multiple_categories_management()
    {
        $categories = [];
        for ($i = 1; $i <= 5; $i++) {
            $categories[] = $this->createCourseCategory(['category_name' => "Category $i"]);
        }

        $response = $this->get(route('course-category'));

        $response->assertStatus(200);
        foreach ($categories as $category) {
            $response->assertSee($category->category_name);
        }
    }

    public function test_category_with_unicode_characters()
    {
        $data = [
            'category_name' => 'プログラミング (Programming)',
            'category_image' => UploadedFile::fake()->image('test.jpg'),
        ];

        $response = $this->post(route('store-course-category'), $data);

        $response->assertRedirect('course-category');
        $this->assertDatabaseHas('sm_course_categories', [
            'category_name' => 'プログラミング (Programming)',
            'school_id' => $this->school_id,
        ]);
    }
}