<?php

namespace Tests\Feature;

use App\User;
use App\Models\SmClass;
use App\Models\SmSection;
use App\Models\SmAssignSubject;
use App\Models\SmSubject;
use Modules\Lesson\Entities\SmLesson;
use Modules\Lesson\Entities\SmLessonTopic;
use Modules\Lesson\Entities\SmLessonTopicDetail;
use Modules\Lesson\Entities\LessonPlanner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LessonModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_stores_lessons()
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
        $subject = SmSubject::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);

        $assign_subject = new SmAssignSubject();
        $assign_subject->class_id      = $class->id;
        $assign_subject->section_id    = $section->id;
        $assign_subject->subject_id    = $subject->id;
        $assign_subject->school_id     = $user->school_id;
        $assign_subject->save();

        $response = $this->post(route('lesson.storelesson'), [
            'class'   => $class->id,
            'section' => $section->id,
            'subject' => $subject->id,
            'lesson'  => ['Lesson 1', 'Lesson 2'],
        ]);

        $response->assertRedirect();
        
        $this->assertDatabaseHas('sm_lessons', [
            'lesson_title' => 'Lesson 1',
            'class_id'     => $class->id,
            'subject_id'   => $subject->id,
            'section_id'   => $section->id,
            'school_id'    => $user->school_id,
        ]);

        $this->assertDatabaseHas('sm_lessons', [
            'lesson_title' => 'Lesson 2',
            'class_id'     => $class->id,
            'subject_id'   => $subject->id,
            'section_id'   => $section->id,
            'school_id'    => $user->school_id,
        ]);
    }

    public function test_updates_lessons()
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

        $existingLesson = new SmLesson();
        $existingLesson->class_id      = $class->id;
        $existingLesson->section_id    = $section->id;
        $existingLesson->subject_id    = $subject->id;
        $existingLesson->school_id     = $user->school_id;
        $existingLesson->lesson_title  = 'Old Title';
        $existingLesson->save();

        $response = $this->post(route('lesson-update'), [
            'lesson_detail_id' => [$existingLesson->id],
            'lesson'           => ['Updated Title', 'New Lesson'],
        ]);

        $response->assertRedirect(route('lesson'));

        $this->assertDatabaseHas('sm_lessons', [
            'id'           => $existingLesson->id,
            'lesson_title' => 'Updated Title',
        ]);

        $this->assertDatabaseHas('sm_lessons', [
            'lesson_title' => 'New Lesson',
            'class_id'     => $class->id,
            'subject_id'   => $subject->id,
            'section_id'   => $section->id,
        ]);
    }
}
