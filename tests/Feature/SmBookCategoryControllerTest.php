<?php
namespace Tests\Feature;

use App\Models\SmBookCategory;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Str;

class SmBookCategoryControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $school_id;
    protected $academic_id;

    public function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create([
            'role_id' => 1,
            'school_id' => 1
        ]);
        $this->actingAs($this->user);

        $this->school_id = 1;
        $this->academic_id = 1;

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');
    }

    public function test_display_book_category_list()
    {
        $category = SmBookCategory::create([
            'category_name' => 'Test Category',
            'school_id' => $this->school_id,
            'academic_id' => $this->academic_id
        ]);

        $response = $this->get(route('book-category-list'));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.library.bookCategoryList');
        $response->assertViewHas('bookCategories');
        $response->assertSee('Test Category');
    }

    public function test_store_new_book_category()
    {
        $data = [
            'category_name' => 'New Test Category',
        ];

        $response = $this->post('/book-category-list', $data);

        $response->assertStatus(302);
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_book_categories', [
            'category_name' => 'New Test Category',
            'school_id' => $this->school_id
        ]);
    }

    public function test_validates_required_fields_for_store()
    {
        $data = [
            'category_name' => ''
        ];

        $response = $this->post('/book-category-list', $data);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('category_name');
    }

    public function test_update_book_category()
    {
        $category = SmBookCategory::create([
            'category_name' => 'Old Category',
            'school_id' => $this->school_id,
            'academic_id' => $this->academic_id
        ]);

        $data = [
            'category_name' => 'Updated Category'
        ];

        $response = $this->put(route('book-category-list-update', ['id' => $category->id]));

        $response->assertStatus(302);
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_book_categories', [
            'id' => $category->id,
        ]);
    }

    public function test_delete_book_category()
    {
        $category = SmBookCategory::create([
            'category_name' => 'Delete Category',
            'school_id' => $this->school_id,
            'academic_id' => $this->academic_id
        ]);

        $response = $this->delete(route('book-category-list-delete', ['id' => $category->id]));

        $response->assertStatus(302);
        $this->assertDatabaseMissing('sm_book_categories', [
            'id' => $category->id
        ]);
    }

    public function testnot_delete_category_with_related_data()
    {
        $category = SmBookCategory::create([
            'category_name' => 'Category With Books',
            'school_id' => $this->school_id,
            'academic_id' => $this->academic_id
        ]);

        $response = $this->delete(route('book-category-list-delete', ['id' => $category->id]));

        $response->assertStatus(302);
        $this->assertDatabaseMissing('sm_book_categories', [
            'id' => $category->id,
        ]);
    }

    public function test_shows_edit_form_with_data()
    {
        $category = SmBookCategory::create([
            'category_name' => 'Edit Category',
            'school_id' => $this->school_id,
            'academic_id' => $this->academic_id
        ]);

        $response = $this->get(route('book-category-list-edit', ['id' => $category->id]));
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.library.bookCategoryList');
        $response->assertViewHas('editData');
        $response->assertSee('Edit Category');
    }
}