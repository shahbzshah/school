<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Route;
use App\User;
use Modules\Lesson\Entities\SmLesson;
use Modules\Lesson\Entities\SmLessonTopic;
use Modules\Lesson\Entities\SmLessonTopicDetail;
use App\Models\SmClass;
use App\Models\SmSection;
use App\Models\SmSubject;

class TopicOverViewModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_topic_overview_search()
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');
        

        $class   = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $subject = SmSubject::factory()->create(['school_id' => $user->school_id]);
        
        $lesson = new SmLesson();
        $lesson->lesson_title = 'Lesson 1';
        $lesson->class_id     = $class->id;
        $lesson->section_id   = $section->id;
        $lesson->subject_id   = $subject->id;
        $lesson->school_id    = $user->school_id;
        $lesson->save();

        $topic = new SmLessonTopic();
        $topic->lesson_id    = $lesson->id;
        $topic->class_id     = $class->id;
        $topic->section_id   = $section->id;
        $topic->subject_id   = $subject->id;
        $topic->school_id    = $user->school_id;
        $topic->save();

        $lesson_details = new SmLessonTopicDetail();
        $lesson_details->lesson_id    = $lesson->id;
        $lesson_details->topic_id     = $topic->id;
        $lesson_details->topic_title  = 'Old Topic';
        $lesson_details->school_id    = $user->school_id;
        $lesson_details->save();

        $response = $this->post(route('search-topic-overview'), [
            'class_id' => $class->id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'lesson' => $lesson->id,
        ]);

        $response->assertStatus(200);
        $response->assertViewIs('lesson::lessonPlan.manage_lesson');
        $response->assertViewHas('lessons');
        $response->assertViewHas('topics_detail');
    }

    public function test_topic_overview_search_with_missing_class()
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $response = $this->post(route('search-topic-overview'), [
            'class_id' => 999,
            'section_id' => 1,
            'subject_id' => 1,
            'lesson' => 1,
        ]);

        $response->assertStatus(200);
        $response->assertViewIs('lesson::lessonPlan.manage_lesson');
    }

    public function test_topic_overview_search_with_empty_parameters()
    {
        $user = User::factory()->create([
            'school_id' => 1
        ]);
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $response = $this->post(route('search-topic-overview'), []);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['class_id', 'section_id', 'subject_id']);
    }

    public function test_topic_overview_search_with_multiple_lessons()
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $class   = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $subject = SmSubject::factory()->create(['school_id' => $user->school_id]);
        
        // Create multiple lessons
        $lesson1 = new SmLesson();
        $lesson1->lesson_title = 'Lesson 1';
        $lesson1->class_id     = $class->id;
        $lesson1->section_id   = $section->id;
        $lesson1->subject_id   = $subject->id;
        $lesson1->school_id    = $user->school_id;
        $lesson1->save();

        $lesson2 = new SmLesson();
        $lesson2->lesson_title = 'Lesson 2';
        $lesson2->class_id     = $class->id;
        $lesson2->section_id   = $section->id;
        $lesson2->subject_id   = $subject->id;
        $lesson2->school_id    = $user->school_id;
        $lesson2->save();

        $topic1 = new SmLessonTopic();
        $topic1->lesson_id    = $lesson1->id;
        $topic1->class_id     = $class->id;
        $topic1->section_id   = $section->id;
        $topic1->subject_id   = $subject->id;
        $topic1->school_id    = $user->school_id;
        $topic1->save();

        $topic2 = new SmLessonTopic();
        $topic2->lesson_id    = $lesson2->id;
        $topic2->class_id     = $class->id;
        $topic2->section_id   = $section->id;
        $topic2->subject_id   = $subject->id;
        $topic2->school_id    = $user->school_id;
        $topic2->save();

        $response = $this->post(route('search-topic-overview'), [
            'class_id' => $class->id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
        ]);

        $response->assertStatus(200);
        $response->assertViewIs('lesson::lessonPlan.manage_lesson');
        $response->assertViewHas('lessons');
    }

    public function test_topic_overview_search_with_multiple_topics_per_lesson()
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $class   = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $subject = SmSubject::factory()->create(['school_id' => $user->school_id]);
        
        $lesson = new SmLesson();
        $lesson->lesson_title = 'Advanced Mathematics';
        $lesson->class_id     = $class->id;
        $lesson->section_id   = $section->id;
        $lesson->subject_id   = $subject->id;
        $lesson->school_id    = $user->school_id;
        $lesson->save();

        for ($i = 1; $i <= 3; $i++) {
            $topic = new SmLessonTopic();
            $topic->lesson_id    = $lesson->id;
            $topic->class_id     = $class->id;
            $topic->section_id   = $section->id;
            $topic->subject_id   = $subject->id;
            $topic->school_id    = $user->school_id;
            $topic->save();

            $lesson_details = new SmLessonTopicDetail();
            $lesson_details->lesson_id    = $lesson->id;
            $lesson_details->topic_id     = $topic->id;
            $lesson_details->topic_title  = "Topic $i";
            $lesson_details->school_id    = $user->school_id;
            $lesson_details->save();
        }

        $response = $this->post(route('search-topic-overview'), [
            'class_id' => $class->id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'lesson' => $lesson->id,
        ]);

        $response->assertStatus(200);
        $response->assertViewIs('lesson::lessonPlan.manage_lesson');
        $response->assertViewHas('lessons');
        $response->assertViewHas('topics_detail');
    }

    public function test_topic_overview_search_with_different_school_data()
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $differentSchoolId = $user->school_id + 1;

        \Illuminate\Support\Facades\DB::table('sm_schools')->updateOrInsert(
            ['id' => $differentSchoolId],
            [
                'school_name' => 'Other Test School',
                'email' => 'other-school@example.com',
                'domain' => 'other-test-school',
                'active_status' => 1,
                'is_enabled' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        $class   = SmClass::factory()->create(['school_id' => $differentSchoolId]);
        $section = SmSection::factory()->create(['school_id' => $differentSchoolId]);
        $subject = SmSubject::factory()->create(['school_id' => $differentSchoolId]);
        
        $lesson = new SmLesson();
        $lesson->lesson_title = 'Different School Lesson';
        $lesson->class_id     = $class->id;
        $lesson->section_id   = $section->id;
        $lesson->subject_id   = $subject->id;
        $lesson->school_id    = $differentSchoolId;
        $lesson->save();

        $response = $this->post(route('search-topic-overview'), [
            'class_id' => $class->id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'lesson' => $lesson->id,
        ]);

        $response->assertStatus(200);
        $response->assertViewIs('lesson::lessonPlan.manage_lesson');
    }

    public function test_topic_overview_search_with_specific_lesson_filter()
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $class   = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $subject = SmSubject::factory()->create(['school_id' => $user->school_id]);
        
        $targetLesson = new SmLesson();
        $targetLesson->lesson_title = 'Target Lesson';
        $targetLesson->class_id     = $class->id;
        $targetLesson->section_id   = $section->id;
        $targetLesson->subject_id   = $subject->id;
        $targetLesson->school_id    = $user->school_id;
        $targetLesson->save();

        $otherLesson = new SmLesson();
        $otherLesson->lesson_title = 'Other Lesson';
        $otherLesson->class_id     = $class->id;
        $otherLesson->section_id   = $section->id;
        $otherLesson->subject_id   = $subject->id;
        $otherLesson->school_id    = $user->school_id;
        $otherLesson->save();

        $response = $this->post(route('search-topic-overview'), [
            'class_id' => $class->id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'lesson' => $targetLesson->id,
        ]);

        $response->assertStatus(200);
        $response->assertViewIs('lesson::lessonPlan.manage_lesson');
        $response->assertViewHas('lessons');
    }

    public function test_topic_overview_search_validation_errors()
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $response = $this->post(route('search-topic-overview'), [
            'class_id' => 0,
            'section_id' => 0,
            'subject_id' => 0,
            'lesson' => 0,
        ]);

        $this->assertTrue(
            $response->status() === 200 || 
            $response->status() === 302
        );
    }

    public function test_topic_overview_search_with_complex_topic_details()
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $class   = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $subject = SmSubject::factory()->create(['school_id' => $user->school_id]);
        
        $lesson = new SmLesson();
        $lesson->lesson_title = 'Complex Lesson';
        $lesson->class_id     = $class->id;
        $lesson->section_id   = $section->id;
        $lesson->subject_id   = $subject->id;
        $lesson->school_id    = $user->school_id;
        $lesson->save();

        $topic = new SmLessonTopic();
        $topic->lesson_id    = $lesson->id;
        $topic->class_id     = $class->id;
        $topic->section_id   = $section->id;
        $topic->subject_id   = $subject->id;
        $topic->school_id    = $user->school_id;
        $topic->save();

        $lesson_details = new SmLessonTopicDetail();
        $lesson_details->lesson_id    = $lesson->id;
        $lesson_details->topic_id     = $topic->id;
        $lesson_details->topic_title  = 'Complex Topic with Special Characters & Numbers 123';
        $lesson_details->school_id    = $user->school_id;
        $lesson_details->save();

        $response = $this->post(route('search-topic-overview'), [
            'class_id' => $class->id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'lesson' => $lesson->id,
        ]);

        $response->assertStatus(200);
        $response->assertViewIs('lesson::lessonPlan.manage_lesson');
        $response->assertViewHas('lessons');
        $response->assertViewHas('topics_detail');
    }

    public function test_topic_overview_search_with_null_values()
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $response = $this->post(route('search-topic-overview'), [
            'class_id' => null,
            'section_id' => null,
            'subject_id' => null,
            'lesson' => null,
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['class_id', 'section_id', 'subject_id']);
    }

    public function test_topic_overview_search_with_large_dataset()
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $class   = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $subject = SmSubject::factory()->create(['school_id' => $user->school_id]);
        
        for ($i = 1; $i <= 10; $i++) {
            $lesson = new SmLesson();
            $lesson->lesson_title = "Lesson $i";
            $lesson->class_id     = $class->id;
            $lesson->section_id   = $section->id;
            $lesson->subject_id   = $subject->id;
            $lesson->school_id    = $user->school_id;
            $lesson->save();

            for ($j = 1; $j <= 5; $j++) {
                $topic = new SmLessonTopic();
                $topic->lesson_id    = $lesson->id;
                $topic->class_id     = $class->id;
                $topic->section_id   = $section->id;
                $topic->subject_id   = $subject->id;
                $topic->school_id    = $user->school_id;
                $topic->save();

                $lesson_details = new SmLessonTopicDetail();
                $lesson_details->lesson_id    = $lesson->id;
                $lesson_details->topic_id     = $topic->id;
                $lesson_details->topic_title  = "Topic $j for Lesson $i";
                $lesson_details->school_id    = $user->school_id;
                $lesson_details->save();
            }
        }

        $response = $this->post(route('search-topic-overview'), [
            'class_id' => $class->id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
        ]);

        $response->assertStatus(200);
        $response->assertViewIs('lesson::lessonPlan.manage_lesson');
        $response->assertViewHas('lessons');
    }

    public function test_topic_overview_search_performance()
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $class   = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $subject = SmSubject::factory()->create(['school_id' => $user->school_id]);

        $startTime = microtime(true);

        $response = $this->post(route('search-topic-overview'), [
            'class_id' => $class->id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
        ]);

        $executionTime = microtime(true) - $startTime;

        $response->assertStatus(200);
        $response->assertViewIs('lesson::lessonPlan.manage_lesson');
        
        $this->assertLessThan(2.0, $executionTime, 'Topic overview search took too long to execute');
    }

    public function test_topic_overview_search_with_edge_case_data()
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $class   = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $subject = SmSubject::factory()->create(['school_id' => $user->school_id]);
        
        $lesson = new SmLesson();
        $lesson->lesson_title = ''; // Empty title
        $lesson->class_id     = $class->id;
        $lesson->section_id   = $section->id;
        $lesson->subject_id   = $subject->id;
        $lesson->school_id    = $user->school_id;
        $lesson->save();

        $topic = new SmLessonTopic();
        $topic->lesson_id    = $lesson->id;
        $topic->class_id     = $class->id;
        $topic->section_id   = $section->id;
        $topic->subject_id   = $subject->id;
        $topic->school_id    = $user->school_id;
        $topic->save();

        $lesson_details = new SmLessonTopicDetail();
        $lesson_details->lesson_id    = $lesson->id;
        $lesson_details->topic_id     = $topic->id;
        $lesson_details->topic_title  = '';
        $lesson_details->school_id    = $user->school_id;
        $lesson_details->save();

        $response = $this->post(route('search-topic-overview'), [
            'class_id' => $class->id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'lesson' => $lesson->id,
        ]);

        $response->assertStatus(200);
        $response->assertViewIs('lesson::lessonPlan.manage_lesson');
    }

    public function test_topic_overview_search_memory_usage()
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $memoryBefore = memory_get_usage();

        $class   = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $subject = SmSubject::factory()->create(['school_id' => $user->school_id]);

        $response = $this->post(route('search-topic-overview'), [
            'class_id' => $class->id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
        ]);

        $memoryAfter = memory_get_usage();
        $memoryUsed = $memoryAfter - $memoryBefore;

        $response->assertStatus(200);
        
        $this->assertLessThan(10 * 1024 * 1024, $memoryUsed, 'Topic overview search used too much memory');
    }
}
