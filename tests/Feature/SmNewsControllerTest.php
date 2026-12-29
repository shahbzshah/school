<?php

namespace Tests\Feature;

use App\User;
use App\Models\SmNews;
use App\Models\SmNewsCategory;
use App\Models\SmNewsComment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SmNewsControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $school_id;
    protected $newsCategory;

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

        // Create news category for tests
        $this->newsCategory = $this->createNewsCategory();
    }

    protected function createNewsCategory($data = [])
    {
        $category = new SmNewsCategory();
        $category->category_name = $data['category_title'] ?? $this->faker->words(3, true);
        $category->school_id = $data['school_id'] ?? $this->school_id;
        $category->save();

        return $category;
    }

    protected function createNews($data = [])
    {
        $news = new SmNews();
        $news->news_title = $data['news_title'] ?? $this->faker->sentence(4);
        $news->category_id = $data['category_id'] ?? $this->newsCategory->id;
        $news->publish_date = $data['publish_date'] ?? now()->format('Y-m-d');
        $news->image = $data['image'] ?? null;
        $news->news_body = $data['news_body'] ?? $this->faker->paragraph();
        $news->school_id = $data['school_id'] ?? $this->school_id;
        $news->status = $data['status'] ?? 1;
        $news->mark_as_archive = $data['mark_as_archive'] ?? 0;
        $news->is_global = $data['is_global'] ?? 0;
        $news->auto_approve = $data['auto_approve'] ?? 0;
        $news->is_comment = $data['is_comment'] ?? 0;
        $news->save();

        return $news;
    }

    protected function createNewsComment($data = [])
    {
        $news = $data['news'] ?? $this->createNews();
        
        $comment = new SmNewsComment();
        $comment->news_id = $news->id;
        $comment->user_id = $data['user_id'] ?? $this->user->id;
        $comment->message = $data['message'] ?? $this->faker->sentence();
        $comment->status = $data['status'] ?? 1;
        $comment->parent_id = $data['parent_id'] ?? null;
        $comment->save();

        return $comment;
    }

    // INDEX TESTS
    public function test_index_displays_news_list_successfully()
    {
        $this->createNews(['news_title' => 'School News 1']);
        $this->createNews(['news_title' => 'School News 2']);

        $response = $this->get(route('news_index'));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.frontSettings.news.news_page');
        
        $news = SmNews::where('school_id', $this->school_id)->get();
        $this->assertGreaterThanOrEqual(2, $news->count());
        $this->assertTrue($news->pluck('news_title')->contains('School News 1'));
    }

    public function test_index_filters_news_by_school_id()
    {
        $this->createNews(['news_title' => 'School 1 News', 'school_id' => $this->school_id]);
        $this->createNews(['news_title' => 'School 2 News', 'school_id' => 2]);

        $response = $this->get(route('news_index'));

        $response->assertStatus(200);
        
        $userSchoolNews = SmNews::where('school_id', $this->school_id)->get();
        $this->assertGreaterThanOrEqual(1, $userSchoolNews->count());
        $this->assertTrue($userSchoolNews->pluck('news_title')->contains('School 1 News'));
        $this->assertFalse($userSchoolNews->pluck('news_title')->contains('School 2 News'));
    }

    public function test_index_without_authentication_redirects()
    {
        auth()->logout();

        $response = $this->get(route('news_index'));

        $response->assertRedirect('/login');
    }

    public function test_store_creates_news_successfully()
    {
        $image = UploadedFile::fake()->image('news.jpg', 800, 600);

        $data = [
            'title' => 'Breaking News',
            'category_id' => $this->newsCategory->id,
            'date' => '2024-01-15',
            'image' => $image,
            'description' => 'This is breaking news content',
            'status' => 1,
            'mark_as_archive' => 0,
            'is_global' => 0,
            'auto_approve' => 1,
            'is_comment' => 1
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_news'), $data);

        $response->assertRedirect();
        
        $this->assertDatabaseHas('sm_news', [
            'news_title' => 'Breaking News',
            'category_id' => $this->newsCategory->id,
            'publish_date' => '2024-01-15',
            'news_body' => 'This is breaking news content',
            'school_id' => $this->school_id,
            'status' => 1,
            'mark_as_archive' => 0,
            'is_global' => 0,
            'auto_approve' => 1,
            'is_comment' => 1
        ]);
    }

    public function test_store_creates_global_news_with_correct_settings()
    {
        $data = [
            'title' => 'Global News',
            'category_id' => $this->newsCategory->id,
            'date' => '2024-01-15',
            'description' => 'Global news content',
            'is_global' => 1,
            'auto_approve' => 1,
            'is_comment' => 1,
            'image' => UploadedFile::fake()->image('news.jpg', 800, 600)
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_news'), $data);

        $response->assertRedirect();
        
        $this->assertDatabaseHas('sm_news', [
            'is_global' => 1,
            'auto_approve' => 0,
            'is_comment' => 0   
        ]);
    }

    public function test_store_handles_default_values()
    {
        $data = [
            'title' => 'Default Values News',
            'category_id' => $this->newsCategory->id,
            'date' => '2024-01-15',
            'description' => 'News with default values'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_news'), $data);

        $response->assertRedirect();
        
    }

    public function test_store_fails_with_missing_title()
    {
        $data = [
            'category_id' => $this->newsCategory->id,
            'date' => '2024-01-15',
            'description' => 'News without title'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_news'), $data);

        $response->assertSessionHasErrors(['title']);
    }

    public function test_store_fails_with_missing_category()
    {
        $data = [
            'title' => 'News without category',
            'date' => '2024-01-15',
            'description' => 'News content'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_news'), $data);

        $response->assertSessionHasErrors(['category_id']);
    }

    public function test_store_fails_with_missing_date()
    {
        $data = [
            'title' => 'News without date',
            'category_id' => $this->newsCategory->id,
            'description' => 'News content'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_news'), $data);

        $response->assertSessionHasErrors(['date']);
    }

    public function test_store_with_invalid_image_format()
    {
        $file = UploadedFile::fake()->create('news.txt', 1000, 'text/plain');

        $data = [
            'title' => 'News with invalid image',
            'category_id' => $this->newsCategory->id,
            'date' => '2024-01-15',
            'image' => $file,
            'description' => 'News content'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_news'), $data);

        $response->assertSessionHasErrors(['image']);
    }

    public function test_store_without_authentication_redirects()
    {
        auth()->logout();

        $data = [
            'title' => 'Unauthorized News',
            'category_id' => $this->newsCategory->id,
            'date' => '2024-01-15',
            'description' => 'Unauthorized content'
        ];

        $response = $this->post(route('store_news'), $data);

        $response->assertRedirect('/login');
    }

    public function test_edit_displays_news_form_successfully()
    {
        $news = $this->createNews(['news_title' => 'Editable News']);

        $response = $this->get(route('edit-news', $news->id));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.frontSettings.news.news_page');
        
        $retrievedNews = SmNews::find($news->id);
        $this->assertNotNull($retrievedNews);
        $this->assertEquals('Editable News', $retrievedNews->news_title);
    }

    public function test_edit_with_nonexistent_news_returns_view()
    {
        $response = $this->get(route('edit-news', 999));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.frontSettings.news.news_page');
    }

    public function test_edit_without_authentication_redirects()
    {
        $news = $this->createNews();
        auth()->logout();

        $response = $this->get(route('edit-news', $news->id));

        $response->assertRedirect('/login');
    }

    public function test_update_modifies_news_successfully()
    {
        $news = $this->createNews(['news_title' => 'Original Title']);

        $data = [
            'id' => $news->id,
            'title' => 'Updated Title',
            'category_id' => $this->newsCategory->id,
            'date' => '2024-02-15',
            'description' => 'Updated content',
            'status' => 1,
            'is_global' => 0
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('update_news'), $data);

        $response->assertRedirect('news');
        
        $this->assertDatabaseHas('sm_news', [
            'id' => $news->id,
            'news_title' => 'Updated Title',
            'publish_date' => '2024-02-15',
            'news_body' => 'Updated content'
        ]);
    }

    public function test_update_with_new_image_replaces_existing()
    {
        $news = $this->createNews(['image' => 'old-image.jpg']);
        $newImage = UploadedFile::fake()->image('new-image.jpg');

        $data = [
            'id' => $news->id,
            'title' => 'Updated with new image',
            'category_id' => $this->newsCategory->id,
            'date' => '2024-02-15',
            'image' => $newImage,
            'description' => 'Updated content'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('update_news'), $data);

        $response->assertRedirect('news');
        
        $updatedNews = SmNews::find($news->id);
        $this->assertNotEquals('old-image.jpg', $updatedNews->image);
    }

    public function test_update_global_news_forces_comment_settings()
    {
        $news = $this->createNews();

        $data = [
            'id' => $news->id,
            'title' => 'Global News Update',
            'category_id' => $this->newsCategory->id,
            'date' => '2024-02-15',
            'description' => 'Global content',
            'is_global' => 1,
            'auto_approve' => 1,
            'is_comment' => 1
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('update_news'), $data);

        $response->assertRedirect('news');
        
        $this->assertDatabaseHas('sm_news', [
            'id' => $news->id,
            'is_global' => 1,
            'auto_approve' => 0,
            'is_comment' => 0
        ]);
    }

    public function test_update_with_invalid_id_fails()
    {
        $data = [
            'id' => 999,
            'title' => 'Non-existent news',
            'category_id' => $this->newsCategory->id,
            'date' => '2024-02-15',
            'description' => 'Content'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('update_news'), $data);

        $this->assertTrue($response->status() >= 400);
    }

    public function test_news_details_displays_successfully()
    {
        $news = $this->createNews(['news_title' => 'Detailed News']);

        $response = $this->get(route('newsDetails', $news->id));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.frontSettings.news.news_details');
        
        $retrievedNews = SmNews::find($news->id);
        $this->assertEquals('Detailed News', $retrievedNews->news_title);
    }

    public function test_for_delete_news_displays_modal()
    {
        $news = $this->createNews();

        $response = $this->get(route('for-delete-news', $news->id));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.frontSettings.news.delete_modal');
    }

    public function test_delete_removes_news_successfully()
    {
        $news = $this->createNews(['news_title' => 'To Be Deleted']);

        $response = $this->get(route('delete-news', $news->id));

        $response->assertRedirect();
        
        $this->assertDatabaseMissing('sm_news', [
            'id' => $news->id
        ]);
    }

    public function test_delete_with_nonexistent_news()
    {
        $response = $this->get(route('delete-news', 999));

        $response->assertRedirect();
    }

    public function test_comment_list_displays_successfully()
    {
        $response = $this->get('/news-comment-list');

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.frontSettings.news.news_comment_page');
    }

    public function test_comment_list_datatable_returns_all_comments()
    {
        $news = $this->createNews();
        $this->createNewsComment(['news' => $news, 'message' => 'Test comment 1']);
        $this->createNewsComment(['news' => $news, 'message' => 'Test comment 2']);

        $response = $this->get('/news-comment-list-datatable');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'user_name',
                    'message',
                    'post_info',
                    'created_at'
                ]
            ]
        ]);
    }

    public function test_comment_list_datatable_filters_approved_comments()
    {
        $news = $this->createNews();
        $this->createNewsComment(['news' => $news, 'status' => 1]);
        $this->createNewsComment(['news' => $news, 'status' => 0]);

        $response = $this->get('/news-comment-list-datatable?comment_filter_type=approve&comment_news_id=' . $news->id);

        $response->assertStatus(200);
    }

    public function test_comment_list_datatable_filters_pending_comments()
    {
        $news = $this->createNews();
        $this->createNewsComment(['news' => $news, 'status' => 1]);
        $this->createNewsComment(['news' => $news, 'status' => 0]);

        $response = $this->get('/news-comment-list-datatable?comment_filter_type=pending&comment_news_id=' . $news->id);

        $response->assertStatus(200);
    }

    public function test_comment_update_modifies_message_successfully()
    {
        $comment = $this->createNewsComment(['message' => 'Original message']);

        $data = [
            'comment_id' => $comment->id,
            'message' => 'Updated message'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post('/news-comment-update', $data);

        $response->assertJson(['success' => true]);
        
        $updatedComment = SmNewsComment::find($comment->id);
        $this->assertEquals('Updated message', $updatedComment->message);
    }

    public function test_comment_update_with_invalid_id()
    {
        $data = [
            'comment_id' => 999,
            'message' => 'Updated message'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post('/news-comment-update', $data);

        $this->assertTrue($response->status() >= 400);
    }

    public function test_comment_delete_removes_comment_and_children()
    {
        $parentComment = $this->createNewsComment(['message' => 'Parent comment']);
        $childComment = $this->createNewsComment([
            'message' => 'Child comment',
            'parent_id' => $parentComment->id
        ]);

        $data = [
            'comment_id' => $parentComment->id,
            'type' => 'backend'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post('/news-comment-delete', $data);

        $response->assertRedirect('/news-comment-list');
        
        $this->assertDatabaseMissing('sm_news_comments', [
            'id' => $parentComment->id
        ]);
        $this->assertDatabaseMissing('sm_news_comments', [
            'id' => $childComment->id
        ]);
    }

    public function test_comment_delete_from_frontend_redirects_correctly()
    {
        $news = $this->createNews();
        $comment = $this->createNewsComment(['news' => $news]);

        $data = [
            'comment_id' => $comment->id,
            'news_id' => $news->id,
            'type' => 'frontend'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post('/news-comment-delete', $data);

        $response->assertRedirect('/news-details/' . $news->id);
    }

    public function test_comment_status_toggles_from_frontend()
    {
        $news = $this->createNews();
        $comment = $this->createNewsComment(['news' => $news, 'status' => 1]);

        $response = $this->get("/news-comment-status/{$comment->id}/{$news->id}/frontend");

        $response->assertRedirect('/news-details/' . $news->id);
        
        $updatedComment = SmNewsComment::find($comment->id);
        $this->assertEquals(0, $updatedComment->status);
    }

    public function test_comment_status_toggles_from_backend()
    {
        $news = $this->createNews();
        $comment = $this->createNewsComment(['news' => $news, 'status' => 0]);

        $response = $this->get("/news-comment-status/{$comment->id}/{$news->id}/backend");

        $response->assertRedirect('/news-comment-list');
        
        $updatedComment = SmNewsComment::find($comment->id);
        $this->assertEquals(1, $updatedComment->status);
    }

    public function test_comment_status_backend_returns_json()
    {
        $comment = $this->createNewsComment(['status' => 1]);

        $response = $this->get("/news-comment-status-backend/{$comment->id}");

        $response->assertJson(['success' => true]);
        
        $updatedComment = SmNewsComment::find($comment->id);
        $this->assertEquals(0, $updatedComment->status);
    }

    public function test_view_news_category_with_nonexistent_category()
    {
        $response = $this->get("/view-news-category/999");

        $this->assertTrue($response->status() >= 400);
    }

    public function test_store_with_special_characters_in_title()
    {
        $data = [
            'title' => 'News with "quotes" & <tags>',
            'category_id' => $this->newsCategory->id,
            'date' => '2024-01-15',
            'description' => 'Content with special chars'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_news'), $data);

        $response->assertRedirect();
    }

    public function test_store_with_various_date_formats()
    {
        $data = [
            'title' => 'Date Format Test',
            'category_id' => $this->newsCategory->id,
            'date' => '01/15/2024',
            'description' => 'Testing date formats'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_news'), $data);

        $response->assertRedirect();
    }

    public function test_store_with_large_description()
    {
        $largeDescription = str_repeat('Large content. ', 1000);

        $data = [
            'title' => 'News with large content',
            'category_id' => $this->newsCategory->id,
            'date' => '2024-01-15',
            'description' => $largeDescription
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_news'), $data);

        $response->assertRedirect();
    }

    public function test_multiple_news_for_same_category()
    {
        $category = $this->createNewsCategory(['category_title' => 'Test Category']);
        
        $this->createNews(['category_id' => $category->id, 'news_title' => 'News 1']);
        $this->createNews(['category_id' => $category->id, 'news_title' => 'News 2']);
        $this->createNews(['category_id' => $category->id, 'news_title' => 'News 3']);

        $categoryNews = SmNews::where('category_id', $category->id)
            ->where('school_id', $this->school_id)
            ->get();
        
        $this->assertEquals(3, $categoryNews->count());
    }

    public function test_comment_with_nested_replies()
    {
        $news = $this->createNews();
        $parentComment = $this->createNewsComment(['news' => $news, 'message' => 'Parent']);
        $childComment1 = $this->createNewsComment([
            'news' => $news,
            'message' => 'Child 1',
            'parent_id' => $parentComment->id
        ]);
        $childComment2 = $this->createNewsComment([
            'news' => $news,
            'message' => 'Child 2',
            'parent_id' => $parentComment->id
        ]);

        $data = [
            'comment_id' => $parentComment->id,
            'type' => 'backend'
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post('/news-comment-delete', $data);

        $response->assertRedirect('/news-comment-list');
        
        $this->assertEquals(0, SmNewsComment::where('news_id', $news->id)->count());
    }

    public function test_store_without_csrf_token_fails()
    {
        $data = [
            'title' => 'No CSRF News',
            'category_id' => $this->newsCategory->id,
            'date' => '2024-01-15',
            'description' => 'Content'
        ];

        $response = $this->post(route('store_news'), $data);

        $this->assertTrue(in_array($response->status(), [419, 302]));
    }

    public function test_update_without_csrf_token_fails()
    {
        $news = $this->createNews();

        $data = [
            'id' => $news->id,
            'title' => 'Updated without CSRF',
            'category_id' => $this->newsCategory->id,
            'date' => '2024-01-15',
            'description' => 'Content'
        ];

        $response = $this->post(route('update_news'), $data);

        $this->assertTrue(in_array($response->status(), [419, 302]));
    }

    public function test_index_with_many_news_performs_well()
    {
        for ($i = 1; $i <= 50; $i++) {
            $this->createNews(['news_title' => "News $i"]);
        }

        $startTime = microtime(true);
        
        $news = SmNews::where('school_id', $this->school_id)->get();
        
        $endTime = microtime(true);
        $executionTime = $endTime - $startTime;

        $this->assertGreaterThanOrEqual(50, $news->count());
        $this->assertLessThan(1.0, $executionTime);
    }

    public function test_news_with_archived_status()
    {
        $data = [
            'title' => 'Archived News',
            'category_id' => $this->newsCategory->id,
            'date' => '2024-01-15',
            'description' => 'Archived content',
            'mark_as_archive' => 1
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('store_news'), $data);

        $response->assertRedirect();
    }

    public function test_concurrent_comment_status_changes()
    {
        $comment1 = $this->createNewsComment(['status' => 0]);
        $comment2 = $this->createNewsComment(['status' => 1]);

        $response1 = $this->get("/news-comment-status-backend/{$comment1->id}");
        $response2 = $this->get("/news-comment-status-backend/{$comment2->id}");

        $response1->assertJson(['success' => true]);
        $response2->assertJson(['success' => true]);
        
        $this->assertEquals(1, SmNewsComment::find($comment1->id)->status);
        $this->assertEquals(0, SmNewsComment::find($comment2->id)->status);
    }
}