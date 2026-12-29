<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\SmDesignation;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Mockery;
use App\ApiBaseMethod;

class SmDesignationControllerTest extends TestCase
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

    public function test_displays_designation_index_view()
    {
        $designation = SmDesignation::factory()->create();

        $response = $this->get(route('designation'));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.humanResource.designation');
        $response->assertViewHas('designations');
    }

    public function test_can_store_designation_with_valid_data()
    {
        $data = ['title' => 'Teacher'];

        $response = $this->post(route('designation-store'), $data);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_designations', ['title' => 'Teacher']);
    }

    public function test_fails_to_store_designation_without_required_title()
    {
        $data = ['title' => null];

        $response = $this->post(route('designation-store'), $data);

        $response->assertSessionHasErrors('title');
    }

    public function test_shows_a_designation_by_id()
    {
        $designation = SmDesignation::factory()->create();

        $response = $this->get(route('designation-edit', $designation->id));

        $response->assertStatus(200);
        $response->assertViewHas('designation');
    }

    public function test_updates_designation_with_valid_data()
    {
        $designation = SmDesignation::factory()->create(['title' => 'Old Title']);

        $data = ['title' => 'New Title', 'id' => $designation->id];

        $response = $this->put(route('designation-update', $designation->id), $data);

        $response->assertRedirect('designation');
        $this->assertDatabaseHas('sm_designations', ['title' => 'New Title']);
    }

    public function test_fails_to_update_without_title()
    {
        $designation = SmDesignation::factory()->create(['title' => 'Old Title']);

        $data = ['title' => null, 'id' => $designation->id];

        $response = $this->put(route('designation-update', $designation->id), $data);

        $response->assertSessionHasErrors('title');
        $this->assertDatabaseHas('sm_designations', ['title' => 'Old Title']);
    }
}
