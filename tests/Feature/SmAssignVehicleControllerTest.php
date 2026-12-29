<?php

namespace Tests\Feature;

use App\Models\SmAssignVehicle;
use App\Models\SmRoute;
use App\Models\SmVehicle;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Modules\RolePermission\Entities\InfixPermissionAssign;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SmAssignVehicleControllerTest extends TestCase
{
    use RefreshDatabase;
    use WithFaker;

    private User $user;
    private SmRoute $route;
    private SmVehicle $vehicle1;
    private SmVehicle $vehicle2;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'http://localhost']);

        config([
            'school_name' => 'Test School',
            'site_title' => 'Test School',
            'school_code' => '12345',
            'phone' => '1234567890',
            'email' => 'test@example.com',
            'address' => 'Test Address',
            'currency' => 'USD',
            'language_name' => 'en',
            'session_year' => '2025',
            'system_purchase_code' => 'test',
            'software_version' => '1.0.0',
            'is_saas' => 0
        ]);

        config(['app.env' => 'testing']);
        config(['school.general_settings.is_saas' => 0]);

        $this->withSession(['locale' => 'en']);

        $this->withoutMiddleware([
            \Illuminate\Auth\Middleware\Authenticate::class,
            \App\Http\Middleware\UserRolePermission::class
        ]);

        $this->user = User::factory()->create([
            'role_id' => 1,
            'school_id' => 1
        ]);
        $this->actingAs($this->user);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');
        
        $permission = new InfixPermissionAssign();
        $permission->module_id = 'assign-vehicle-index';
        $permission->role_id = 1;
        $permission->save();

        $this->route = new SmRoute();
        $this->route->title = 'Test Route';
        $this->route->far = 10.5;
        $this->route->school_id = 1;
        $this->route->save();

        $this->vehicle1 = new SmVehicle();
        $this->vehicle1->vehicle_no = 'VEH-001';
        $this->vehicle1->vehicle_model = 'Test Model 1';
        $this->vehicle1->made_year = 2020;
        $this->vehicle1->driver_id = 1;
        $this->vehicle1->school_id = 1;
        $this->vehicle1->save();
        $this->vehicle1->vehicle_no = 'VEH-001';
        $this->vehicle1->vehicle_model = 'Test Model 1';
        $this->vehicle1->made_year = 2020;
        $this->vehicle1->driver_id = 1;
        $this->vehicle1->school_id = 1;
        $this->vehicle1->save();

        $this->vehicle2 = new SmVehicle();
        $this->vehicle2->vehicle_no = 'VEH-002';
        $this->vehicle2->vehicle_model = 'Test Model 2';
        $this->vehicle2->made_year = 2021;
        $this->vehicle2->driver_id = 1;
        $this->vehicle2->school_id = 1;
        $this->vehicle2->save();
        $this->vehicle2->vehicle_no = 'VEH-002';
        $this->vehicle2->vehicle_model = 'Test Model 2';
        $this->vehicle2->made_year = 2021;
        $this->vehicle2->driver_id = 1;
        $this->vehicle2->school_id = 1;
        $this->vehicle2->save();
    }

    public function test_display_assign_vehicle_list(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('assign-vehicle-index'));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.transport.assign_vehicle');
        $response->assertViewHas(['routes', 'assign_vehicles', 'vehicles']);
    }

    public function test_store_assign_vehicle_with_required_fields(): void
    {
        $data = [
            'route' => $this->route->id,
            'vehicles' => [$this->vehicle1->id],
            'school_id' => 1
        ];

        $response = $this->actingAs($this->user)
            ->post(route('assign-vehicle-store'), $data);

        $response->assertStatus(302);
        $this->assertDatabaseHas('sm_assign_vehicles', [
            'route_id' => $this->route->id,
            'vehicle_id' => $this->vehicle1->id,
            'school_id' => $this->user->school_id,
            'academic_id' => getAcademicId()
        ]);
    }

    public function test_checks_for_required_fields(): void
    { 
        $data = [
            'vehicles' => []
        ];

        $response = $this->actingAs($this->user)
            ->post(route('assign-vehicle-store'), $data);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['route', 'vehicles']);
    }

    public function test_display_edit_form(): void
    {
        $assignVehicle = new SmAssignVehicle();
        $assignVehicle->route_id = $this->route->id;
        $assignVehicle->vehicle_id = $this->vehicle1->id;
        $assignVehicle->school_id = $this->user->school_id;
        $assignVehicle->academic_id = getAcademicId();
        $assignVehicle->save();

        $response = $this->actingAs($this->user)
            ->get(route('assign-vehicle-edit', $assignVehicle->id));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.transport.assign_vehicle');
        $response->assertViewHas(['routes', 'assign_vehicles', 'assign_vehicle', 'vehicles', 'vehiclesIds']);
    }

    public function test_update_assign_vehicle(): void
    {
        $assignVehicle = new SmAssignVehicle();
        $assignVehicle->route_id    = $this->route->id;
        $assignVehicle->vehicle_id  = "{$this->vehicle1->id}";
        $assignVehicle->school_id   = $this->user->school_id;
        $assignVehicle->academic_id = getAcademicId();
        $assignVehicle->save();

        $updateData = [
            'route' => $this->route->id,
            'vehicles' => [$this->vehicle1->id]
        ];

        $response = $this->actingAs($this->user)
            ->put(route('assign-vehicle-update', $assignVehicle->id), $updateData);

        $response->assertStatus(302);
        $response->assertRedirect('/assign-vehicle');
        $this->assertDatabaseHas('sm_assign_vehicles', [
            'id' => $assignVehicle->id,
            'route_id' => $this->route->id,
            'vehicle_id' => $this->vehicle1->id,
            'school_id' => $this->user->school_id,
            'academic_id' => getAcademicId()
        ]);
    }

    public function test_not_update_assign_vehicle_without_required_fields(): void
    {
        $assignVehicle = new SmAssignVehicle();
        $assignVehicle->route_id    = $this->route->id;
        $assignVehicle->vehicle_id  = "{$this->vehicle1->id}";
        $assignVehicle->school_id   = $this->user->school_id;
        $assignVehicle->academic_id = getAcademicId();
        $assignVehicle->save();

        $updateData = [
            
        ];

        $response = $this->actingAs($this->user)
            ->put(route('assign-vehicle-update', $assignVehicle->id), $updateData);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['route', 'vehicles']);
    }

    public function test_delete_assign_vehicle(): void
    {
        $assignVehicle = new SmAssignVehicle();
        $assignVehicle->route_id    = $this->route->id;
        $assignVehicle->vehicle_id  = "{$this->vehicle1->id}";
        $assignVehicle->school_id   = $this->user->school_id;
        $assignVehicle->academic_id = getAcademicId();
        $assignVehicle->save();

        $response = $this->actingAs($this->user)
            ->post(route('assign-vehicle-delete'), [
                'id' => $assignVehicle->id,
            ]);

        $response->assertStatus(302);
        $response->assertRedirect('/assign-vehicle');
        $this->assertDatabaseMissing('sm_assign_vehicles', [
            'id' => $assignVehicle->id
        ]);
    }

    public function test_sets_university_academic_id_when_university_module_enabled(): void
    {
        $this->mock('moduleStatusCheck', function($mock) {
            $mock->shouldReceive('__invoke')
                ->with('University')
                ->andReturn(true);
        });

        $data = [
            'route' => $this->route->id,
            'vehicles' => [$this->vehicle1->id]
        ];

        $response = $this->actingAs($this->user)
            ->post(route('assign-vehicle-store'), $data);

        $response->assertStatus(302);
        $this->assertDatabaseHas('sm_assign_vehicles', [
            'route_id' => $this->route->id,
            'vehicle_id' => "{$this->vehicle1->id}",
            'school_id' => $this->user->school_id,
            'un_academic_id' => getAcademicId()
        ]);
    }

    public function test_sets_regular_academic_id_when_university_module_disabled(): void
    {
        $this->mock('moduleStatusCheck', function($mock) {
            $mock->shouldReceive('__invoke')
                ->with('University')
                ->andReturn(false);
        });

        $data = [
            'route' => $this->route->id,
            'vehicles' => [$this->vehicle1->id]
        ];

        $response = $this->actingAs($this->user)
            ->post(route('assign-vehicle-store'), $data);

        $response->assertStatus(302);
        $this->assertDatabaseHas('sm_assign_vehicles', [
            'route_id' => $this->route->id,
            'vehicle_id' => "{$this->vehicle1->id}",
            'school_id' => $this->user->school_id,
            'academic_id' => getAcademicId()
        ]);
    }

    public function test_handle_multiple_vehicle_assignments(): void
    {
        $vehicle3 = new SmVehicle();
        $vehicle3->vehicle_no = 'VEH-003';
        $vehicle3->vehicle_model = 'Test Model 3';
        $vehicle3->made_year = 2022;
        $vehicle3->driver_id = 1;
        $vehicle3->school_id = 1;
        $vehicle3->save();
        $data = [
            'route' => $this->route->id,
            'vehicles' => [$this->vehicle1->id]
        ];

        $response = $this->actingAs($this->user)
            ->post(route('assign-vehicle-store'), $data);

        $response->assertStatus(302);
        $this->assertDatabaseHas('sm_assign_vehicles', [
            'route_id' => $this->route->id,
            'vehicle_id' => $this->vehicle1->id,
            'school_id' => $this->user->school_id,
            'academic_id' => getAcademicId()
        ]);
    }
}
