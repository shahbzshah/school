<?php

namespace Tests\Feature;

use App\User;
use App\Models\SmLeaveType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class SmLeaveTypeControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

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

    public function test_can_display_all_leave_types()
    {
        SmLeaveType::factory()->count(3)->create();

        $response = $this->get(route('leave-type'));
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.humanResource.leave_type');
        $response->assertViewHas('leave_types');
    }

    public function test_can_store_leave_type_with_valid_data()
    {
        $data = [
            'type' => 'Casual Leave'
        ];

        $response = $this->post(route('leave-type-store'), $data);
        $response->assertStatus(302);
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_leave_types', ['type' => 'Casual Leave']);
    }

    public function test_fails_to_store_leave_type_without_required_field()
    {
        $response = $this->post(route('leave-type-store'), []); // missing 'type'
        $response->assertSessionHasErrors(['type']);
    }

    public function test_can_show_specific_leave_type()
    {
        $leaveType = SmLeaveType::factory()->create(['school_id' => 1]);
        $response = $this->get(route('leave-type-edit', $leaveType->id));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.humanResource.leave_type');
        $response->assertViewHas('leave_type');
    }

    public function test_can_update_leave_type_with_valid_data()
    {
        $leaveType = SmLeaveType::factory()->create(['school_id' => 1]);

        $data = [
            'id' => $leaveType->id,
            'type' => 'Sick Leave',
            'total_days' => 10
        ];

        $response = $this->put(route('leave-type-update', $leaveType->id), $data);
        $response->assertRedirect(route('leave-type'));
        $this->assertDatabaseHas('sm_leave_types', [
            'id' => $leaveType->id,
            'type' => 'Sick Leave',
            'total_days' => 10
        ]);
    }

    public function test_fails_to_update_leave_type_without_required_fields()
    {
        $leaveType = SmLeaveType::factory()->create(['school_id' => 1]);

        $data = [
            'id' => $leaveType->id,
            // missing type and total_days
        ];

        $response = $this->put(route('leave-type-update', $leaveType->id), $data);
        $response->assertSessionHasErrors();
    }

    public function test_can_delete_leave_type_successfully()
    {
        $leaveType = SmLeaveType::factory()->create(['school_id' => 1]);

        $response = $this->delete(route('leave-type-delete', $leaveType->id));
        $response->assertStatus(302);
        $this->assertDatabaseMissing('sm_leave_types', ['id' => $leaveType->id]);
    }
}
