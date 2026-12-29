<?php

namespace Tests\Feature;

use App\User;
use App\Models\SmLeaveDefine;
use App\Models\SmLeaveType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class SmLeaveDefineControllerTest extends TestCase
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

    public function test_displays_index_page_with_required_data()
    {
        SmLeaveType::factory()->create(['active_status' => 1]);

        $response = $this->get(route('leave-define'));
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.humanResource.leave_define');
        $response->assertViewHasAll(['leave_types', 'roles', 'classes']);
    }

    public function test_can_store_leave_define_with_valid_data()
    {
        $leaveType = SmLeaveType::factory()->create(['active_status' => 1]);

        $data = [
            'member_type' => 4,
            'leave_type' => $leaveType->id,
            'days' => 10,
            'staff' => 1
        ];

        $response = $this->post(route('leave-define-store'), $data);
        $response->assertStatus(302);
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_leave_defines', [
            'type_id' => $leaveType->id,
            'days' => 10,
            'school_id' => 1
        ]);
    }

    public function test_fails_to_store_leave_define_without_required_fields()
    {
        $response = $this->post(route('leave-define-store'), []); // missing all
        $response->assertSessionHasErrors(['member_type', 'leave_type', 'days']);
    }

    public function test_can_update_leave_define_with_valid_data()
    {
        $define = new SmLeaveDefine();
        $define->school_id = $this->school_id;
        $define->save();

        $newType = SmLeaveType::factory()->create();

        $data = [
            'id' => $define->id,
            'leave_type' => $newType->id,
            'days' => 15,
        ];

        $response = $this->put(route('leave-define-update', $define->id), $data);
        $response->assertRedirect();
    }

    public function test_fails_to_update_leave_define_without_required_fields()
    {
        $define = new SmLeaveDefine();
        $define->school_id = $this->school_id;
        $define->save();

        $response = $this->put(route('leave-define-update', $define->id), ['id' => $define->id]);
        $response->assertSessionHasErrors(['leave_type', 'days']);
    }

    public function test_can_delete_leave_define_with_valid_id()
    {
        $define = new SmLeaveDefine();
        $define->school_id = $this->school_id;
        $define->save();

        $response = $this->delete(route('leave-define-delete'), ['id' => $define->id]);

        $response->assertStatus(302);
        $this->assertDatabaseMissing('sm_leave_defines', ['id' => $define->id]);
    }

    public function test_fails_to_delete_leave_define_without_id()
    {
        $response = $this->delete(route('leave-define-delete'), []);
        $response->assertSessionHasErrors(['id']);
    }

    public function test_can_increment_leave_days_using_updateLeave()
    {
        $define = new SmLeaveDefine();
        $define->days = 5;
        $define->school_id = $this->school_id;
        $define->save();

        $data = ['id' => $define->id, 'days' => 3];
        $response = $this->post(route('leave-define-updateLeave'), $data);
        $response->assertRedirect(route('leave-define'));

        $this->assertDatabaseHas('sm_leave_defines', [
            'id' => $define->id,
            'days' => 8
        ]);
    }

    public function test_fails_to_increment_leave_days_without_required_fields()
    {
        $response = $this->post(route('leave-define-updateLeave'), []);
        $response->assertSessionHasErrors(['id', 'days']);
    }
}
