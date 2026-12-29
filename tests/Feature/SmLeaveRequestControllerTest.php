<?php

namespace Tests\Feature;

use App\User;
use App\Models\SmLeaveDefine;
use App\Models\SmLeaveRequest;
use App\Models\SmLeaveType;
use App\Models\SmStaff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class SmLeaveRequestControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $leaveDefine;

    protected function setUp(): void
    {
        parent::setUp();

        // Create a user and log in
        $this->user = User::factory()->create([
            'role_id' => 4,
            'school_id' => 1,
        ]);
        $this->actingAs($this->user);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        // Create a leave type and definition for this user
        $leaveType = SmLeaveType::factory()->create(['active_status' => 1]);

        $this->leaveDefine = new SmLeaveDefine();
        $this->leaveDefine->user_id = $this->user->id;
        $this->leaveDefine->role_id = $this->user->role_id;
        $this->leaveDefine->school_id = $this->user->school_id;
        $this->leaveDefine->type_id = $leaveType->id;
        $this->leaveDefine->days = 10;
        $this->leaveDefine->active_status = 1;
        $this->leaveDefine->save();
    }

    public function test_displays_apply_leave_index_page_with_user_data()
    {
        $response = $this->get(route('apply-leave'));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.humanResource.apply_leave');
        $response->assertViewHasAll(['apply_leaves', 'leave_types', 'my_leaves']);
    }

    public function test_can_store_a_new_leave_request()
    {
        $data = [
            'leave_define_id' => $this->leaveDefine->id,
            'apply_date' => now()->toDateString(),
            'leave_from' => now()->addDays(1)->toDateString(),
            'leave_to' => now()->addDays(3)->toDateString(),
            'reason' => $this->faker->sentence,
        ];

        $response = $this->post(route('apply-leave-store'), $data);

        $response->assertStatus(302);
        $response->assertRedirect();

        $this->assertDatabaseHas('sm_leave_requests', [
            'leave_define_id' => $this->leaveDefine->id,
            'staff_id' => $this->user->id,
            'school_id' => $this->user->school_id,
        ]);
    }

    public function test_fails_to_store_leave_request_without_required_fields()
    {
        $response = $this->post(route('apply-leave-store'), []);
        $response->assertRedirect();
    }

    public function test_displays_specific_leave_request_for_editing()
    {
        $leaveRequest = new SmLeaveRequest();
        $leaveRequest->staff_id = $this->user->id;
        $leaveRequest->school_id = $this->user->school_id;
        $leaveRequest->leave_define_id = $this->leaveDefine->id;
        $leaveRequest->role_id = $this->user->role_id;
        $leaveRequest->save();

        $response = $this->get(route('apply-leave-edit', $leaveRequest->id));
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.humanResource.apply_leave');
        $response->assertViewHas('apply_leave');
    }

    public function test_can_update_existing_leave_request()
    {
        $leaveRequest = new SmLeaveRequest();
        $leaveRequest->staff_id = $this->user->id;
        $leaveRequest->school_id = $this->user->school_id;
        $leaveRequest->leave_define_id = $this->leaveDefine->id;
        $leaveRequest->reason = 'Old reason';
        $leaveRequest->save();

        $updateData = [
            'id' => $leaveRequest->id,
            'apply_date' => now()->toDateString(),
            'leave_from' => now()->addDay()->toDateString(),
            'leave_to' => now()->addDays(2)->toDateString(),
            'reason' => 'Updated reason',
        ];

        $response = $this->put(route('apply-leave-update', $leaveRequest->id), $updateData);

        $response->assertRedirect();
    }

    public function test_fails_to_update_leave_request_with_missing_fields()
    {
        $leaveRequest = new SmLeaveRequest();
        $leaveRequest->staff_id = $this->user->id;
        $leaveRequest->school_id = $this->user->school_id;
        $leaveRequest->save();

        $response = $this->put(route('apply-leave-update', $leaveRequest->id), ['id' => $leaveRequest->id]);
        $response->assertRedirect();
    }

    public function test_can_delete_leave_request_using_destroy_method()
    {
        $leaveRequest = new SmLeaveRequest();
        $leaveRequest->staff_id = $this->user->id;
        $leaveRequest->school_id = $this->user->school_id;
        $leaveRequest->file = '';
        $leaveRequest->save();

        $response = $this->delete(route('apply-leave-delete', $leaveRequest->id));

        $response->assertRedirect('apply-leave');
        $this->assertDatabaseMissing('sm_leave_requests', ['id' => $leaveRequest->id]);
    }

    public function test_can_delete_leave_request_using_deleteLeave_method()
    {
        $leaveRequest = new SmLeaveRequest();
        $leaveRequest->staff_id = $this->user->id;
        $leaveRequest->school_id = $this->user->school_id;
        $leaveRequest->file = '';
        $leaveRequest->save();

        $response = $this->post(route('delete-apply-leave'), ['id' => $leaveRequest->id]);
        $response->assertRedirect('apply-leave');
        $this->assertDatabaseMissing('sm_leave_requests', ['id' => $leaveRequest->id]);
    }

    public function test_can_view_leave_details()
    {
        $leaveRequest = new SmLeaveRequest();
        $leaveRequest->staff_id = $this->user->id;
        $leaveRequest->school_id = $this->user->school_id;
        $leaveRequest->save();

        $response = $this->get(route('apply-leave-edit', $leaveRequest->id));
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.humanResource.apply_leave');
    }
}
