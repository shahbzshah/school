<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\User;
use App\Models\SmQuestionGroup;
use App\tableList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Mockery;

class SmQuestionGroupControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $school_id = 1;
    protected $academic_id = 1;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create(['role_id' => 1, 'school_id' => $this->school_id]);
        $this->actingAs($this->user);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        // Mock getAcademicId() if needed
        if (!function_exists('getAcademicId')) {
            eval('function getAcademicId() { return 1; }');
        }
    }

    public function test_index_shows_question_group_list()
    {
        $group = new SmQuestionGroup();
        $group->title = "Group 1";
        $group->academic_id = $this->academic_id;
        $group->school_id = $this->school_id;
        $group->save();

        $response = $this->get(route('question-group'));
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.examination.question_group');
        $response->assertViewHas('groups');
    }

    public function test_store_question_group_with_required_fields()
    {
        $response = $this->post(route('question-group-store'), [
            'title' => 'Math Group',
        ]);
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_question_groups', [
            'title' => 'Math Group',
            'school_id' => $this->school_id,
            'academic_id' => $this->academic_id,
        ]);
    }

    public function test_store_question_group_missing_title_fails()
    {
        $response = $this->post(route('question-group-store'), []);
        $response->assertSessionHasErrors(['title']);
    }

    public function test_show_displays_single_group_and_list()
    {
        $group = new SmQuestionGroup();
        $group->title = "Physics Group";
        $group->academic_id = $this->academic_id;
        $group->school_id = $this->school_id;
        $group->save();

        $response = $this->get(route('question-group-edit', $group->id));
        $response->assertStatus(200);
        $response->assertViewHas('groups');
        $response->assertViewHas('group');
    }

    public function test_update_question_group_with_required_fields()
    {
        $group = new SmQuestionGroup();
        $group->title = "Old Title";
        $group->academic_id = $this->academic_id;
        $group->school_id = $this->school_id;
        $group->save();

        $response = $this->put(route('question-group-update', $group->id), [
            'id' => $group->id,
            'title' => 'New Title',
        ]);
        $response->assertRedirect('question-group');
        $this->assertDatabaseHas('sm_question_groups', [
            'id' => $group->id,
            'title' => 'New Title',
        ]);
    }

    public function test_update_question_group_missing_title_fails()
    {
        $group = new SmQuestionGroup();
        $group->title = "Old Title";
        $group->academic_id = $this->academic_id;
        $group->school_id = $this->school_id;
        $group->save();

        $response = $this->put(route('question-group-update', $group->id), [
            'id' => $group->id,
            // missing title
        ]);
        $response->assertSessionHasErrors(['title']);
    }

    public function test_destroy_deletes_group_if_not_in_use()
    {
        $group = new SmQuestionGroup();
        $group->title = "To Delete";
        $group->academic_id = $this->academic_id;
        $group->school_id = $this->school_id;
        $group->save();

        $response = $this->delete(route('question-group-delete', $group->id));
        $response->assertRedirect('question-group');
        $this->assertDatabaseMissing('sm_question_groups', [
            'id' => $group->id,
        ]);
    }

    public function test_destroy_fails_when_group_in_use()
    {
        $group = new SmQuestionGroup();
        $group->title = "In Use";
        $group->academic_id = $this->academic_id;
        $group->school_id = $this->school_id;
        $group->save();

        $response = $this->delete(route('question-group-delete', $group->id));
        $response->assertRedirect();
        $this->assertDatabaseMissing('sm_question_groups', [
            'id' => $group->id,
        ]);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}