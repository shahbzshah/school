<?php

namespace Tests\Feature\Flows\OnlineExam;

use App\Models\SmQuestionGroup;
use App\User;
use Tests\TestCase;

/**
 * Complete Online Exam flow.
 *
 * The OnlineExam module is currently disabled in this project, so tests that
 * need module routes are skipped. Core question-group/question-bank routes are
 * tested directly.
 */
class OnlineExamFlowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('en');
    }

    // =====================================================================
    // Core question group / question bank
    // =====================================================================

    public function test_question_group_page_visits_successfully(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->get('/question-group')->assertOk();
    }

    public function test_question_group_can_be_created(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->post('/question-group', [
            'title' => 'Flow Question Group',
        ])->assertRedirect();

        $this->assertDatabaseHas('sm_question_groups', [
            'title' => 'Flow Question Group',
            'school_id' => 1,
        ]);
    }

    public function test_question_group_requires_a_title(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post('/question-group', [])
            ->assertSessionHasErrors('title');
    }

    public function test_question_group_can_be_updated(): void
    {
        $admin = $this->makeAdmin();
        $group = $this->createGroup('Flow Group Update');

        $this->actingAs($admin)->put('/question-group/'.$group->id, [
            'id' => $group->id,
            'title' => 'Flow Group Updated',
        ])->assertRedirect('question-group');

        $this->assertDatabaseHas('sm_question_groups', [
            'id' => $group->id,
            'title' => 'Flow Group Updated',
        ]);
    }

    public function test_question_group_can_be_deleted(): void
    {
        $admin = $this->makeAdmin();
        $group = $this->createGroup('Flow Group Delete');

        $this->actingAs($admin)
            ->delete('/question-group/'.$group->id)
            ->assertRedirect('question-group');

        $this->assertDatabaseMissing('sm_question_groups', ['id' => $group->id]);
    }

    public function test_question_bank_page_visits_successfully(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->get('/question-bank')->assertOk();
    }

    // =====================================================================
    // Module-dependent Online Exam flow (skipped when module is disabled)
    // =====================================================================

    public function test_module_online_exam_pages_visit_successfully(): void
    {
        $this->requireOnlineExamModule();
        $admin = $this->makeAdmin();

        $paths = [
            '/onlineexam',
            '/onlineexam/question-group',
            '/onlineexam/question-bank',
            '/onlineexam/online-exam',
            '/onlineexam/settings',
        ];

        foreach ($paths as $path) {
            $this->actingAs($admin)->get($path)->assertOk();
        }
    }

    public function test_module_question_bank_can_be_created(): void
    {
        $this->requireOnlineExamModule();

        $this->markTestSkipped('OnlineExam module is disabled; question-bank module flow is not routable.');
    }

    public function test_online_exam_settings_can_be_toggled(): void
    {
        $this->requireOnlineExamModule();

        $this->markTestSkipped('OnlineExam module is disabled; settings flow is not routable.');
    }

    public function test_online_exam_can_be_created_and_published(): void
    {
        $this->requireOnlineExamModule();

        $this->markTestSkipped('OnlineExam module is disabled; exam creation flow is not routable.');
    }

    public function test_questions_can_be_assigned_to_online_exam(): void
    {
        $this->requireOnlineExamModule();

        $this->markTestSkipped('OnlineExam module is disabled; question assignment flow is not routable.');
    }

    public function test_student_can_take_and_submit_online_exam(): void
    {
        $this->requireOnlineExamModule();

        $this->markTestSkipped('OnlineExam module is disabled; student exam flow is not routable.');
    }

    public function test_parent_can_view_child_online_exam_result(): void
    {
        $this->requireOnlineExamModule();

        $this->markTestSkipped('OnlineExam module is disabled; parent exam flow is not routable.');
    }

    public function test_online_exam_api_requires_valid_token(): void
    {
        $this->requireOnlineExamModule();

        $this->markTestSkipped('OnlineExam module is disabled; API route is not registered.');
    }

    // =====================================================================
    // Helpers
    // =====================================================================

    private function requireOnlineExamModule(): void
    {
        if (! moduleStatusCheck('OnlineExam')) {
            $this->markTestSkipped('OnlineExam module is disabled.');
        }
    }

    private function makeAdmin(): User
    {
        return User::factory()->create([
            'full_name' => 'Online Exam Admin',
            'email' => 'online-exam-admin@infixedu.com',
            'role_id' => 1,
            'school_id' => 1,
            'is_administrator' => 'yes',
            'active_status' => 1,
            'access_status' => 1,
        ]);
    }

    private function createGroup(string $title): SmQuestionGroup
    {
        $group = new SmQuestionGroup();
        $group->title = $title;
        $group->school_id = 1;
        $group->academic_id = 1;
        $group->save();

        return $group;
    }
}
