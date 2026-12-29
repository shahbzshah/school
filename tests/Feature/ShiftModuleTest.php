<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\Shift;

class ShiftModuleTest extends TestCase
{
    use RefreshDatabase;
    
    public function test_list_shift()
    {
        $user = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        $this->actingAs($user);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        $shift = new Shift();
        $shift->name          = '1st Shift';
        $shift->start_time    = '12:30';
        $shift->end_time      = '2:30';
        $shift->school_id     = 1;
        $shift->academic_id   = 1;
        $shift->active_status = 1;
        $shift->save();
        $response = $this->get('/shifts');
        $response->assertStatus(200);
        $response->assertSee('1st Shift');
    }

    public function test_store_shift()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');
        
        $user = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);
        $postData = [
            'name'          => '2nd Shift',
            'start_time'    => '6:00 PM',
            'end_time'      => '6:55 PM',
            'school_id'     => $user->school_id,
            'academic_id'   => 1,
            'active_status' => 1,
        ];
        $response = $this->post(route('shift.store'), $postData);
        $response->assertRedirect();
        $this->assertDatabaseHas('shifts', $postData);
    }

    public function test_delete_shift()
    {
        $user = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        
        $shift = new Shift();
        $shift->name          = '4th Shift';
        $shift->start_time    = '12:30';
        $shift->end_time      = '2:30';
        $shift->school_id     = 1;
        $shift->academic_id   = 1;
        $shift->active_status = 1;
        $shift->save();

        $response = $this->post(route('shift.delete'), [
            'id' => $shift->id,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseMissing('shifts', [
            'id' => $shift->id,
        ]);
    }

    public function test_edit_shift()
    {
        $user = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $shift = new Shift();
        $shift->name          = '2nd Shift';
        $shift->start_time    = '6:00 PM';
        $shift->end_time      = '6:55 PM';
        $shift->school_id     = $user->school_id;
        $shift->academic_id   = 1;
        $shift->active_status = 1;
        $shift->save();

        $response = $this->get(route('shift.edit', $shift->id));

        $response->assertStatus(200);
        $response->assertSee('2nd Shift');
    }

    public function test_update_shift()
    {
        $user = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $shift = new Shift();
        $shift->name          = '3rd Shift';
        $shift->start_time    = '6:00 PM';
        $shift->end_time      = '6:55 PM';
        $shift->school_id     = $user->school_id;
        $shift->academic_id   = 1;
        $shift->active_status = 1;
        $shift->save();

        $response = $this->post(route('shift.update'), [
            'id'   => $shift->id,
            'name' => '3rd Shift',
            'start_time'   => '6:00 PM',
            'end_time' => '6:55 PM',
        ]);
        $response->assertRedirect('/shifts');
        $this->assertDatabaseHas('shifts', [
            'id'   => $shift->id,
            'name' => '3rd Shift',
        ]);
    }

}
