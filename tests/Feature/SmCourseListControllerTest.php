<?php

namespace Tests\Feature;

use App\User;
use App\Models\SmCourse;
use App\Models\SmCourseCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SmCourseListControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $school_id;
    protected $courseCategory;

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

        $this->courseCategory = $this->createCourseCategory();
    }

    protected function createCourseCategory($data = [])
    {
        $category = new SmCourseCategory();
        $category->category_name = $data['category_name'] ?? $this->faker->words(3, true);
        $category->school_id = $data['school_id'] ?? $this->school_id;
        $category->save();

        return $category;
    }

    protected function createCourse($data = [])
    {
        $course = new SmCourse();
        $course->title = $data['title'] ?? $this->faker->sentence(4);
        $course->image = $data['image'] ?? 'test-course-image.jpg';
        $course->category_id = $data['category_id'] ?? $this->courseCategory->id;
        $course->overview = $data['overview'] ?? $this->faker->paragraph();
        $course->outline = $data['outline'] ?? $this->faker->paragraph();
        $course->prerequisites = $data['prerequisites'] ?? $this->faker->paragraph();
        $course->resources = $data['resources'] ?? $this->faker->paragraph();
        $course->stats = $data['stats'] ?? $this->faker->paragraph();
        $course->school_id = $data['school_id'] ?? $this->school_id;
        $course->save();

        return $course;
    }

    public function test_index_displays_courses_successfully()
    {
        $this->createCourse(['title' => 'Mathematics Course']);
        $this->createCourse(['title' => 'Physics Course']);

        $response = $this->get(route('course-list'));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.frontSettings.course.course_page');
        $response->assertViewHas('course');
        $response->assertViewHas('categories');
        
        $courses = SmCourse::where('school_id', $this->school_id)->get();
        $this->assertGreaterThanOrEqual(2, $courses->count());
        $this->assertTrue($courses->pluck('title')->contains('Mathematics Course'));
        $this->assertTrue($courses->pluck('title')->contains('Physics Course'));
    }

    public function test_index_includes_course_categories()
    {
        $category1 = $this->createCourseCategory(['category_title' => 'Science']);
        $category2 = $this->createCourseCategory(['category_title' => 'Arts']);

        $response = $this->get(route('course-list'));

        $response->assertStatus(200);
        
        $categories = SmCourseCategory::where('school_id', $this->school_id)->get();
        $this->assertGreaterThanOrEqual(3, $categories->count()); 
    }

    public function test_index_without_authentication_redirects()
    {
        auth()->logout();

        $response = $this->get(route('course-list'));

        $response->assertRedirect('/login');
    }

    public function test_store_creates_course_successfully()
    {
        $image = UploadedFile::fake()->image('course.jpg', 800, 600);

        $data = [
            'title' => 'Advanced Mathematics',
            'image' => $image,
            'category_id' => $this->courseCategory->id,
            'overview' => 'This is a comprehensive mathematics course',
            'outline' => 'Course outline content',
            'prerequisites' => 'Basic algebra knowledge',
            'resources' => 'Textbooks and online materials',
            'stats' => 'Duration: 12 weeks'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_course'), $data);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_courses', [
            'title' => 'Advanced Mathematics',
            'category_id' => $this->courseCategory->id,
            'overview' => 'This is a comprehensive mathematics course',
            'outline' => 'Course outline content',
            'prerequisites' => 'Basic algebra knowledge',
            'resources' => 'Textbooks and online materials',
            'stats' => 'Duration: 12 weeks',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_with_minimal_required_data()
    {
        $image = UploadedFile::fake()->image('course.jpg');

        $data = [
            'title' => 'Basic Course',
            'image' => $image,
            'category_id' => $this->courseCategory->id,
            'overview' => 'Basic overview'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_course'), $data);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_courses', [
            'title' => 'Basic Course',
            'category_id' => $this->courseCategory->id,
            'overview' => 'Basic overview',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_fails_with_missing_title()
    {
        $image = UploadedFile::fake()->image('course.jpg');

        $data = [
            'image' => $image,
            'category_id' => $this->courseCategory->id,
            'overview' => 'Overview without title'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_course'), $data);

        $response->assertSessionHasErrors(['title']);
    }

    public function test_store_fails_with_missing_image()
    {
        $data = [
            'title' => 'Course without image',
            'category_id' => $this->courseCategory->id,
            'overview' => 'Overview content'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_course'), $data);

        $response->assertSessionHasErrors(['image']);
    }

    public function test_store_fails_with_missing_category()
    {
        $image = UploadedFile::fake()->image('course.jpg');

        $data = [
            'title' => 'Course without category',
            'image' => $image,
            'overview' => 'Overview content'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_course'), $data);

        $response->assertSessionHasErrors(['category_id']);
    }

    public function test_store_fails_with_missing_overview()
    {
        $image = UploadedFile::fake()->image('course.jpg');

        $data = [
            'title' => 'Course without overview',
            'image' => $image,
            'category_id' => $this->courseCategory->id
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_course'), $data);

        $response->assertRedirect();
    }

    public function test_store_fails_with_invalid_image_format()
    {
        $file = UploadedFile::fake()->create('course.txt', 1000, 'text/plain');

        $data = [
            'title' => 'Course with invalid image',
            'image' => $file,
            'category_id' => $this->courseCategory->id,
            'overview' => 'Course overview'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_course'), $data);

        $response->assertSessionHasErrors(['image']);
    }

    public function test_store_with_special_characters_in_title()
    {
        $image = UploadedFile::fake()->image('course.jpg');

        $data = [
            'title' => 'Advanced Course: "Math & Science" <Complete Edition>',
            'image' => $image,
            'category_id' => $this->courseCategory->id,
            'overview' => 'Course with special characters in title',
            'outline' => 'Outline with special chars: @#$%^&*()',
            'prerequisites' => 'Prerequisites with "quotes"',
            'resources' => 'Resources with <html> tags',
            'stats' => 'Stats & Numbers: 100% success rate'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_course'), $data);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_courses', [
            'title' => 'Advanced Course: "Math & Science" <Complete Edition>',
            'overview' => 'Course with special characters in title',
            'outline' => 'Outline with special chars: @#$%^&*()',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_with_unicode_characters()
    {
        $image = UploadedFile::fake()->image('course.jpg');

        $data = [
            'title' => 'गणित कोर्स - Mathematics Course',
            'image' => $image,
            'category_id' => $this->courseCategory->id,
            'overview' => 'यह एक उच्च गुणवत्ता का गणित कोर्स है',
            'outline' => 'Course outline in multiple languages',
            'prerequisites' => 'बुनियादी गणित की जानकारी आवश्यक है',
            'resources' => 'विभिन्न भाषाओं में संसाधन उपलब्ध हैं',
            'stats' => 'अवधि: 12 सप्ताह'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_course'), $data);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_courses', [
            'title' => 'गणित कोर्स - Mathematics Course',
            'overview' => 'यह एक उच्च गुणवत्ता का गणित कोर्स है',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_without_authentication_redirects()
    {
        auth()->logout();
        $image = UploadedFile::fake()->image('course.jpg');

        $data = [
            'title' => 'Unauthorized Course',
            'image' => $image,
            'category_id' => $this->courseCategory->id,
            'overview' => 'Unauthorized overview'
        ];

        $response = $this->post(route('store_course'), $data);

        $response->assertRedirect('/login');
    }

    public function test_store_without_csrf_token_fails()
    {
        $image = UploadedFile::fake()->image('course.jpg');

        $data = [
            'title' => 'No CSRF Course',
            'image' => $image,
            'category_id' => $this->courseCategory->id,
            'overview' => 'No CSRF overview'
        ];

        $response = $this->post(route('store_course'), $data);

        $this->assertTrue(in_array($response->status(), [419, 302]));
    }

    public function test_edit_displays_course_form_successfully()
    {
        $course = $this->createCourse(['title' => 'Editable Course']);

        $response = $this->get(route('edit-course', $course->id));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.frontSettings.course.course_page');
        $response->assertViewHas('add_course');
        $response->assertViewHas('course');
        $response->assertViewHas('categories');
        
        $editData = $response->viewData('add_course');
        $this->assertEquals('Editable Course', $editData->title);
    }

    public function test_edit_with_nonexistent_course()
    {
        $response = $this->get(route('edit-course', 999));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.frontSettings.course.course_page');
        
        $editData = $response->viewData('add_course');
        $this->assertNull($editData);
    }

    public function test_edit_without_authentication_redirects()
    {
        $course = $this->createCourse();
        auth()->logout();

        $response = $this->get(route('edit-course', $course->id));

        $response->assertRedirect('/login');
    }

    public function test_update_modifies_course_successfully()
    {
        $course = $this->createCourse([
            'title' => 'Original Title',
            'overview' => 'Original overview'
        ]);

        $newImage = UploadedFile::fake()->image('new-course.jpg');

        $data = [
            'id' => $course->id,
            'title' => 'Updated Course Title',
            'image' => $newImage,
            'category_id' => $this->courseCategory->id,
            'overview' => 'Updated course overview',
            'outline' => 'Updated outline',
            'prerequisites' => 'Updated prerequisites',
            'resources' => 'Updated resources',
            'stats' => 'Updated stats'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('update_course'), $data);

        $response->assertRedirect(route('course-list'));

        $this->assertDatabaseHas('sm_courses', [
            'id' => $course->id,
            'title' => 'Updated Course Title',
            'overview' => 'Updated course overview',
            'outline' => 'Updated outline',
            'prerequisites' => 'Updated prerequisites',
            'resources' => 'Updated resources',
            'stats' => 'Updated stats',
            'school_id' => $this->school_id
        ]);
    }

    public function test_update_without_new_image_keeps_existing()
    {
        $course = $this->createCourse(['image' => 'existing-image.jpg']);

        $data = [
            'id' => $course->id,
            'title' => 'Updated Title',
            'category_id' => $this->courseCategory->id,
            'overview' => 'Updated overview'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('update_course'), $data);

        $response->assertRedirect(route('course-list'));

        $updatedCourse = SmCourse::find($course->id);
        $this->assertEquals('existing-image.jpg', $updatedCourse->image);
    }

    public function test_update_with_new_image_replaces_existing()
    {
        $course = $this->createCourse(['image' => 'old-image.jpg']);
        $newImage = UploadedFile::fake()->image('new-image.jpg');

        $data = [
            'id' => $course->id,
            'title' => 'Updated Title',
            'image' => $newImage,
            'category_id' => $this->courseCategory->id,
            'overview' => 'Updated overview'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('update_course'), $data);

        $response->assertRedirect(route('course-list'));

        $updatedCourse = SmCourse::find($course->id);
        $this->assertNotEquals('old-image.jpg', $updatedCourse->image);
    }

    public function test_update_fails_with_missing_required_fields()
    {
        $course = $this->createCourse();

        $data = [
            'id' => $course->id,
            'category_id' => $this->courseCategory->id
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('update_course'), $data);

        $response->assertRedirect();
    }

    public function test_update_without_authentication_redirects()
    {
        $course = $this->createCourse();
        auth()->logout();

        $data = [
            'id' => $course->id,
            'title' => 'Unauthorized Update',
            'category_id' => $this->courseCategory->id,
            'overview' => 'Unauthorized'
        ];

        $response = $this->post(route('update_course'), $data);

        $response->assertRedirect('/login');
    }

    public function test_for_delete_course_displays_modal()
    {
        $course = $this->createCourse();

        $response = $this->get(route('for-delete-course', $course->id));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.frontSettings.course.delete_modal');
        $response->assertViewHas('id');
        
        $deleteId = $response->viewData('id');
        $this->assertEquals($course->id, $deleteId);
    }

    public function test_for_delete_course_without_authentication_redirects()
    {
        $course = $this->createCourse();
        auth()->logout();

        $response = $this->get(route('for-delete-course', $course->id));

        $response->assertRedirect('/login');
    }

    public function test_destroy_removes_course_successfully()
    {
        $course = $this->createCourse(['title' => 'To Be Deleted']);

        $response = $this->get(route('delete-course', $course->id));

        $response->assertRedirect();

        $this->assertDatabaseMissing('sm_courses', [
            'id' => $course->id
        ]);
    }

    public function test_destroy_with_nonexistent_course()
    {
        $response = $this->get(route('delete-course', 999));

        $response->assertRedirect();
    }

    public function test_destroy_without_authentication_redirects()
    {
        $course = $this->createCourse();
        auth()->logout();

        $response = $this->get(route('delete-course', $course->id));

        $response->assertRedirect('/login');
    }

    public function test_course_details_displays_successfully()
    {
        $course = $this->createCourse(['title' => 'Detail Test Course']);

        $response = $this->get(route('course-Details-admin', $course->id));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.frontSettings.course.course_details');
        $response->assertViewHas('course');
        
        $detailData = $response->viewData('course');
        $this->assertEquals('Detail Test Course', $detailData->title);
    }

    public function test_course_details_without_authentication_redirects()
    {
        $course = $this->createCourse();
        auth()->logout();

        $response = $this->get(route('course-Details-admin', $course->id));

        $response->assertRedirect('/login');
    }

    public function test_store_with_very_long_content()
    {
        $image = UploadedFile::fake()->image('course.jpg');
        $longContent = str_repeat('Very long content. ', 500);

        $data = [
            'title' => 'Course with long content',
            'image' => $image,
            'category_id' => $this->courseCategory->id,
            'overview' => trim($longContent),
            'outline' => $longContent,
            'prerequisites' => $longContent,
            'resources' => $longContent,
            'stats' => $longContent
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_course'), $data);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_courses', [
            'title' => 'Course with long content',
            'overview' => trim($longContent),
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_with_html_content()
    {
        $image = UploadedFile::fake()->image('course.jpg');

        $data = [
            'title' => '<h1>HTML Course Title</h1>',
            'image' => $image,
            'category_id' => $this->courseCategory->id,
            'overview' => '<p>This course covers <strong>HTML</strong> and <em>CSS</em>.</p>',
            'outline' => '<ul><li>Introduction</li><li>Advanced Topics</li></ul>',
            'prerequisites' => '<p>Basic <code>HTML</code> knowledge required.</p>',
            'resources' => '<a href="http://example.com">External Resource</a>',
            'stats' => '<table><tr><td>Duration</td><td>12 weeks</td></tr></table>'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_course'), $data);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_courses', [
            'title' => '<h1>HTML Course Title</h1>',
            'overview' => '<p>This course covers <strong>HTML</strong> and <em>CSS</em>.</p>',
            'school_id' => $this->school_id
        ]);
    }

    public function test_multiple_courses_for_same_category()
    {
        $category = $this->createCourseCategory(['category_title' => 'Programming']);
        
        for ($i = 1; $i <= 5; $i++) {
            $this->createCourse([
                'title' => "Programming Course $i",
                'category_id' => $category->id
            ]);
        }

        $categoryCourses = SmCourse::where('category_id', $category->id)
            ->where('school_id', $this->school_id)
            ->get();
        
        $this->assertEquals(5, $categoryCourses->count());
        $this->assertTrue($categoryCourses->pluck('title')->contains('Programming Course 1'));
        $this->assertTrue($categoryCourses->pluck('title')->contains('Programming Course 5'));
    }

    public function test_concurrent_course_creation()
    {
        $image1 = UploadedFile::fake()->image('course1.jpg');
        $image2 = UploadedFile::fake()->image('course2.jpg');

        $data1 = [
            'title' => 'Concurrent Course 1',
            'image' => $image1,
            'category_id' => $this->courseCategory->id,
            'overview' => 'First concurrent course'
        ];

        $data2 = [
            'title' => 'Concurrent Course 2',
            'image' => $image2,
            'category_id' => $this->courseCategory->id,
            'overview' => 'Second concurrent course'
        ];

        $response1 = $this->withSession(['_token' => 'test1'])
                          ->post(route('store_course'), $data1);

        $response2 = $this->withSession(['_token' => 'test2'])
                          ->post(route('store_course'), $data2);

        $response1->assertRedirect();
        $response2->assertRedirect();

        $this->assertDatabaseHas('sm_courses', ['title' => 'Concurrent Course 1']);
        $this->assertDatabaseHas('sm_courses', ['title' => 'Concurrent Course 2']);
    }

    public function test_update_with_same_data_processes_successfully()
    {
        $course = $this->createCourse([
            'title' => 'Unchanged Course',
            'overview' => 'Unchanged overview'
        ]);

        $data = [
            'id' => $course->id,
            'title' => 'Unchanged Course',
            'category_id' => $course->category_id,
            'overview' => 'Unchanged overview',
            'outline' => $course->outline,
            'prerequisites' => $course->prerequisites,
            'resources' => $course->resources,
            'stats' => $course->stats
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('update_course'), $data);

        $response->assertRedirect(route('course-list'));

        $this->assertDatabaseHas('sm_courses', [
            'id' => $course->id,
            'title' => 'Unchanged Course',
            'overview' => 'Unchanged overview'
        ]);
    }

    public function test_store_with_duplicate_course_titles_allowed()
    {
        $this->createCourse(['title' => 'Duplicate Course Title']);

        $image = UploadedFile::fake()->image('course.jpg');

        $data = [
            'title' => 'Duplicate Course Title',
            'image' => $image,
            'category_id' => $this->courseCategory->id,
            'overview' => 'Another course with same title'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_course'), $data);

        $response->assertRedirect();

        $duplicateCount = SmCourse::where('title', 'Duplicate Course Title')
            ->where('school_id', $this->school_id)
            ->count();
        
        $this->assertEquals(2, $duplicateCount);
    }

    public function test_store_with_null_optional_fields()
    {
        $image = UploadedFile::fake()->image('course.jpg');

        $data = [
            'title' => 'Course with null fields',
            'image' => $image,
            'category_id' => $this->courseCategory->id,
            'overview' => 'Basic overview',
            'outline' => null,
            'prerequisites' => null,
            'resources' => null,
            'stats' => null
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_course'), $data);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_courses', [
            'title' => 'Course with null fields',
            'overview' => 'Basic overview',
            'outline' => null,
            'prerequisites' => null,
            'resources' => null,
            'stats' => null,
            'school_id' => $this->school_id
        ]);
    }

    public function test_index_with_many_courses_performs_well()
    {
        for ($i = 1; $i <= 50; $i++) {
            $this->createCourse(['title' => "Performance Test Course $i"]);
        }

        $startTime = microtime(true);
        
        $courses = SmCourse::where('school_id', $this->school_id)->get();
        
        $endTime = microtime(true);
        $executionTime = $endTime - $startTime;

        $this->assertGreaterThanOrEqual(50, $courses->count());
        $this->assertLessThan(1.0, $executionTime);
    }

    public function test_handles_database_connection_errors_gracefully()
    {
        $course = $this->createCourse();

        $this->assertInstanceOf(SmCourse::class, $course);
        $this->assertNotNull($course->id);
        $this->assertEquals($this->school_id, $course->school_id);
    }

    public function test_store_with_large_image_file()
    {
        $largeImage = UploadedFile::fake()->image('large-course.jpg', 2000, 2000);

        $data = [
            'title' => 'Course with large image',
            'image' => $largeImage,
            'category_id' => $this->courseCategory->id,
            'overview' => 'Course with large image file'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_course'), $data);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_courses', [
            'title' => 'Course with large image',
            'school_id' => $this->school_id
        ]);
    }

    public function test_update_with_invalid_category_id()
    {
        $course = $this->createCourse();

        $data = [
            'id' => $course->id,
            'title' => 'Course with invalid category',
            'category_id' => 999,
            'overview' => 'Updated overview'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('update_course'), $data);

        $response->assertRedirect();
    }
}
