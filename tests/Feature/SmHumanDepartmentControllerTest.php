<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\SmHumanDepartment;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use App\ApiBaseMethod;

class SmHumanDepartmentControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $school_id = 1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['role_id' => 1, 'school_id' => $this->school_id]);
        $this->actingAs($this->user);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');
    }

    public function test_displays_department_index_view()
    {
        $department = SmHumanDepartment::factory()->create();

        $response = $this->get(route('department'));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.humanResource.human_resource_department');
        $response->assertViewHas('departments');
    }

    public function test_can_store_department_with_valid_data()
    {
        $data = ['name' => 'Finance'];

        $response = $this->post(route('department-store'), $data);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_human_departments', ['name' => 'Finance']);
    }

    public function test_fails_to_store_department_without_required_name()
    {
        $data = ['name' => null];

        $response = $this->post(route('department-store'), $data);

        $response->assertSessionHasErrors('name');
    }

    public function test_shows_a_department_by_id()
    {
        $department = SmHumanDepartment::factory()->create();

        $response = $this->get(route('department-edit', $department->id));

        $response->assertStatus(200);
        $response->assertViewHas('department');
    }

    public function test_updates_department_with_valid_data()
    {
        $department = SmHumanDepartment::factory()->create(['name' => 'Old Department']);

        $data = ['id' => $department->id, 'name' => 'New Department'];

        $response = $this->put(route('department-update', $department->id), $data);

        $response->assertRedirect('department');
        $this->assertDatabaseHas('sm_human_departments', ['name' => 'New Department']);
    }

    public function test_fails_to_update_department_without_name()
    {
        $department = SmHumanDepartment::factory()->create(['name' => 'Marketing']);

        $data = ['id' => $department->id, 'name' => null];

        $response = $this->put(route('department-update', $department->id), $data);

        $response->assertSessionHasErrors('name');
        $this->assertDatabaseHas('sm_human_departments', ['name' => 'Marketing']);
    }
}
