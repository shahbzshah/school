<?php

namespace Tests\Feature;

use App\Models\SmRoute;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SmRouteControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Create and authenticate a user for requests
        /** @var \App\User $user */
        $user = User::factory()->create();
        $this->actingAs($user);
        app()->setLocale('en');

        // Disable middleware that enforces permissions and localization in tests
        $this->withoutMiddleware([
            \App\Http\Middleware\UserRolePermission::class,
            \App\Http\Middleware\Localization::class,
        ]);
    }

    public function test_index_displays_routes()
    {
        SmRoute::factory()->count(2)->create();

        $response = $this->get(route('transport-route-index'));

        $response->assertStatus(200);
        $response->assertViewHas('routes');
    }

    public function test_store_validation_fails_when_required_fields_missing()
    {
        $response = $this->post(route('transport-route-store'), []);

        $response->assertSessionHasErrors(['title', 'far']);
    }

    public function test_store_creates_route_when_data_is_valid()
    {
        $payload = [
            'title' => 'Route A',
            'far' => 12.5,
        ];

        $response = $this->post(route('transport-route-store'), $payload);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_routes', ['title' => 'Route A']);
    }

    public function test_show_displays_route_and_routes_list()
    {
        $route = SmRoute::factory()->create();

        $response = $this->get(route('transport-route-edit', ['id' => $route->id]));

        $response->assertStatus(200);
        $response->assertViewHas('route');
        $response->assertViewHas('routes');
    }

    public function test_update_validation_fails_when_missing()
    {
        $route = SmRoute::factory()->create();

        $response = $this->put(route('transport-route-update', ['id' => $route->id]), [
            'id' => $route->id,
        ]);

        $response->assertSessionHasErrors(['title', 'far']);
    }

    public function test_update_succeeds_with_valid_data()
    {
        $route = SmRoute::factory()->create(['title' => 'Old Title', 'far' => 1]);

        $payload = [
            'id' => $route->id,
            'title' => 'New Title',
            'far' => 99.9,
        ];

        $response = $this->put(route('transport-route-update', ['id' => $route->id]), $payload);

        $response->assertRedirect(route('transport-route-index'));
        $this->assertDatabaseHas('sm_routes', ['id' => $route->id, 'title' => 'New Title']);
    }

    public function test_destroy_deletes_route_when_no_dependencies()
    {
        $route = SmRoute::factory()->create();
        $response = $this->delete(route('transport-route-delete', ['id' => $route->id]));

        $response->assertRedirect();
        $this->assertDatabaseMissing('sm_routes', ['id' => $route->id]);
    }
}
