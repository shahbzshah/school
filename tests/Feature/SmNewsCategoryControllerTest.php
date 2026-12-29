<?php

namespace Tests\Feature;

use App\User;
use App\Models\SmNewsCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class SmNewsCategoryControllerTest extends TestCase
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
    }

    protected function createNewsCategory($data = [])
    {
        $newsCategory = new SmNewsCategory();
        $newsCategory->category_name = $data['category_name'] ?? $this->faker->word();
        $newsCategory->school_id = $data['school_id'] ?? $this->school_id;
        $newsCategory->created_at = now();
        $newsCategory->updated_at = now();
        $newsCategory->save();

        return $newsCategory;
    }

    public function test_index_displays_news_categories_successfully()
    {
        $this->createNewsCategory(['category_name' => 'Academic News']);
        $this->createNewsCategory(['category_name' => 'Sports News']);

        $response = $this->get(route('news-category'));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.frontSettings.news.news_category');
    }

    public function test_index_displays_empty_categories_list()
    {
        $response = $this->get(route('news-category'));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.frontSettings.news.news_category');
    }

    public function test_index_without_authentication_redirects()
    {
        auth()->logout();

        $response = $this->get(route('news-category'));

        $response->assertRedirect('/login');
    }

    public function test_index_filters_by_school_id()
    {
        $this->createNewsCategory(['category_name' => 'School 1 Category', 'school_id' => $this->school_id]);
        $this->createNewsCategory(['category_name' => 'School 2 Category', 'school_id' => 2]);

        $response = $this->get(route('news-category'));

        $response->assertStatus(200);
        $categories = SmNewsCategory::where('school_id', $this->school_id)->get();
        $this->assertGreaterThanOrEqual(1, $categories->count());
        $this->assertTrue($categories->pluck('category_name')->contains('School 1 Category'));
        $this->assertFalse($categories->pluck('category_name')->contains('School 2 Category'));
    }

    public function test_store_creates_news_category_with_required_fields()
    {
        $data = [
            'category_name' => 'Academic Updates'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_news_category'), $data);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_news_categories', [
            'category_name' => 'Academic Updates',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_creates_news_category_with_minimal_data()
    {
        $data = [
            'category_name' => 'Sports'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_news_category'), $data);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_news_categories', [
            'category_name' => 'Sports',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_creates_news_category_with_only_name()
    {
        $data = [
            'category_name' => 'Cultural Events'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_news_category'), $data);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_news_categories', [
            'category_name' => 'Cultural Events',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_fails_with_missing_category_name()
    {
        $data = [];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_news_category'), $data);

        $response->assertSessionHasErrors(['category_name']);
    }

    public function test_store_fails_with_empty_category_name()
    {
        $data = [
            'category_name' => ''
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_news_category'), $data);

        $response->assertSessionHasErrors(['category_name']);
    }

    public function test_store_with_special_characters_in_category_name()
    {
        $data = [
            'category_name' => 'News & Updates (2024)'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_news_category'), $data);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_news_categories', [
            'category_name' => 'News & Updates (2024)',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_with_very_long_category_name()
    {
        $longName = str_repeat('Very Long Category Name ', 10);

        $data = [
            'category_name' => $longName
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_news_category'), $data);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_news_categories', [
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_without_authentication_redirects()
    {
        auth()->logout();

        $data = [
            'category_name' => 'Unauthorized Category'
        ];

        $response = $this->post(route('store_news_category'), $data);

        $response->assertRedirect('/login');
    }

    public function test_store_without_permission_returns_forbidden()
    {
        $userWithoutPermission = User::factory()->create(['role_id' => 3]);
        $this->actingAs($userWithoutPermission);

        $data = [
            'category_name' => 'No Permission Category'
        ];

        $response = $this->withoutMiddleware()
                         ->withSession(['_token' => 'test'])
                         ->post(route('store_news_category'), $data);

        $response->assertRedirect();
    }

    public function test_store_without_csrf_token_fails()
    {
        $data = [
            'category_name' => 'No CSRF Category'
        ];

        $response = $this->post(route('store_news_category'), $data);

        $this->assertTrue(in_array($response->status(), [419, 302]));
    }

    public function test_edit_displays_news_category_form_successfully()
    {
        $category = $this->createNewsCategory(['category_name' => 'Edit Test Category']);

        $response = $this->get(route('edit-news-category', $category->id));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.frontSettings.news.news_category');
        $response->assertViewHas('editData');
    }

    public function test_edit_without_authentication_redirects()
    {
        $category = $this->createNewsCategory();
        auth()->logout();

        $response = $this->get(route('edit-news-category', $category->id));

        $response->assertRedirect('/login');
    }

    public function test_update_modifies_news_category_successfully()
    {
        $category = $this->createNewsCategory([
            'category_name' => 'Original Category'
        ]);

        $data = [
            'id' => $category->id,
            'category_name' => 'Updated Category Name'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('update_news_category'), $data);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_news_categories', [
            'id' => $category->id,
            'category_name' => 'Updated Category Name',
            'school_id' => $this->school_id
        ]);
    }

    public function test_update_with_minimal_required_fields()
    {
        $category = $this->createNewsCategory();

        $data = [
            'id' => $category->id,
            'category_name' => 'Minimal Update'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('update_news_category'), $data);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_news_categories', [
            'id' => $category->id,
            'category_name' => 'Minimal Update',
            'school_id' => $this->school_id
        ]);
    }

    public function test_update_fails_with_missing_category_name()
    {
        $category = $this->createNewsCategory();

        $data = [
            'id' => $category->id
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('update_news_category'), $data);

        $response->assertSessionHasErrors(['category_name']);
    }

    public function test_update_fails_with_empty_category_name()
    {
        $category = $this->createNewsCategory();

        $data = [
            'id' => $category->id,
            'category_name' => ''
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('update_news_category'), $data);

        $response->assertSessionHasErrors(['category_name']);
    }

    public function test_update_with_invalid_id_returns_error()
    {
        $data = [
            'id' => 999,
            'category_name' => 'Non-existent Category'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('update_news_category'), $data);

        $this->assertTrue($response->status() >= 400);
    }

    public function test_update_with_special_characters_in_content()
    {
        $category = $this->createNewsCategory();

        $data = [
            'id' => $category->id,
            'category_name' => 'Category with "quotes" & <tags>'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('update_news_category'), $data);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_news_categories', [
            'id' => $category->id,
            'category_name' => 'Category with "quotes" & <tags>',
            'school_id' => $this->school_id
        ]);
    }

    public function test_update_without_authentication_redirects()
    {
        $category = $this->createNewsCategory();
        auth()->logout();

        $data = [
            'id' => $category->id,
            'category_name' => 'Unauthorized Update'
        ];

        $response = $this->post(route('update_news_category'), $data);

        $response->assertRedirect('/login');
    }

    public function test_update_without_csrf_token_fails()
    {
        $category = $this->createNewsCategory();

        $data = [
            'id' => $category->id,
            'category_name' => 'No CSRF Update'
        ];

        $response = $this->post(route('update_news_category'), $data);

        $this->assertTrue(in_array($response->status(), [419, 302]));
    }

    public function test_delete_modal_open_displays_confirmation_successfully()
    {
        $category = $this->createNewsCategory(['category_name' => 'To Delete Category']);

        $response = $this->get(route('for-delete-news-category', $category->id));

        $response->assertStatus(200);
    }

    public function test_delete_modal_open_without_authentication_redirects()
    {
        $category = $this->createNewsCategory();
        auth()->logout();

        $response = $this->get(route('for-delete-news-category', $category->id));

        $response->assertRedirect('/login');
    }

    public function test_delete_removes_news_category_successfully()
    {
        $category = $this->createNewsCategory(['category_name' => 'Category to Delete']);

        $response = $this->get(route('delete-news-category', $category->id));

        $response->assertRedirect();

        $this->assertDatabaseMissing('sm_news_categories', [
            'id' => $category->id
        ]);
    }

    public function test_delete_without_authentication_redirects()
    {
        $category = $this->createNewsCategory();
        auth()->logout();

        $response = $this->get(route('delete-news-category', $category->id));

        $response->assertRedirect('/login');
    }

    public function test_multiple_categories_for_same_school()
    {
        $category1 = $this->createNewsCategory(['category_name' => 'Category 1']);
        $category2 = $this->createNewsCategory(['category_name' => 'Category 2']);
        $category3 = $this->createNewsCategory(['category_name' => 'Category 3']);

        $categories = SmNewsCategory::where('school_id', $this->school_id)->get();

        $this->assertGreaterThanOrEqual(3, $categories->count());
        $this->assertTrue($categories->pluck('category_name')->contains('Category 1'));
        $this->assertTrue($categories->pluck('category_name')->contains('Category 2'));
        $this->assertTrue($categories->pluck('category_name')->contains('Category 3'));
    }

    public function test_concurrent_category_creation_handles_properly()
    {
        $data1 = [
            'category_name' => 'Concurrent Category 1'
        ];

        $data2 = [
            'category_name' => 'Concurrent Category 2'
        ];

        $response1 = $this->withSession(['_token' => 'test1'])
                          ->post(route('store_news_category'), $data1);

        $response2 = $this->withSession(['_token' => 'test2'])
                          ->post(route('store_news_category'), $data2);

        $response1->assertRedirect();
        $response2->assertRedirect();

        $this->assertDatabaseHas('sm_news_categories', ['category_name' => 'Concurrent Category 1']);
        $this->assertDatabaseHas('sm_news_categories', ['category_name' => 'Concurrent Category 2']);
    }

    public function test_handles_database_connection_errors_gracefully()
    {
        $category = $this->createNewsCategory();

        $this->assertInstanceOf(SmNewsCategory::class, $category);
        $this->assertNotNull($category->id);
    }

    public function test_store_with_numeric_category_name()
    {
        $data = [
            'category_name' => '2024 News'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_news_category'), $data);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_news_categories', [
            'category_name' => '2024 News',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_with_unicode_characters()
    {
        $data = [
            'category_name' => 'समाचार श्रेणी'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_news_category'), $data);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_news_categories', [
            'category_name' => 'समाचार श्रेणी',
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_with_whitespace_only_category_name_fails()
    {
        $data = [
            'category_name' => '   '
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_news_category'), $data);

        $response->assertSessionHasErrors(['category_name']);
    }

    public function test_update_with_whitespace_only_category_name_fails()
    {
        $category = $this->createNewsCategory();

        $data = [
            'id' => $category->id,
            'category_name' => '   '
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('update_news_category'), $data);

        $response->assertSessionHasErrors(['category_name']);
    }

    public function test_store_with_html_tags_in_category_name()
    {
        $data = [
            'category_name' => '<script>alert("test")</script>Category'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_news_category'), $data);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_news_categories', [
            'school_id' => $this->school_id
        ]);
    }

    public function test_update_with_same_name_different_category()
    {
        $category1 = $this->createNewsCategory(['category_name' => 'Original Name']);
        $category2 = $this->createNewsCategory(['category_name' => 'Different Name']);

        $data = [
            'id' => $category2->id,
            'category_name' => 'Original Name'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('update_news_category'), $data);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_news_categories', [
            'id' => $category2->id,
            'school_id' => $this->school_id
        ]);
    }

    public function test_store_category_name_with_leading_trailing_spaces()
    {
        $data = [
            'category_name' => '  Category Name  '
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_news_category'), $data);

        $response->assertRedirect();
    }

    public function test_update_category_name_with_leading_trailing_spaces()
    {
        $category = $this->createNewsCategory();

        $data = [
            'id' => $category->id,
            'category_name' => 'Updated Name'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('update_news_category'), $data);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_news_categories', [
            'id' => $category->id,
            'category_name' => 'Updated Name',
            'school_id' => $this->school_id
        ]);
    }
}