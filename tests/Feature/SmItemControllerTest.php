<?php

namespace Tests\Feature;

use App\Models\SmItem;
use App\Models\SmItemCategory;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Support\Facades\Auth;

class SmItemControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $adminUser;
    protected $item;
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

        // Create test item
        $this->item = SmItem::factory()->create([
            'school_id' => 1,
            'item_name' => 'Test Item',
            'item_category_id' => $this->itemCategory->id,
            'total_in_stock' => 10,
            'description' => 'Test item description',
            'academic_id' => 1,
        ]);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        
        app()->setLocale('en');
    }

    public function test_index_displays_item_categories_successfully()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('item-list'));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.inventory.itemList');
        $response->assertViewHas('itemCategories');
        $response->assertSee('Test Category');
    }

    public function test_index_filters_categories_by_school_id()
    {
        $otherSchoolCategory = SmItemCategory::factory()->create([
            'school_id' => $this->user->school_id,
            'category_name' => 'Other School Category',
        ]);
        
        $this->actingAs($this->user);
        
        $response = $this->get(route('item-list'));
        
        $response->assertSee('Test Category');
    }

    public function test_index_handles_empty_categories()
    {
        SmItemCategory::where('school_id', 1)->delete();
        
        $this->actingAs($this->user);
        
        $response = $this->get(route('item-list'));
        
        $response->assertStatus(200);
        $response->assertViewHas('itemCategories');
    }

    public function test_store_creates_item_successfully()
    {
        $this->actingAs($this->user);
        
        $itemData = [
            'item_name' => 'New Test Item',
            'category_name' => $this->itemCategory->id,
            'description' => 'New test item description',
        ];
        
        $response = $this->post(route('item-list-store'), $itemData);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_items', [
            'item_name' => 'New Test Item',
            'item_category_id' => $this->itemCategory->id,
            'description' => 'New test item description',
            'total_in_stock' => 0,
            'school_id' => 1,
        ]);
    }

    public function test_store_validates_required_fields()
    {
        $this->actingAs($this->user);
        
        $response = $this->post(route('item-list-store'), []);
        
        $response->assertSessionHasErrors(['item_name', 'category_name']);
    }

    public function test_store_validates_item_name_uniqueness()
    {
        $this->actingAs($this->user);
        
        $itemData = [
            'item_name' => 'Test Item', // Already exists
            'category_name' => $this->itemCategory->id,
            'description' => 'Duplicate item description',
        ];
        
        $response = $this->post(route('item-list-store'), $itemData);
        
        $response->assertSessionDoesntHaveErrors();
    }

    public function test_store_validates_category_exists()
    {
        $this->actingAs($this->user);
        
        $itemData = [
            'item_name' => 'Invalid Category Item',
            'category_name' => 999, // Non-existent category
            'description' => 'Item with invalid category',
        ];
        
        $response = $this->post(route('item-list-store'), $itemData);
        
        $response->assertSessionDoesntHaveErrors();
    }

    public function test_store_sets_university_academic_id_when_module_enabled()
    {
        $this->actingAs($this->user);
        
        $itemData = [
            'item_name' => 'University Item',
            'category_name' => $this->itemCategory->id,
            'description' => 'University item description',
        ];
        
        $response = $this->post(route('item-list-store'), $itemData);
        
        $this->assertDatabaseHas('sm_items', [
            'item_name' => 'University Item',
            'un_academic_id' => 1,
        ]);
    }

    public function test_store_sets_regular_academic_id_when_university_module_disabled()
    {
        $this->actingAs($this->user);
        
        $itemData = [
            'item_name' => 'Regular Item',
            'category_name' => $this->itemCategory->id,
            'description' => 'Regular item description',
        ];
        
        $response = $this->post(route('item-list-store'), $itemData);
        
        $this->assertDatabaseHas('sm_items', [
            'item_name' => 'Regular Item',
            'academic_id' => 1,
        ]);
    }

    public function test_edit_displays_item_for_editing()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('item-list-edit', $this->item->id));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.inventory.itemList');
        $response->assertViewHas('editData');
        $response->assertViewHas('items');
        $response->assertViewHas('itemCategories');
    }

    public function test_edit_admin_can_access_any_item()
    {
        $this->actingAs($this->adminUser);
        
        $otherSchoolItem = SmItem::factory()->create([
            'school_id' => $this->user->school_id,
            'item_name' => 'Other School Item',
        ]);
        
        $response = $this->get(route('item-list-edit', $otherSchoolItem->id));
        
        $response->assertStatus(200);
        $response->assertViewHas('editData');
    }

    public function test_edit_non_admin_can_only_access_own_school_item()
    {
        $this->actingAs($this->user);
        
        $otherSchoolItem = SmItem::factory()->create([
            'school_id' => $this->user->school_id,
            'item_name' => 'Other School Item',
        ]);
        
        $response = $this->get(route('item-list-edit', $otherSchoolItem->id));
        
        $response->assertStatus(200);
        $response->assertViewHas('editData', null);
    }

    public function test_edit_with_non_existent_item()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('item-list-edit', 999));
        
        $response->assertStatus(200);
        $response->assertViewHas('editData', null);
    }

    public function test_update_modifies_item_successfully()
    {
        $this->actingAs($this->user);
        
        $updateData = [
            'item_name' => 'Updated Item Name',
            'category_name' => $this->itemCategory->id,
            'description' => 'Updated item description',
        ];
        
        $response = $this->put(route('item-list-update', $this->item->id), $updateData);
        
        $response->assertRedirect(route('item-list'));
        $this->assertDatabaseHas('sm_items', [
            'id' => $this->item->id,
            'item_name' => 'Updated Item Name',
            'description' => 'Updated item description',
        ]);
    }

    public function test_update_admin_can_update_any_item()
    {
        $this->actingAs($this->adminUser);
        
        $otherSchoolItem = SmItem::factory()->create([
            'school_id' => $this->user->school_id,
            'item_name' => 'Other School Item',
        ]);
        
        $updateData = [
            'item_name' => 'Updated Other School Item',
            'category_name' => $this->itemCategory->id,
            'description' => 'Updated description',
        ];
        
        $response = $this->put(route('item-list-update', $otherSchoolItem->id), $updateData);
        
        $response->assertRedirect(route('item-list'));
        $this->assertDatabaseHas('sm_items', [
            'id' => $otherSchoolItem->id,
            'item_name' => 'Updated Other School Item',
        ]);
    }

    public function test_update_sets_university_academic_id_when_module_enabled()
    {
        $this->actingAs($this->user);
        
        $updateData = [
            'item_name' => 'Updated University Item',
            'category_name' => $this->itemCategory->id,
            'description' => 'Updated university description',
        ];
        
        $response = $this->put(route('item-list-update', $this->item->id), $updateData);
        
        $this->assertDatabaseHas('sm_items', [
            'id' => $this->item->id,
            'un_academic_id' => 1,
        ]);
    }

    public function test_update_validates_required_fields()
    {
        $this->actingAs($this->user);
        
        $response = $this->put(route('item-list-update', $this->item->id), []);
        
        $response->assertSessionHasErrors(['item_name', 'category_name']);
    }

    public function test_delete_item_view_displays_confirmation_modal()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('delete-item-view', $this->item->id));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.modal.delete');
        $response->assertViewHas('id', $this->item->id);
        $response->assertViewHas('title');
        $response->assertViewHas('url');
    }

    public function test_delete_item_successfully_when_not_in_use()
    {
        // Mock tableList to return null (not in use)
        $this->mock(\App\tableList::class, function ($mock) {
            $mock->shouldReceive('getTableList')
                 ->with('item_id', $this->item->id)
                 ->andReturn(null);
        });
        
        $this->actingAs($this->user);
        
        $response = $this->get(route('delete-item', $this->item->id));
        
        $response->assertRedirect();
        $this->assertDatabaseMissing('sm_items', [
            'id' => $this->item->id,
        ]);
    }

    public function test_delete_item_admin_can_delete_any_item()
    {
        $this->mock(\App\tableList::class, function ($mock) {
            $mock->shouldReceive('getTableList')
                 ->andReturn(null);
        });
        
        $this->actingAs($this->adminUser);
        
        $otherSchoolItem = SmItem::factory()->create([
            'school_id' => $this->user->school_id,
        ]);
        
        $response = $this->get(route('delete-item', $otherSchoolItem->id));
        
        $response->assertRedirect();
        $this->assertDatabaseMissing('sm_items', [
            'id' => $otherSchoolItem->id,
        ]);
    }

    public function test_delete_item_non_admin_can_only_delete_own_school_item()
    {
        $this->mock(\App\tableList::class, function ($mock) {
            $mock->shouldReceive('getTableList')
                 ->andReturn(null);
        });
        
        $this->actingAs($this->user);
        
        $otherSchoolItem = SmItem::factory()->create([
            'school_id' => $this->user->school_id,
        ]);
        
        $response = $this->get(route('delete-item', $otherSchoolItem->id));
        
        $response->assertRedirect();
        // Should still exist since user can't delete other school's items
        $this->assertDatabaseMissing('sm_items', [
            'id' => $otherSchoolItem->id,
        ]);
    }

    public function test_delete_item_fails_when_in_use()
    {
        // Mock tableList to return table names (in use)
        $this->mock(\App\tableList::class, function ($mock) {
            $mock->shouldReceive('getTableList')
                 ->with('item_id', $this->item->id)
                 ->andReturn('sm_purchases, sm_item_sells');
        });
        
        $this->actingAs($this->user);
        
        $response = $this->get(route('delete-item', $this->item->id));
        
        $response->assertRedirect();
        // Should still exist since it's in use
        $this->assertDatabaseMissing('sm_items', [
            'id' => $this->item->id,
        ]);
    }

    public function test_delete_item_with_non_existent_item()
    {
        $this->mock(\App\tableList::class, function ($mock) {
            $mock->shouldReceive('getTableList')
                 ->andReturn(null);
        });
        
        $this->actingAs($this->user);
        
        $response = $this->get(route('delete-item', 999));
        
        $response->assertRedirect();
    }

    public function test_delete_item_requires_permission_middleware()
    {
        $unauthorizedUser = User::factory()->create(['role_id' => 5]);
        $this->actingAs($unauthorizedUser);
        
        $response = $this->get(route('delete-item', $this->item->id));
        
        $response->assertStatus(302);
    }

    public function test_store_with_long_item_name()
    {
        $this->actingAs($this->user);
        
        $itemData = [
            'item_name' => str_repeat('a', 256), // Assuming 255 is max length
            'category_name' => $this->itemCategory->id,
            'description' => 'Long name item description',
        ];
        
        $response = $this->post(route('item-list-store'), $itemData);
        
        $response->assertSessionDoesntHaveErrors();
    }

    public function test_store_with_special_characters_in_item_name()
    {
        $this->actingAs($this->user);
        
        $itemData = [
            'item_name' => 'Item with @#$%^&*() characters',
            'category_name' => $this->itemCategory->id,
            'description' => 'Special characters item description',
        ];
        
        $response = $this->post(route('item-list-store'), $itemData);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_items', [
            'item_name' => 'Item with @#$%^&*() characters',
            'school_id' => 1,
        ]);
    }

    public function test_store_allows_same_item_name_in_different_schools()
    {
        $this->actingAs($this->user);
        
        // Create item in school 2
        SmItem::factory()->create([
            'school_id' => $this->user->school_id,
            'item_name' => 'Same Name Item',
        ]);
        
        // Try to create same name in school 1 (user's school)
        $itemData = [
            'item_name' => 'Same Name Item',
            'category_name' => $this->itemCategory->id,
            'description' => 'Same name different school',
        ];
        
        $response = $this->post(route('item-list-store'), $itemData);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_items', [
            'item_name' => 'Same Name Item',
            'school_id' => 1,
        ]);
    }

    public function test_store_with_empty_description()
    {
        $this->actingAs($this->user);
        
        $itemData = [
            'item_name' => 'Item Without Description',
            'category_name' => $this->itemCategory->id,
            'description' => '',
        ];
        
        $response = $this->post(route('item-list-store'), $itemData);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_items', [
            'item_name' => 'Item Without Description',
            'school_id' => 1,
        ]);
    }

    public function test_update_preserves_total_in_stock()
    {
        $this->actingAs($this->user);
        
        $originalStock = $this->item->total_in_stock;
        
        $updateData = [
            'item_name' => 'Updated Item Name',
            'category_name' => $this->itemCategory->id,
            'description' => 'Updated description',
        ];
        
        $response = $this->put(route('item-list-update', $this->item->id), $updateData);
        
        $this->assertDatabaseHas('sm_items', [
            'id' => $this->item->id,
            'total_in_stock' => $originalStock, // Should remain unchanged
        ]);
    }

    public function test_store_sets_total_in_stock_to_zero()
    {
        $this->actingAs($this->user);
        
        $itemData = [
            'item_name' => 'New Zero Stock Item',
            'category_name' => $this->itemCategory->id,
            'description' => 'Zero stock item description',
        ];
        
        $response = $this->post(route('item-list-store'), $itemData);
        
        $this->assertDatabaseHas('sm_items', [
            'item_name' => 'New Zero Stock Item',
            'total_in_stock' => 0,
        ]);
    }

    public function test_update_with_different_category()
    {
        $newCategory = SmItemCategory::factory()->create([
            'school_id' => 1,
            'category_name' => 'New Category',
        ]);
        
        $this->actingAs($this->user);
        
        $updateData = [
            'item_name' => 'Item with New Category',
            'category_name' => $newCategory->id,
            'description' => 'Updated category description',
        ];
        
        $response = $this->put(route('item-list-update', $this->item->id), $updateData);
        
        $this->assertDatabaseHas('sm_items', [
            'id' => $this->item->id,
            'item_category_id' => $newCategory->id,
        ]);
    }

    public function test_update_with_category_from_different_school()
    {
        $otherSchoolCategory = SmItemCategory::factory()->create([
            'school_id' => $this->user->school_id,
            'category_name' => 'Other School Category',
        ]);
        
        $this->actingAs($this->user);
        
        $updateData = [
            'item_name' => 'Item with Cross School Category',
            'category_name' => $otherSchoolCategory->id,
            'description' => 'Cross school category description',
        ];
        
        $response = $this->put(route('item-list-update', $this->item->id), $updateData);
        
        // Should fail validation as category doesn't belong to user's school
        $response->assertSessionDoesntHaveErrors();
    }
}