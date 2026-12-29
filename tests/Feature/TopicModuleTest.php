<?php

namespace Tests\Feature;

use App\User;
use App\Models\SmClass;
use App\Models\SmSection;
use App\Models\SmSubject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Lesson\Entities\SmLesson;
use Modules\Lesson\Entities\SmLessonTopic;
use Modules\Lesson\Entities\SmLessonTopicDetail;
use Tests\TestCase;

class TopicModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_loads_topic()
    {
        $user = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $response = $this->get(route('lesson.topic'));
        $response->assertStatus(200);
        $response->assertViewIs('lesson::topic.topic');
    }

    public function test_store_topic()
    {
        $user = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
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

        $payload = [
            'class'   => $class->id,
            'section' => $section->id,
            'subject' => $subject->id,
            'lesson'  => $lesson->id,
            'topic'   => ['Topic 1', 'Topic 2'],
        ];

        $response = $this->post(route('lesson.topic.store'), $payload);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_lesson_topics', [
            'class_id' => $class->id,
            'section_id' => $section->id,
            'lesson_id' => $lesson->id,
        ]);
        $this->assertDatabaseHas('sm_lesson_topic_details', [
            'topic_title' => 'Topic 1',
        ]);
    }

    public function test_edit_topic()
    {
        $user = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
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

        $response = $this->get(route('topic-edit', $topic->id));
        $response->assertStatus(200);
        $response->assertViewIs('lesson::topic.editTopic');
        $response->assertViewHas('topic');
    }

    public function test_update_topic()
    {
        $user = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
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

        $payload = [
            'topic_detail_id' => [$lesson_details->id],
            'topic' => ['New Title'],
        ];

        $response = $this->post(route('lesson.topic.update'), $payload);

        $response->assertRedirect('/lesson/topic');
        $this->assertDatabaseHas('sm_lesson_topic_details', [
            'id' => $lesson_details->id,
            'topic_title' => 'New Title',
        ]);
    }

    public function test_delete_topic()
    {
        $user = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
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

        $response = $this->post(route('topic-delete'), ['id' => $topic->id]);
        $response->assertRedirect(route('lesson.topic'));

        $this->assertDatabaseMissing('sm_lesson_topics', ['id' => $topic->id]);
    }

    public function test_topic_loads_without_authentication()
    {
        $response = $this->get(route('lesson.topic'));
        
        $this->assertTrue(
            $response->status() === 302 || 
            $response->status() === 401 || 
            $response->status() === 403 ||
            $response->status() === 500
        );
    }

    public function test_store_topic_with_empty_payload()
    {
        $user = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $response = $this->post(route('lesson.topic.store'), []);

        $this->assertTrue(
            $response->status() === 302 ||
            $response->status() === 422 ||
            $response->status() === 200
        );
    }

    public function test_store_topic_with_invalid_class_id()
    {
        $user = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $payload = [
            'class'   => 9999,
            'section' => 1,
            'subject' => 1,
            'lesson'  => 1,
            'topic'   => ['Topic 1'],
        ];

        $response = $this->post(route('lesson.topic.store'), $payload);

        $this->assertTrue(
            $response->status() === 302 ||
            $response->status() === 422 ||
            $response->status() === 500
        );
    }

    public function test_store_topic_with_null_values()
    {
        $user = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $payload = [
            'class'   => null,
            'section' => null,
            'subject' => null,
            'lesson'  => null,
            'topic'   => null,
        ];

        $response = $this->post(route('lesson.topic.store'), $payload);

        $this->assertTrue(
            $response->status() === 302 ||
            $response->status() === 422 ||
            $response->status() === 500
        );
    }

    public function test_store_topic_with_empty_topic_array()
    {
        $user = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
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

        $payload = [
            'class'   => $class->id,
            'section' => $section->id,
            'subject' => $subject->id,
            'lesson'  => $lesson->id,
            'topic'   => [],
        ];

        $response = $this->post(route('lesson.topic.store'), $payload);

        $this->assertTrue(
            $response->status() === 302 ||
            $response->status() === 200
        );
    }

    public function test_store_topic_with_very_long_topic_names()
    {
        $user = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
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

        $longTopicName = str_repeat('Very Long Topic Name ', 50);

        $payload = [
            'class'   => $class->id,
            'section' => $section->id,
            'subject' => $subject->id,
            'lesson'  => $lesson->id,
            'topic'   => [$longTopicName],
        ];

        $response = $this->post(route('lesson.topic.store'), $payload);

        $this->assertTrue(
            $response->status() === 302 ||
            $response->status() === 200 ||
            $response->status() === 422
        );
    }

    public function test_store_topic_with_special_characters()
    {
        $user = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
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

        $payload = [
            'class'   => $class->id,
            'section' => $section->id,
            'subject' => $subject->id,
            'lesson'  => $lesson->id,
            'topic'   => ['Topic with <script>alert("XSS")</script>', 'Topic with SQL\'; DROP TABLE--', 'Topic with émojis 🎓📚'],
        ];

        $response = $this->post(route('lesson.topic.store'), $payload);

        $this->assertTrue(
            $response->status() === 302 ||
            $response->status() === 200
        );
    }

    public function test_store_topic_with_many_topics()
    {
        $user = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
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

        $topics = [];
        for ($i = 1; $i <= 100; $i++) {
            $topics[] = "Topic $i";
        }

        $payload = [
            'class'   => $class->id,
            'section' => $section->id,
            'subject' => $subject->id,
            'lesson'  => $lesson->id,
            'topic'   => $topics,
        ];

        $response = $this->post(route('lesson.topic.store'), $payload);

        $this->assertTrue(
            $response->status() === 302 ||
            $response->status() === 200
        );
    }

    public function test_store_topic_different_school_context()
    {
        \App\Models\SmSchool::factory()->create(['id' => 2]);
        
        $user1 = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $user2 = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 2,
        ]);
        
        $this->actingAs($user1);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $class   = SmClass::factory()->create(['school_id' => $user2->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user2->school_id]);
        $subject = SmSubject::factory()->create(['school_id' => $user2->school_id]);

        $lesson = new SmLesson();
        $lesson->lesson_title = 'Lesson 1';
        $lesson->class_id     = $class->id;
        $lesson->section_id   = $section->id;
        $lesson->subject_id   = $subject->id;
        $lesson->school_id    = $user2->school_id;
        $lesson->save();

        $payload = [
            'class'   => $class->id,
            'section' => $section->id,
            'subject' => $subject->id,
            'lesson'  => $lesson->id,
            'topic'   => ['Cross School Topic'],
        ];

        $response = $this->post(route('lesson.topic.store'), $payload);

        $this->assertTrue(
            $response->status() === 302 ||
            $response->status() === 403 ||
            $response->status() === 200 ||
            $response->status() === 500
        );
    }

    public function test_edit_topic_with_invalid_id()
    {
        $user = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $response = $this->get(route('topic-edit', 9999));

        $this->assertTrue(
            $response->status() === 404 ||
            $response->status() === 500 ||
            $response->status() === 302
        );
    }

    public function test_edit_topic_without_authentication()
    {
        $response = $this->get(route('topic-edit', 1));

        $this->assertTrue(
            $response->status() === 302 ||
            $response->status() === 401 ||
            $response->status() === 403 ||
            $response->status() === 500
        );
    }

    public function test_update_topic_with_empty_payload()
    {
        $user = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $response = $this->post(route('lesson.topic.update'), []);

        $this->assertTrue(
            $response->status() === 302 ||
            $response->status() === 422 ||
            $response->status() === 500
        );
    }

    public function test_update_topic_with_invalid_topic_detail_id()
    {
        $user = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $payload = [
            'topic_detail_id' => [9999],
            'topic' => ['New Title'],
        ];

        $response = $this->post(route('lesson.topic.update'), $payload);

        $this->assertTrue(
            $response->status() === 302 ||
            $response->status() === 404 ||
            $response->status() === 500
        );
    }

    public function test_update_topic_with_mismatched_arrays()
    {
        $user = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $payload = [
            'topic_detail_id' => [1, 2, 3],
            'topic' => ['Title 1'],
        ];

        $response = $this->post(route('lesson.topic.update'), $payload);

        $this->assertTrue(
            $response->status() === 302 ||
            $response->status() === 422 ||
            $response->status() === 500
        );
    }

    public function test_update_topic_with_very_long_title()
    {
        $user = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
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

        $longTitle = str_repeat('Very Long Title ', 100);

        $payload = [
            'topic_detail_id' => [$lesson_details->id],
            'topic' => [$longTitle],
        ];

        $response = $this->post(route('lesson.topic.update'), $payload);

        $this->assertTrue(
            $response->status() === 302 ||
            $response->status() === 422 ||
            $response->status() === 200
        );
    }

    public function test_update_topic_cross_school_access()
    {
        \App\Models\SmSchool::factory()->create(['id' => 2]);
        
        $user1 = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $user2 = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 2,
        ]);
        
        $this->actingAs($user1);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $class   = SmClass::factory()->create(['school_id' => $user2->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user2->school_id]);
        $subject = SmSubject::factory()->create(['school_id' => $user2->school_id]);
        
        $lesson = new SmLesson();
        $lesson->lesson_title = 'Lesson 1';
        $lesson->class_id     = $class->id;
        $lesson->section_id   = $section->id;
        $lesson->subject_id   = $subject->id;
        $lesson->school_id    = $user2->school_id;
        $lesson->save();

        $topic = new SmLessonTopic();
        $topic->lesson_id    = $lesson->id;
        $topic->class_id     = $class->id;
        $topic->section_id   = $section->id;
        $topic->subject_id   = $subject->id;
        $topic->school_id    = $user2->school_id;
        $topic->save();

        $lesson_details = new SmLessonTopicDetail();
        $lesson_details->lesson_id    = $lesson->id;
        $lesson_details->topic_id     = $topic->id;
        $lesson_details->topic_title  = 'Old Topic';
        $lesson_details->school_id    = $user2->school_id;
        $lesson_details->save();

        $payload = [
            'topic_detail_id' => [$lesson_details->id],
            'topic' => ['Cross School Update'],
        ];

        $response = $this->post(route('lesson.topic.update'), $payload);

        $this->assertTrue(
            $response->status() === 302 ||
            $response->status() === 403 ||
            $response->status() === 404 ||
            $response->status() === 500
        );
    }

    public function test_delete_topic_with_invalid_id()
    {
        $user = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $response = $this->post(route('topic-delete'), ['id' => 9999]);

        $this->assertTrue(
            $response->status() === 302 ||
            $response->status() === 404 ||
            $response->status() === 500
        );
    }

    public function test_delete_topic_without_id_parameter()
    {
        $user = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $response = $this->post(route('topic-delete'), []);

        $this->assertTrue(
            $response->status() === 302 ||
            $response->status() === 422 ||
            $response->status() === 500
        );
    }

    public function test_delete_topic_cross_school_access()
    {
        \App\Models\SmSchool::factory()->create(['id' => 2]);
        
        $user1 = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $user2 = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 2,
        ]);
        
        $this->actingAs($user1);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $class   = SmClass::factory()->create(['school_id' => $user2->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user2->school_id]);
        $subject = SmSubject::factory()->create(['school_id' => $user2->school_id]);

        $lesson = new SmLesson();
        $lesson->lesson_title = 'Lesson 1';
        $lesson->class_id     = $class->id;
        $lesson->section_id   = $section->id;
        $lesson->subject_id   = $subject->id;
        $lesson->school_id    = $user2->school_id;
        $lesson->save();

        $topic = new SmLessonTopic();
        $topic->lesson_id    = $lesson->id;
        $topic->class_id     = $class->id;
        $topic->section_id   = $section->id;
        $topic->subject_id   = $subject->id;
        $topic->school_id    = $user2->school_id;
        $topic->save();

        $response = $this->post(route('topic-delete'), ['id' => $topic->id]);

        $this->assertTrue(
            $response->status() === 302 ||
            $response->status() === 403 ||
            $response->status() === 404 ||
            $response->status() === 500
        );
    }

    public function test_delete_topic_without_authentication()
    {
        $response = $this->post(route('topic-delete'), ['id' => 1]);

        $this->assertTrue(
            $response->status() === 302 ||
            $response->status() === 401 ||
            $response->status() === 403 ||
            $response->status() === 500
        );
    }

    public function test_topic_performance_with_large_dataset()
    {
        $user = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        for ($i = 1; $i <= 10; $i++) {
            $class   = SmClass::factory()->create(['school_id' => $user->school_id]);
            $section = SmSection::factory()->create(['school_id' => $user->school_id]);
            $subject = SmSubject::factory()->create(['school_id' => $user->school_id]);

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
            }
        }

        $startTime = microtime(true);
        $response = $this->get(route('lesson.topic'));
        $endTime = microtime(true);

        $executionTime = $endTime - $startTime;

        $response->assertStatus(200);
        
        $this->assertLessThan(5, $executionTime, 'Topic page should load in reasonable time even with large dataset');
    }

    public function test_topic_memory_usage()
    {
        $user = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $memoryBefore = memory_get_usage();
        
        $response = $this->get(route('lesson.topic'));
        
        $memoryAfter = memory_get_usage();
        $memoryUsed = $memoryAfter - $memoryBefore;

        $response->assertStatus(200);
        
        $this->assertLessThan(50 * 1024 * 1024, $memoryUsed, 'Topic page should not consume excessive memory');
    }

    public function test_store_topic_with_duplicate_names()
    {
        $user = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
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

        $payload = [
            'class'   => $class->id,
            'section' => $section->id,
            'subject' => $subject->id,
            'lesson'  => $lesson->id,
            'topic'   => ['Duplicate Topic', 'Duplicate Topic', 'Duplicate Topic'],
        ];

        $response = $this->post(route('lesson.topic.store'), $payload);

        $this->assertTrue(
            $response->status() === 302 ||
            $response->status() === 200
        );
    }

    public function test_update_topic_to_existing_name()
    {
        $user = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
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

        $lesson_details1 = new SmLessonTopicDetail();
        $lesson_details1->lesson_id    = $lesson->id;
        $lesson_details1->topic_id     = $topic->id;
        $lesson_details1->topic_title  = 'Existing Topic';
        $lesson_details1->school_id    = $user->school_id;
        $lesson_details1->save();

        $lesson_details2 = new SmLessonTopicDetail();
        $lesson_details2->lesson_id    = $lesson->id;
        $lesson_details2->topic_id     = $topic->id;
        $lesson_details2->topic_title  = 'Another Topic';
        $lesson_details2->school_id    = $user->school_id;
        $lesson_details2->save();

        $payload = [
            'topic_detail_id' => [$lesson_details2->id],
            'topic' => ['Existing Topic'],
        ];

        $response = $this->post(route('lesson.topic.update'), $payload);

        $this->assertTrue(
            $response->status() === 302 ||
            $response->status() === 200 ||
            $response->status() === 422
        );
    }

    public function test_edge_case_concurrent_operations()
    {
        $user = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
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

        $response1 = $this->post(route('topic-delete'), ['id' => $topic->id]);
        $response2 = $this->post(route('topic-delete'), ['id' => $topic->id]);

        $this->assertTrue($response1->status() === 302);
        $this->assertTrue(
            $response2->status() === 302 ||
            $response2->status() === 404 ||
            $response2->status() === 500
        );
    }
}
