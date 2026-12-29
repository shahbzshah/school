<?php

namespace Tests\Feature;

use App\Models\SmStaff;
use App\Models\SmVehicle;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Session;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SmVehicleControllerTest extends TestCase
{
    use RefreshDatabase;
    use WithFaker;

    private $user;
    private $driver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'school_id' => 1,
            'role_id' => 1
        ]);

        $this->driver = SmStaff::factory()->create([
            'role_id' => 9,
            'school_id' => 1
        ]);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');
    }

    public function test_display_vehicle_list()
    {
        $response = $this->actingAs($this->user)
            ->get(route('vehicle-index'));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.transport.vehicle');
        $response->assertViewHas(['assign_vehicles', 'drivers']);
    }

    public function test_store_new_vehicle()
    {
        $vehicleData = [
            'vehicle_number' => 'VEH-001',
            'vehicle_model' => 'Toyota Hiace',
            'year_made' => 2020,
            'driver_id' => $this->driver->id,
            'note' => 'Test vehicle note'
        ];

        $response = $this->actingAs($this->user)
            ->post(route('vehicle-store'), $vehicleData);

        $response->assertStatus(302);
        $this->assertDatabaseHas('sm_vehicles', [
            'vehicle_no' => 'VEH-001',
            'vehicle_model' => 'Toyota Hiace',
            'made_year' => 2020,
            'driver_id' => $this->driver->id,
            'note' => 'Test vehicle note',
            'school_id' => $this->user->school_id
        ]);
    }

    public function test_display_edit_form()
    {
        $vehicle = SmVehicle::factory()->create([
            'school_id' => $this->user->school_id
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('vehicle-edit', $vehicle->id));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.transport.vehicle');
        $response->assertViewHas(['assign_vehicle', 'assign_vehicles', 'drivers']);
    }

    public function test_update_vehicle()
    {
        $vehicle = SmVehicle::factory()->create([
            'school_id' => $this->user->school_id
        ]);

        $updateData = [
            'id' => $vehicle->id,
            'vehicle_number' => 'VEH-002',
            'vehicle_model' => 'Updated Model',
            'year_made' => 2021,
            'driver_id' => $this->driver->id,
            'note' => 'Updated note'
        ];

        $response = $this->actingAs($this->user)
            ->put(route('vehicle-update', $vehicle->id), $updateData);

        $response->assertStatus(302);
        $response->assertRedirect('vehicle');
        $this->assertDatabaseHas('sm_vehicles', [
            'id' => $vehicle->id,
            'vehicle_no' => 'VEH-002',
            'vehicle_model' => 'Updated Model',
            'made_year' => 2021,
            'driver_id' => $this->driver->id,
            'note' => 'Updated note'
        ]);
    }

    public function test_delete_vehicle()
    {
        $vehicle = SmVehicle::factory()->create([
            'school_id' => $this->user->school_id
        ]);

        $response = $this->actingAs($this->user)
            ->delete(route('vehicle-delete', $vehicle->id));

        $response->assertStatus(302);
        $this->assertDatabaseMissing('sm_vehicles', [
            'id' => $vehicle->id
        ]);
    }


    public function test_validates_required_fields_when_storing()
    {
        $vehicleData = [
            'vehicle_number' => '',
            'vehicle_model' => '',
            'year_made' => '',
            'driver_id' => '',
            'note' => ''
        ];

        $response = $this->actingAs($this->user)
            ->post(route('vehicle-store'), $vehicleData);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['vehicle_number', 'vehicle_model', 'driver_id']);
    }

    public function test_validates_required_fields_when_updating()
    {
        $vehicle = SmVehicle::factory()->create([
            'school_id' => $this->user->school_id
        ]);

        $updateData = [
            'id' => $vehicle->id,
        ];

        $response = $this->actingAs($this->user)
            ->put(route('vehicle-update', $vehicle->id), $updateData);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['vehicle_number', 'vehicle_model', 'driver_id']);
    }
}