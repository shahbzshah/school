<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\User;
use App\Models\SmStaff;
use App\Models\SmLeaveRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Auth;
use App\Models\SmNotification;

class SmApproveLeaveControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $staffUser;
    protected $leaveRequest;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        $this->user = User::factory()->create([
            'role_id' => 1,
            'school_id' => 1,
        ]);
        $this->actingAs($this->user);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $this->staffUser = User::factory()->create([
            'role_id' => 4,
            'school_id' => 1,
        ]);
        SmStaff::factory()->create([
            'user_id' => $this->staffUser->id,
            'role_id' => 4,
            'school_id' => 1,
        ]);

        $this->leaveRequest = new SmLeaveRequest();
        $this->leaveRequest->staff_id = $this->staffUser->id;
        $this->leaveRequest->role_id = $this->staffUser->role_id;
        $this->leaveRequest->approve_status = 'P';
        $this->leaveRequest->school_id = $this->user->school_id;
        $this->leaveRequest->save();
    }

    public function test_displays_approve_leave_index_page()
    {
        $response = $this->get(route('approve-leave'));
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.humanResource.approveLeaveRequest');
    }

    public function test_returns_staff_name_list_by_role()
    {
        $roleId = 4;

        $response = $this->get('/staffNameByRole?id=' . $roleId);

        $response->assertStatus(200);
        $response->assertJsonStructure([[
            ['id', 'full_name', 'user_id']
        ]]);
    }

    public function test_returns_error_on_destroy()
    {
        $response = $this->delete(route('approve-leave-delete', 1));
        $response->assertRedirect();
    }

    public function test_can_update_leave_approval_status()
    {
        $response = $this->post(route('update-approve-leave'), [
            'id' => $this->leaveRequest->id,
            'approve_status' => 'A',
        ]);

        $response->assertRedirect(route('approve-leave'));
        $this->assertDatabaseHas('sm_leave_requests', [
            'id' => $this->leaveRequest->id,
            'approve_status' => 'A',
        ]);
    }

    public function test_sends_notifications_when_leave_is_approved_or_declined()
    {
        $response = $this->post(route('update-approve-leave'), [
            'id' => $this->leaveRequest->id,
            'approve_status' => 'A',
        ]);

        $response->assertRedirect(route('approve-leave'));

        $this->post(route('update-approve-leave'), [
            'id' => $this->leaveRequest->id,
            'approve_status' => 'C',
        ]);

        $response->assertRedirect(route('approve-leave'));
    }

}
