<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\StudentAbsentNotification\Entities\AbsentNotificationTimeSetup;

class StudentAbsentNotificationControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $school_id = 1;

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

    public function test_index_shows_time_setup_list()
    {
        $notification_setup = new AbsentNotificationTimeSetup();
        $notification_setup->time_from = '08:00';
        $notification_setup->time_to = '09:00';
        $notification_setup->active_status = 1;
        $notification_setup->school_id = $this->school_id;
        $notification_setup->save();

        $response = $this->get(route('notification_time_setup'));
        $response->assertStatus(200);
        $response->assertViewIs('studentabsentnotification::index');
        $response->assertViewHas('setups');
    }

    public function test_store_requires_required_fields()
    {
        $response = $this->post(route('absent_time_setup'), []);
        $response->assertSessionHasErrors(['start_time', 'active_status']);
    }

    public function test_store_with_required_fields_creates_record()
    {
        $response = $this->post(route('absent_time_setup'), [
            'start_time' => '08:00',
            'end_time' => '09:00',
            'active_status' => 1,
        ]);
        $response->assertRedirect();
        $this->assertDatabaseHas('absent_notification_time_setups', [
            'time_from' => '08:00',
            'time_to' => '09:00',
            'active_status' => 1,
            'school_id' => $this->school_id,
        ]);
    }

    public function test_store_with_missing_end_time_is_graceful()
    {
        $response = $this->post(route('absent_time_setup'), [
            'start_time' => '08:00',
            'active_status' => 1,
        ]);
        $response->assertRedirect();
    }

    public function test_edit_shows_edit_page_with_data()
    {
        $setup = new AbsentNotificationTimeSetup();
        $setup->time_from = '08:00';
        $setup->time_to = '09:00';
        $setup->active_status = 1;
        $setup->school_id = $this->school_id;
        $setup->save();

        $response = $this->get(route('absent_time_edit', ['id' => $setup->id]));
        $response->assertStatus(200);
        $response->assertViewIs('studentabsentnotification::index');
        $response->assertViewHas('editData');
    }

    public function test_update_requires_required_fields()
    {
        $setup = new AbsentNotificationTimeSetup();
        $setup->time_from = '08:00';
        $setup->time_to = '09:00';
        $setup->active_status = 1;
        $setup->school_id = $this->school_id;
        $setup->save();

        $response = $this->post(route('absent_time_setup_update'), [
            'id' => $setup->id,
        ]);
        $response->assertSessionHasErrors(['start_time', 'active_status']);
    }

    public function test_update_with_required_fields_updates_record()
    {
        $setup = new AbsentNotificationTimeSetup();
        $setup->time_from = '08:00';
        $setup->time_to = '09:00';
        $setup->active_status = 1;
        $setup->school_id = $this->school_id;
        $setup->save();

        $response = $this->post(route('absent_time_setup_update'), [
            'id' => $setup->id,
            'start_time' => '08:30',
            'end_time' => '10:00',
            'active_status' => 0,
        ]);
        $response->assertRedirect('studentabsentnotification');
        $this->assertDatabaseHas('absent_notification_time_setups', [
            'id' => $setup->id,
            'time_from' => '08:30',
            'time_to' => '10:00',
            'active_status' => 0,
        ]);
    }

    public function test_update_with_missing_end_time_is_graceful()
    {
        $setup = new AbsentNotificationTimeSetup();
        $setup->time_from = '08:00';
        $setup->time_to = '09:00';
        $setup->active_status = 1;
        $setup->school_id = $this->school_id;
        $setup->save();
        
        $response = $this->post(route('absent_time_setup_update'), [
            'id' => $setup->id,
            'start_time' => '08:30',
            'active_status' => 1,
        ]);
        $response->assertRedirect();
    }

    public function test_delete_removes_record()
    {
        $setup = new AbsentNotificationTimeSetup();
        $setup->time_from = '08:00';
        $setup->time_to = '09:00';
        $setup->active_status = 1;
        $setup->school_id = $this->school_id;
        $setup->save();
        
        $response = $this->get(route('time_setup_delete', ['id' => $setup->id]));
        $response->assertRedirect('studentabsentnotification');
        $this->assertDatabaseMissing('absent_notification_time_setups', [
            'id' => $setup->id,
        ]);
    }
}
