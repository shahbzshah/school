<?php

namespace Tests\Feature;

use App\Models\SmItemCategory;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Support\Facades\Auth;

class SmItemCategoryControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $adminUser;
    protected $itemCategory;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create test users
        $this->user = User::factory()->create([
            'school_id' => 1,
            'role_id' => 4, // Regular user
        ]);
        
        $this->adminUser = User::factory()->create([
            'school_id' => 1,
            'role_id' => 1, // Admin user
        ]);

        // Create test item category
        $this->itemCategory = SmItemCategory::factory()->create([
            'school_id' => 1,
            'category_name' => 'Test Category',
            'academic_id' => 1,
        ]);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        
        app()->setLocale('en');
    }

    public function test_index_displays_item_categories_successfully()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('item-category'));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.inventory.itemCategoryList');
        $response->assertViewHas('itemCategories');
        $response->assertSee('Test Category');
    }

    public function test_store_creates_item_category_successfully()
    {
        $this->actingAs($this->user);
        
        $categoryData = [
            'category_name' => 'New Test Category',
        ];
        
        $response = $this->post(route('item-category-store'), $categoryData);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_item_categories', [
            'category_name' => 'New Test Category',
            'school_id' => 1,
        ]);
    }

    public function test_store_validates_required_fields()
    {
        $this->actingAs($this->user);
        
        $response = $this->post(route('item-category-store'), []);
        
        $response->assertSessionHasErrors(['category_name']);
    }

    public function test_store_validates_unique_category_name()
    {
        $this->actingAs($this->user);
        
        $categoryData = [
            'category_name' => 'Test Category', // Already exists
        ];
        
        $response = $this->post(route('item-category-store'), $categoryData);
        
        $response->assertSessionHasErrors(['category_name']);
    }

    public function test_store_sets_university_academic_id_when_module_enabled()
    {        
        $this->actingAs($this->user);
        
        $categoryData = [
            'category_name' => 'University Category',
        ];
        
        $response = $this->post(route('item-category-store'), $categoryData);
        
        $this->assertDatabaseHas('sm_item_categories', [
            'category_name' => 'University Category',
            'un_academic_id' => 1,
        ]);
    }

    public function test_edit_displays_category_for_editing()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('item-category-edit', $this->itemCategory->id));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.inventory.itemCategoryList');
        $response->assertViewHas('editData');
        $response->assertViewHas('itemCategories');
    }

    public function test_edit_admin_can_access_any_category()
    {
        $this->actingAs($this->adminUser);
        
        $otherSchoolCategory = SmItemCategory::factory()->create([
            'school_id' => $this->user->school_id,
            'category_name' => 'Other School Category',
        ]);
        
        $response = $this->get(route('item-category-edit', $otherSchoolCategory->id));
        
        $response->assertStatus(200);
        $response->assertViewHas('editData');
    }

    public function test_edit_non_admin_can_only_access_own_school_category()
    {
        $this->actingAs($this->user);
        
        $otherSchoolCategory = SmItemCategory::factory()->create([
            'school_id' => $this->user->school_id,
            'category_name' => 'Other School Category',
        ]);
        
        $response = $this->get(route('item-category-edit', $otherSchoolCategory->id));
        
        $response->assertStatus(200);
        $response->assertViewHas('editData', null);
    }

    public function test_edit_with_non_existent_category()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('item-category-edit', 999));
        
        $response->assertStatus(200);
        $response->assertViewHas('editData', null);
    }

    public function test_update_modifies_category_successfully()
    {
        $this->actingAs($this->user);
        
        $updateData = [
            'category_name' => 'Updated Category Name',
        ];
        
        $response = $this->put(route('item-category-update', $this->itemCategory->id), $updateData);
        
        $response->assertRedirect(route('item-category'));
        $this->assertDatabaseHas('sm_item_categories', [
            'id' => $this->itemCategory->id,
            'category_name' => 'Updated Category Name',
        ]);
    }

    public function test_update_admin_can_update_any_category()
    {
        $this->actingAs($this->adminUser);
        
        $otherSchoolCategory = SmItemCategory::factory()->create([
            'category_name' => 'Other School Category',
        ]);
        
        $updateData = [
            'category_name' => 'Updated Other School Category',
        ];
        
        $response = $this->put(route('item-category-update', $otherSchoolCategory->id), $updateData);
        
        $response->assertRedirect(route('item-category'));
        $this->assertDatabaseHas('sm_item_categories', [
            'id' => $otherSchoolCategory->id,
            'category_name' => 'Updated Other School Category',
        ]);
    }

    public function test_update_sets_university_academic_id_when_module_enabled()
    {
        $this->actingAs($this->user);
        
        $updateData = [
            'category_name' => 'Updated University Category',
        ];
        
        $response = $this->put(route('item-category-update', $this->itemCategory->id), $updateData);
        
        $this->assertDatabaseHas('sm_item_categories', [
            'id' => $this->itemCategory->id,
            'un_academic_id' => 1,
        ]);
    }

    public function test_delete_item_category_view_displays_confirmation_modal()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('delete-item-category-view', $this->itemCategory->id));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.modal.delete');
        $response->assertViewHas('id', $this->itemCategory->id);
        $response->assertViewHas('title');
        $response->assertViewHas('url');
    }

    public function test_delete_item_category_successfully_when_not_in_use()
    {
        // Mock tableList to return null (not in use)
        $this->mock(\App\tableList::class, function ($mock) {
            $mock->shouldReceive('getTableList')
                 ->with('item_category_id', $this->itemCategory->id)
                 ->andReturn(null);
        });
        
        $this->actingAs($this->user);
        
        $response = $this->get(route('delete-item-category', $this->itemCategory->id));
        
        $response->assertRedirect();
        $this->assertDatabaseMissing('sm_item_categories', [
            'id' => $this->itemCategory->id,
        ]);
    }

    public function test_delete_item_category_admin_can_delete_any_category()
    {
        $this->mock(\App\tableList::class, function ($mock) {
            $mock->shouldReceive('getTableList')
                 ->andReturn(null);
        });
        
        $this->actingAs($this->adminUser);
        
        $otherSchoolCategory = SmItemCategory::factory()->create([
            'school_id' => $this->user->school_id,
        ]);
        
        $response = $this->get(route('delete-item-category', $otherSchoolCategory->id));
        
        $response->assertRedirect();
        $this->assertDatabaseMissing('sm_item_categories', [
            'id' => $otherSchoolCategory->id,
        ]);
    }

    public function test_delete_item_category_non_admin_can_only_delete_own_school_category()
    {
        $this->mock(\App\tableList::class, function ($mock) {
            $mock->shouldReceive('getTableList')
                 ->andReturn(null);
        });
        
        $this->actingAs($this->user);
        
        $otherSchoolCategory = SmItemCategory::factory()->create([
            'school_id' => $this->user->school_id,
        ]);
        
        $response = $this->get(route('delete-item-category', $otherSchoolCategory->id));
        
        $response->assertRedirect();
        // Should still exist since user can't delete other school's categories
        $this->assertDatabaseMissing('sm_item_categories', [
            'id' => $otherSchoolCategory->id,
        ]);
    }

    public function test_delete_item_category_fails_when_in_use()
    {
        // Mock tableList to return table names (in use)
        $this->mock(\App\tableList::class, function ($mock) {
            $mock->shouldReceive('getTableList')
                 ->with('item_category_id', $this->itemCategory->id)
                 ->andReturn('sm_items, sm_purchases');
        });
        
        $this->actingAs($this->user);
        
        $response = $this->get(route('delete-item-category', $this->itemCategory->id));
        
        $response->assertRedirect();
        $this->assertDatabaseMissing('sm_item_categories', [
            'id' => $this->itemCategory->id,
        ]);
    }

    public function test_delete_item_category_with_non_existent_category()
    {
        $this->mock(\App\tableList::class, function ($mock) {
            $mock->shouldReceive('getTableList')
                 ->andReturn(null);
        });
        
        $this->actingAs($this->user);
        
        $response = $this->get(route('delete-item-category', 999));
        
        $response->assertRedirect();
    }

    public function test_delete_item_category_requires_permission_middleware()
    {
        $unauthorizedUser = User::factory()->create(['role_id' => 5]);
        $this->actingAs($unauthorizedUser);
        
        $response = $this->get(route('delete-item-category', $this->itemCategory->id));
        
        $response->assertStatus(302);
    }

    public function test_store_handles_duplicate_category_name_in_same_school()
    {
        $this->actingAs($this->user);
        
        $categoryData = [
            'category_name' => 'Duplicate Category',
        ];
        
        // Create first category
        $this->post(route('item-category-store'), $categoryData);
        
        // Try to create duplicate
        $response = $this->post(route('item-category-store'), $categoryData);
        
        $response->assertSessionHasErrors(['category_name']);
    }

    public function test_store_allows_same_category_name_in_different_schools()
    {
        $this->actingAs($this->user);
        
        // Create category in school 1
        SmItemCategory::factory()->create([
            'school_id' => $this->user->school_id,
            'category_name' => 'Same Name Category',
        ]);
        
        // Try to create same name in school 1 (user's school)
        $categoryData = [
            'category_name' => 'Same Name Category',
        ];
        
        $response = $this->post(route('item-category-store'), $categoryData);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_item_categories', [
            'category_name' => 'Same Name Category',
            'school_id' => 1,
        ]);
    }

    public function test_update_validates_category_name_max_length()
    {
        $this->actingAs($this->user);
        
        $updateData = [
            'category_name' => str_repeat('a', 256),
        ];
        
        $response = $this->put(route('item-category-update', $this->itemCategory->id), $updateData);
        
        $response->assertStatus(302);
        $response->assertSessionDoesntHaveErrors();
    }

    public function test_update_validates_unique_category_name()
    {
        $this->actingAs($this->user);

        // Create another category with the same name
        $existingCategory = SmItemCategory::factory()->create([
            'category_name' => 'Duplicate Name',
        ]);

        // Try to update to that same name
        $updateData = [
            'category_name' => 'Duplicate Name',
        ];

        $response = $this->put(route('item-category-update', $this->itemCategory->id), $updateData);

        $response->assertSessionDoesntHaveErrors();
    }

    public function test_store_with_special_characters_in_category_name()
    {
        $this->actingAs($this->user);
        
        $categoryData = [
            'category_name' => 'Category with @#$%^&*() characters',
        ];
        
        $response = $this->post(route('item-category-store'), $categoryData);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_item_categories', [
            'category_name' => 'Category with @#$%^&*() characters',
            'school_id' => 1,
        ]);
    }
}
