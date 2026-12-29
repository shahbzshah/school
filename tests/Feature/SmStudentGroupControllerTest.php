<?php

namespace Tests\Feature;

use App\Models\SmStudentGroup;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class SmStudentGroupControllerTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_index_returns_web_view_with_student_groups()
    {
        SmStudentGroup::factory()->count(3)->create(['school_id' => $this->user->school_id]);
        $response = $this->get(route('student_group'));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.studentInformation.student_group');
        $response->assertViewHas('student_groups');
    }

    public function test_store_creates_student_group_with_required_field()
    {
        $response = $this->post(route('student_group_store'), [
            'group' => 'Group A'
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_student_groups', ['group' => 'Group A']);
    }

    public function test_store_fails_when_required_field_missing()
    {
        $response = $this->post(route('student_group_store'), [
            'group' => ''
        ]);

        $response->assertSessionHasErrors('group');
        $this->assertDatabaseCount('sm_student_groups', 0);
    }

    public function test_store_fails_when_no_data_provided()
    {
        $response = $this->post(route('student_group_store'), []);

        $response->assertSessionHasErrors('group');
        $this->assertDatabaseCount('sm_student_groups', 0);
    }

    public function test_edit_renders_view_with_existing_group()
    {
        $group = SmStudentGroup::factory()->create(['school_id' => $this->user->school_id]);
        $response = $this->get(route('student_group_edit', $group->id));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.studentInformation.student_group');
        $response->assertViewHas('student_group', $group);
        $response->assertViewHas('student_groups');
    }

    public function test_edit_with_invalid_id_returns_view_with_null()
    {
        $response = $this->get(route('student_group_edit', 99999));
        $response->assertStatus(200);
        $response->assertViewHas('student_group', null);
    }

    public function test_update_updates_group_with_valid_data()
    {
        $group = SmStudentGroup::factory()->create(['group' => 'Old Group']);
        $response = $this->post(route('student_group_update', $group->id), [
            'id' => $group->id,
            'group' => 'New Group'
        ]);

        $response->assertRedirect(route('student_group'));
        $this->assertDatabaseHas('sm_student_groups', [
            'id' => $group->id,
            'group' => 'New Group'
        ]);
    }

    public function test_update_fails_when_required_field_missing()
    {
        $group = SmStudentGroup::factory()->create(['group' => 'Old Group']);
        $response = $this->post(route('student_group_update', $group->id), [
            'id' => $group->id,
            'group' => ''
        ]);

        $response->assertSessionHasErrors('group');
        $this->assertDatabaseHas('sm_student_groups', [
            'id' => $group->id,
            'group' => 'Old Group'
        ]);
    }

    public function test_update_fails_when_id_missing()
    {
        $group = SmStudentGroup::factory()->create(['group' => 'Old Group']);
        $response = $this->post(route('student_group_update', $group->id), [
            'group' => 'New Group'
        ]);

        $this->assertDatabaseHas('sm_student_groups', [
            'id' => $group->id,
            'group' => 'Old Group'
        ]);
    }

    public function test_update_with_invalid_id_does_not_update_anything()
    {
        $group = SmStudentGroup::factory()->create(['group' => 'Old Group']);
        $response = $this->post(route('student_group_update', 99999), [
            'id' => 99999,
            'group' => 'Really New Group'
        ]);

        $this->assertDatabaseHas('sm_student_groups', [
            'id' => $group->id,
            'group' => 'Old Group'
        ]);
    }

    public function test_delete_removes_group_if_not_used_elsewhere()
    {
        $group = SmStudentGroup::factory()->create();
        $this->mock(\App\tableList::class, function ($mock) {
            $mock->shouldReceive('getTableList')->andReturn(false);
        });

        $response = $this->get(route('student_group_delete', $group->id));

        $response->assertRedirect();
        $this->assertDatabaseMissing('sm_student_groups', [
            'id' => $group->id
        ]);
    }

    public function test_delete_with_invalid_id_does_nothing()
    {
        $this->mock(\App\tableList::class, function ($mock) {
            $mock->shouldReceive('getTableList')->andReturn(false);
        });

        $response = $this->get(route('student_group_delete', 99999));
        $response->assertRedirect();
        $this->assertDatabaseMissing('sm_student_groups', ['id' => 99999]);
    }
}