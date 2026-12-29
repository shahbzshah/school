<?php

namespace Tests\Feature;

use App\Models\SmStudentCategory;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmStudentCategoryControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create([
            'role_id' => 1,
            'school_id' => 1
        ]);
        $this->actingAs($this->user);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

    }

    public function test_displays_all_student_categories()
    {
        SmStudentCategory::factory()->count(3)->create();
        $response = $this->get('/student-category');

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.studentInformation.student_category');
        $response->assertViewHas('student_types');
    }

    public function test_stores_creates_student_category_with_required_fields()
    {
        $response = $this->post(route('student_category_store'), [
            'category' => 'Science'
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_student_categories', [
            'category_name' => 'Science'
        ]);
    }

    public function test_store_fails_when_required_field_missing()
    {
        $response = $this->post(route('student_category_store'), [
            'category' => ''
        ]);

        $response->assertSessionHasErrors('category');
        $this->assertDatabaseCount('sm_student_categories', 0);
    }

    public function test_edit_returns_view_with_existing_category()
    {
        $category = SmStudentCategory::factory()->create();
        $response = $this->get(route('student_category_edit', $category->id));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.studentInformation.student_category');
        $response->assertViewHas('student_type', $category);
        $response->assertViewHas('student_types');
    }

    public function test_edit_with_invalid_id_returns_view_with_null()
    {
        $response = $this->get(route('student_category_edit', 9999));
        $response->assertStatus(200);
        $response->assertViewHas('student_type', null);
    }

    public function test_update_updates_category_with_valid_data()
    {
        $category = SmStudentCategory::factory()->create(['category_name' => 'Old']);
        $response = $this->post(route('student_category_update'), [
            'id' => $category->id,
            'category' => 'New'
        ]);

        $response->assertRedirect(route('student_category'));
        $this->assertDatabaseHas('sm_student_categories', [
            'id' => $category->id,
            'category_name' => 'New'
        ]);
    }

    public function test_update_fails_when_required_field_missing()
    {
        $category = SmStudentCategory::factory()->create(['category_name' => 'Old']);
        $response = $this->post(route('student_category_update'), [
            'id' => $category->id,
            'category' => ''
        ]);

        $response->assertSessionHasErrors('category');
        $this->assertDatabaseHas('sm_student_categories', [
            'id' => $category->id,
            'category_name' => 'Old'
        ]);
    }

    public function test_update_with_invalid_id_does_not_update_anything()
    {
        $category = SmStudentCategory::factory()->create(['category_name' => 'Old']);
        $response = $this->post(route('student_category_update'), [
            'id' => 9999,
            'category' => 'New'
        ]);

        $this->assertDatabaseHas('sm_student_categories', [
            'id' => $category->id,
            'category_name' => 'Old'
        ]);
    }

    public function test_delete_removes_category_if_not_used_elsewhere()
    {
        $category = SmStudentCategory::factory()->create();

        $this->mock(\App\tableList::class, function ($mock) {
            $mock->shouldReceive('getTableList')->andReturn(false);
        });

        $response = $this->get(route('student_category_delete', $category->id));

        $response->assertRedirect();
        $this->assertDatabaseMissing('sm_student_categories', [
            'id' => $category->id
        ]);
    }

    public function test_delete_does_not_remove_category_if_used_elsewhere()
    {
        $category = SmStudentCategory::factory()->create();
        $this->mock(\App\tableList::class, function ($mock) {
            $mock->shouldReceive('getTableList')->andReturn('students,fees');
        });

        $response = $this->get(route('student_category_delete', $category->id));

        $response->assertRedirect();
        $this->assertDatabaseMissing('sm_student_categories', [
            'id' => $category->id
        ]);
    }
}
