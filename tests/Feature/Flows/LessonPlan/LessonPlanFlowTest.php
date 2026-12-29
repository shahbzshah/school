<?php

namespace Tests\Feature\Flows\LessonPlan;

use App\Models\SmClass;
use App\Models\SmParent;
use App\Models\SmSection;
use App\Models\SmStaff;
use App\Models\SmStudent;
use App\Models\SmSubject;
use App\Models\StudentRecord;
use App\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Complete Lesson Plan flow.
 */
class LessonPlanFlowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('en');
    }

    protected function tearDown(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        parent::tearDown();
    }

    public function test_lesson_plan_pages_visit_successfully(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();

        $paths = [
            '/lesson',
            '/lesson/topic',
            '/lesson/lesson-plan',
            '/lesson/topic-overview',
            '/lesson/lessonPlan-overiew',
            '/lesson/report-lesson-plan',
            '/lesson/lessonPlan-setting',
        ];

        foreach ($paths as $path) {
            $this->actingAs($admin)->get($path)->assertOk();
        }
    }

    public function test_guest_cannot_visit_lesson_management(): void
    {
        $this->get('/lesson')->assertRedirect('/login');
    }

    public function test_unauthorized_user_cannot_visit_lesson_management(): void
    {
        $user = $this->makeUser(5, 'lesson-no-permission@infixedu.com');

        $this->actingAs($user)->get('/lesson')->assertStatus(403);
    }

    public function test_lesson_can_be_created(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();

        $this->actingAs($admin)->post('/lesson/lesson', [
            'class' => $b['class']->id,
            'section' => $b['section']->id,
            'subject' => $b['subject']->id,
            'lesson' => ['Flow Lesson One'],
        ])->assertRedirect();

        $this->assertDatabaseHas('sm_lessons', [
            'lesson_title' => 'Flow Lesson One',
            'class_id' => $b['class']->id,
            'section_id' => $b['section']->id,
            'subject_id' => $b['subject']->id,
            'school_id' => 1,
        ]);
    }

    public function test_lesson_requires_required_fields(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post('/lesson/lesson', [])
            ->assertSessionHasErrors(['class', 'section', 'subject', 'lesson']);
    }

    public function test_lesson_can_be_updated(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();

        $this->actingAs($admin)->post('/lesson/lesson-update', [
            'lesson_detail_id' => [$b['lessonId']],
            'lesson' => ['Flow Lesson Updated'],
            'class' => $b['class']->id,
            'section' => $b['section']->id,
            'subject' => $b['subject']->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('sm_lessons', [
            'id' => $b['lessonId'],
            'lesson_title' => 'Flow Lesson Updated',
        ]);
    }

    public function test_lesson_can_be_deleted(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();

        $this->actingAs($admin)
            ->delete('/lesson/lesson-delete/'.$b['lessonId'])
            ->assertRedirect();

        $this->assertDatabaseMissing('sm_lessons', ['id' => $b['lessonId']]);
    }

    public function test_topic_can_be_created(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();

        $this->actingAs($admin)->post('/lesson/topic', [
            'class' => $b['class']->id,
            'section' => $b['section']->id,
            'subject' => $b['subject']->id,
            'lesson' => $b['lessonId'],
            'topic' => ['Flow Topic One'],
        ])->assertRedirect();

        $this->assertDatabaseHas('sm_lesson_topics', [
            'lesson_id' => $b['lessonId'],
            'class_id' => $b['class']->id,
            'section_id' => $b['section']->id,
            'subject_id' => $b['subject']->id,
            'school_id' => 1,
        ]);
        $this->assertDatabaseHas('sm_lesson_topic_details', [
            'lesson_id' => $b['lessonId'],
            'topic_title' => 'Flow Topic One',
        ]);
    }

    public function test_topic_requires_required_fields(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post('/lesson/topic', [])
            ->assertSessionHasErrors(['class', 'subject', 'section', 'lesson']);
    }

    public function test_topic_can_be_updated(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();
        $detail = DB::table('sm_lesson_topic_details')->where('topic_id', $b['topicId'])->first();

        $this->actingAs($admin)->post('/lesson/topic-update', [
            'topic_detail_id' => [$detail->id],
            'topic' => ['Flow Topic Updated'],
        ])->assertRedirect('/lesson/topic');

        $this->assertDatabaseHas('sm_lesson_topic_details', [
            'id' => $detail->id,
            'topic_title' => 'Flow Topic Updated',
        ]);
    }

    public function test_topic_can_be_deleted(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();

        $this->actingAs($admin)->post('/lesson/topic-delete', [
            'id' => $b['topicId'],
        ])->assertRedirect(route('lesson.topic'));

        $this->assertDatabaseMissing('sm_lesson_topics', ['id' => $b['topicId']]);
    }

    public function test_teacher_can_view_own_lesson_plan_pages(): void
    {
        $b = $this->baseData();
        app()->instance('permission', ['view-teacher-lessonPlan', 'view-teacher-lessonPlan-overview']);

        $this->actingAs($b['teacherUser'])->get('/lesson/teacher/lessonPlan')->assertOk();
        $this->actingAs($b['teacherUser'])->get('/lesson/teacher/lessonPlan-overview')->assertOk();
    }

    public function test_student_can_view_own_lesson_plan_pages(): void
    {
        $b = $this->baseData();
        app()->instance('permission', ['lesson-student-lessonPlan', 'lesson-student-lessonPlan-overview']);

        $this->actingAs($b['studentUser'])->get('/lesson/student/lessonPlan')->assertOk();
        $this->actingAs($b['studentUser'])->get('/lesson/student/lessonPlan-overview')->assertOk();
    }

    public function test_parent_can_view_own_child_lesson_plan_pages(): void
    {
        $b = $this->baseData();
        app()->instance('permission', ['lesson-parent-lessonPlan', 'lesson-parent-lessonPlan-overview']);

        $this->actingAs($b['parentUser'])
            ->get('/lesson/parent/lessonPlan/'.$b['student']->id)
            ->assertOk();
        $this->actingAs($b['parentUser'])
            ->get('/lesson/parent/lessonPlan-overview/'.$b['student']->id)
            ->assertOk();
    }

    public function test_student_and_parent_cannot_access_admin_lesson_management(): void
    {
        $b = $this->baseData();

        $studentResponse = $this->actingAs($b['studentUser'])->get('/lesson');
        $parentResponse = $this->actingAs($b['parentUser'])->get('/lesson');

        $this->assertNotSame(200, $studentResponse->getStatusCode());
        $this->assertNotSame(200, $parentResponse->getStatusCode());
    }

    public function test_lesson_plan_setting_can_be_updated(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->post('/lesson/lessonPlan-setting', [
            'sub_topic_enable' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('sm_general_settings', [
            'school_id' => 1,
            'sub_topic_enable' => 1,
        ]);
    }

    public function test_topic_overview_search_requires_criteria(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post('/lesson/topic-overview', [])
            ->assertSessionHasErrors(['class_id', 'section_id', 'subject_id']);
    }

    public function test_lesson_plan_api_requires_valid_token(): void
    {
        $this->getJson('/api/student-lesson-plan/1/1')->assertStatus(401);
    }

    // =====================================================================
    // Helpers
    // =====================================================================

    private function makeAdmin(): User
    {
        return User::factory()->create([
            'full_name' => 'Lesson Plan Admin',
            'email' => 'lesson-plan-admin@infixedu.com',
            'role_id' => 1,
            'school_id' => 1,
            'is_administrator' => 'yes',
            'active_status' => 1,
            'access_status' => 1,
        ]);
    }

    private function makeUser(int $roleId, string $email): User
    {
        return User::factory()->create([
            'full_name' => 'Lesson Plan Role '.$roleId,
            'email' => $email,
            'role_id' => $roleId,
            'school_id' => 1,
            'is_administrator' => 'no',
            'active_status' => 1,
            'access_status' => 1,
        ]);
    }

    private function baseData(): array
    {
        $year = \App\Models\SmAcademicYear::where('school_id', 1)->first();
        $class = SmClass::factory()->create([
            'class_name' => 'Lesson Plan Class',
            'school_id' => 1,
            'academic_id' => $year->id,
            'active_status' => 1,
        ]);
        $section = SmSection::factory()->create([
            'section_name' => 'Lesson Plan Section',
            'school_id' => 1,
            'academic_id' => $year->id,
            'active_status' => 1,
        ]);
        DB::table('sm_class_sections')->insert([
            'class_id' => $class->id,
            'section_id' => $section->id,
            'school_id' => 1,
            'academic_id' => $year->id,
            'active_status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $subject = SmSubject::factory()->create([
            'subject_name' => 'Lesson Plan Subject',
            'subject_code' => 'LP-SUB-1',
            'school_id' => 1,
            'academic_id' => $year->id,
            'active_status' => 1,
        ]);
        $teacherUser = $this->makeUser(4, 'lesson-plan-teacher@infixedu.com');
        $teacher = SmStaff::factory()->create([
            'full_name' => 'Lesson Plan Teacher',
            'user_id' => $teacherUser->id,
            'role_id' => 4,
            'school_id' => 1,
            'active_status' => 1,
        ]);
        DB::table('sm_assign_subjects')->insert([
            'class_id' => $class->id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'school_id' => 1,
            'academic_id' => $year->id,
            'active_status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $lessonId = DB::table('sm_lessons')->insertGetId([
            'lesson_title' => 'Lesson Plan Lesson',
            'class_id' => $class->id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'school_id' => 1,
            'academic_id' => $year->id,
            'active_status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $topicId = DB::table('sm_lesson_topics')->insertGetId([
            'lesson_id' => $lessonId,
            'class_id' => $class->id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'school_id' => 1,
            'academic_id' => $year->id,
            'active_status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('sm_lesson_topic_details')->insert([
            'lesson_id' => $lessonId,
            'topic_id' => $topicId,
            'topic_title' => 'Lesson Plan Topic',
            'school_id' => 1,
            'academic_id' => $year->id,
            'active_status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $parent = SmParent::factory()->create(['school_id' => 1]);
        $parentUser = $this->makeUser(3, 'lesson-plan-parent@infixedu.com');
        $parent->user_id = $parentUser->id;
        $parent->save();

        $studentUser = $this->makeUser(2, 'lesson-plan-student@infixedu.com');
        $student = SmStudent::factory()->create([
            'user_id' => $studentUser->id,
            'class_id' => $class->id,
            'section_id' => $section->id,
            'school_id' => 1,
            'academic_id' => $year->id,
            'parent_id' => $parent->id,
            'active_status' => 1,
        ]);
        StudentRecord::create([
            'student_id' => $student->id,
            'class_id' => $class->id,
            'section_id' => $section->id,
            'school_id' => 1,
            'academic_id' => $year->id,
            'active_status' => 1,
            'is_promote' => 0,
        ]);

        return compact(
            'year', 'class', 'section', 'subject', 'teacher', 'teacherUser',
            'lessonId', 'topicId', 'parent', 'parentUser', 'studentUser', 'student'
        );
    }
}
