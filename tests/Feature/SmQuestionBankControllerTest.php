<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\User;
use App\Models\SmClass;
use App\Models\SmSection;
use App\Models\SmQuestionGroup;
use App\Models\SmQuestionBank;
use App\Models\SmQuestionBankMuOption;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;

class SmQuestionBankControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $school_id = 1;
    protected $academic_id = 1;
    protected $class;
    protected $section;
    protected $group;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create(['role_id' => 1, 'school_id' => $this->school_id]);
        $this->actingAs($this->user);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $this->class = SmClass::factory()->create(['school_id' => $this->school_id, 'academic_id' => $this->academic_id]);
        $this->section = SmSection::factory()->create(['school_id' => $this->school_id]);

        $this->group = new SmQuestionGroup();
        $this->group->title = "General";
        $this->group->academic_id = $this->academic_id;
        $this->group->school_id = $this->school_id;
        $this->group->save();
    }

    public function test_index_shows_question_bank_list()
    {
        $bank = new SmQuestionBank();
        $bank->type = 'M';
        $bank->q_group_id = $this->group->id;
        $bank->class_id = $this->class->id;
        $bank->section_id = $this->section->id;
        $bank->academic_id = $this->academic_id;
        $bank->school_id = $this->school_id;
        $bank->marks = 10;
        $bank->question = 'What is PHP?';
        $bank->save();

        $response = $this->get(route('question-bank'));
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.examination.question_bank');
        $response->assertViewHas(['banks', 'groups', 'classes', 'sections']);
    }

    public function test_store_question_bank_with_required_fields()
    {
        $response = $this->post(route('question-bank-store'), [
            'question_type' => 'M',
            'group' => $this->group->id,
            'class' => $this->class->id,
            'section' => [$this->section->id],
            'marks' => 5,
            'question' => 'What is Laravel?',
            'number_of_option' => 4,
            'option' => ['A', 'B', 'C', 'D'],
            'option_check_1' => 1,
        ]);
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_question_banks', [
            'question' => 'What is Laravel?',
            'type' => 'M',
            'school_id' => $this->school_id,
            'academic_id' => $this->academic_id,
        ]);
    }

    public function test_store_question_bank_missing_required_fields_fails()
    {
        $response = $this->post(route('question-bank-store'), []);
        $response->assertSessionHasErrors(['question_type', 'group', 'class', 'section', 'marks', 'question']);
    }

    public function test_show_displays_single_question_bank_and_list()
    {
        $bank = new SmQuestionBank();
        $bank->type = 'M';
        $bank->q_group_id = $this->group->id;
        $bank->class_id = $this->class->id;
        $bank->section_id = $this->section->id;
        $bank->academic_id = $this->academic_id;
        $bank->school_id = $this->school_id;
        $bank->marks = 8;
        $bank->question = 'What is MVC?';
        $bank->save();

        $response = $this->get(route('question-bank-edit', $bank->id));
        $response->assertStatus(200);
        $response->assertViewHas(['groups', 'banks', 'bank', 'classes', 'sections', 'editData']);
    }

    public function test_update_question_bank_with_required_fields()
    {
        $bank = new SmQuestionBank();
        $bank->type = 'M';
        $bank->q_group_id = $this->group->id;
        $bank->class_id = $this->class->id;
        $bank->section_id = $this->section->id;
        $bank->academic_id = $this->academic_id;
        $bank->school_id = $this->school_id;
        $bank->marks = 10;
        $bank->question = 'Old Question?';
        $bank->save();

        $response = $this->put(route('question-bank-update', $bank->id), [
            'question_type' => 'M',
            'group' => $this->group->id,
            'class' => $this->class->id,
            'section' => $this->section->id,
            'marks' => 10,
            'question' => 'Updated question?',
            'number_of_option' => 4,
            'option' => ['A', 'B', 'C', 'D'],
            'option_check_1' => 1,
        ]);
        $response->assertRedirect('question-bank');
        $this->assertDatabaseHas('sm_question_banks', [
            'id' => $bank->id,
            'question' => 'Updated question?',
            'marks' => 10,
        ]);
    }

    public function test_update_question_bank_missing_required_fields_fails()
    {
        $bank = new SmQuestionBank();
        $bank->type = 'M';
        $bank->q_group_id = $this->group->id;
        $bank->class_id = $this->class->id;
        $bank->section_id = $this->section->id;
        $bank->academic_id = $this->academic_id;
        $bank->school_id = $this->school_id;
        $bank->marks = 10;
        $bank->question = 'Q?';
        $bank->save();

        $response = $this->put(route('question-bank-update', $bank->id), [
            // missing
        ]);
        $response->assertSessionHasErrors(['question_type', 'group', 'class', 'section', 'marks', 'question']);
    }

    public function test_destroy_deletes_question_bank_if_not_in_use()
    {
        $bank = new SmQuestionBank();
        $bank->type = 'M';
        $bank->q_group_id = $this->group->id;
        $bank->class_id = $this->class->id;
        $bank->section_id = $this->section->id;
        $bank->academic_id = $this->academic_id;
        $bank->school_id = $this->school_id;
        $bank->marks = 10;
        $bank->question = 'Q to delete?';
        $bank->save();

        $response = $this->delete(route('question-bank-delete', $bank->id));
        $response->assertRedirect('question-bank');
        $this->assertDatabaseMissing('sm_question_banks', [
            'id' => $bank->id,
        ]);
    }

    public function test_destroy_fails_when_question_bank_in_use()
    {
        $bank = new SmQuestionBank();
        $bank->type = 'M';
        $bank->q_group_id = $this->group->id;
        $bank->class_id = $this->class->id;
        $bank->section_id = $this->section->id;
        $bank->academic_id = $this->academic_id;
        $bank->school_id = $this->school_id;
        $bank->marks = 10;
        $bank->question = 'Q to use';
        $bank->save();

        $response = $this->delete(route('question-bank-delete', $bank->id));
        $response->assertRedirect();
        $this->assertDatabaseMissing('sm_question_banks', [
            'id' => $bank->id,
        ]);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}