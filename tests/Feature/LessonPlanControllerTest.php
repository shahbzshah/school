<?php

namespace Tests\Feature;

use App\Models\SmAssignSubject;
use App\Models\SmClass;
use App\Models\SmClassRoom;
use App\Models\SmClassRoutineUpdate;
use App\Models\SmClassSection;
use App\Models\SmClassTime;
use App\Models\SmGeneralSettings;
use App\Models\SmSection;
use App\Models\SmStaff;
use App\Models\SmSubject;
use App\Models\SmWeekend;
use App\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Modules\Lesson\Entities\LessonPlanner;
use Modules\Lesson\Entities\LessonPlanTopic;
use Modules\Lesson\Entities\SmLesson;
use Modules\Lesson\Entities\SmLessonTopic;
use Modules\Lesson\Entities\SmLessonTopicDetail;
use Tests\TestCase;

class LessonPlanControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $adminUser;
    protected $teacherUser;
    protected $teacher;
    protected $class;
    protected $section;
    protected $subject;
    protected $lesson;
    protected $routine;
    protected $lessonPlanner;
    protected $classRoom;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::factory()->create([
            'role_id' => 1,
            'school_id' => 1,
            'full_name' => 'Admin User',
        ]);

        $this->teacherUser = User::factory()->create([
            'role_id' => 4,
            'school_id' => 1,
            'full_name' => 'Teacher User',
            'email' => 'teacher@example.com',
            'username' => 'teacher@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->user = $this->adminUser;
        $this->actingAs($this->user);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $adminStaff = new SmStaff();
        $adminStaff->user_id = $this->adminUser->id;
        $adminStaff->role_id = 1;
        $adminStaff->school_id = 1;
        $adminStaff->active_status = 1;
        $adminStaff->full_name = 'Admin User';
        $adminStaff->save();

        $this->teacher = new SmStaff();
        $this->teacher->user_id = $this->teacherUser->id;
        $this->teacher->role_id = 4;
        $this->teacher->school_id = 1;
        $this->teacher->active_status = 1;
        $this->teacher->full_name = 'Teacher User';
        $this->teacher->save();

        $this->seedAcademicData();
    }

    protected function seedAcademicData(): void
    {
        $this->class = new SmClass();
        $this->class->class_name = 'Class 10';
        $this->class->active_status = 1;
        $this->class->academic_id = 1;
        $this->class->school_id = 1;
        $this->class->save();

        $this->section = new SmSection();
        $this->section->section_name = 'A';
        $this->section->active_status = 1;
        $this->section->academic_id = 1;
        $this->section->school_id = 1;
        $this->section->save();

        $this->subject = new SmSubject();
        $this->subject->subject_name = 'Mathematics';
        $this->subject->active_status = 1;
        $this->subject->academic_id = 1;
        $this->subject->school_id = 1;
        $this->subject->save();

        $this->classRoom = new SmClassRoom();
        $this->classRoom->room_no = 'Room 101';
        $this->classRoom->capacity = 40;
        $this->classRoom->active_status = 1;
        $this->classRoom->academic_id = 1;
        $this->classRoom->school_id = 1;
        $this->classRoom->save();

        $classSection = new SmClassSection();
        $classSection->class_id = $this->class->id;
        $classSection->section_id = $this->section->id;
        $classSection->active_status = 1;
        $classSection->academic_id = 1;
        $classSection->school_id = 1;
        $classSection->save();

        $assignSubject = new SmAssignSubject();
        $assignSubject->class_id = $this->class->id;
        $assignSubject->section_id = $this->section->id;
        $assignSubject->subject_id = $this->subject->id;
        $assignSubject->teacher_id = $this->teacher->id;
        $assignSubject->school_id = 1;
        $assignSubject->academic_id = 1;
        $assignSubject->active_status = 1;
        $assignSubject->save();

        $this->lesson = new SmLesson();
        $this->lesson->class_id = $this->class->id;
        $this->lesson->section_id = $this->section->id;
        $this->lesson->subject_id = $this->subject->id;
        $this->lesson->lesson_title = 'Algebra Basics';
        $this->lesson->school_id = 1;
        $this->lesson->academic_id = 1;
        $this->lesson->active_status = 1;
        $this->lesson->user_id = $this->user->id;
        $this->lesson->save();

        $this->routine = new SmClassRoutineUpdate();
        $this->routine->class_id = $this->class->id;
        $this->routine->section_id = $this->section->id;
        $this->routine->subject_id = $this->subject->id;
        $this->routine->teacher_id = $this->teacher->id;
        $this->routine->day = 'Monday';
        $this->routine->start_time = '09:00:00';
        $this->routine->end_time = '10:00:00';
        $this->routine->room_id = $this->classRoom->id;
        $this->routine->academic_id = 1;
        $this->routine->school_id = 1;
        $this->routine->active_status = 1;
        $this->routine->save();

        $this->lessonPlanner = new LessonPlanner();
        $this->lessonPlanner->day = 'Monday';
        $this->lessonPlanner->lesson_id = $this->lesson->id;
        $this->lessonPlanner->lesson_detail_id = $this->lesson->id;
        $this->lessonPlanner->teacher_id = $this->teacher->id;
        $this->lessonPlanner->subject_id = $this->subject->id;
        $this->lessonPlanner->class_id = $this->class->id;
        $this->lessonPlanner->section_id = $this->section->id;
        $this->lessonPlanner->routine_id = $this->routine->id;
        $this->lessonPlanner->lesson_date = now()->toDateString();
        $this->lessonPlanner->teaching_method = 'Interactive';
        $this->lessonPlanner->general_objectives = 'Learn algebra';
        $this->lessonPlanner->created_by = $this->user->id;
        $this->lessonPlanner->school_id = 1;
        $this->lessonPlanner->academic_id = 1;
        $this->lessonPlanner->save();

        $weekend = new SmWeekend();
        $weekend->name = 'Saturday';
        $weekend->order = 1;
        $weekend->active_status = 1;
        $weekend->school_id = 1;
        $weekend->save();

        $classTime = new SmClassTime();
        $classTime->type = 'class';
        $classTime->period = '1st Period';
        $classTime->start_time = '09:00:00';
        $classTime->end_time = '10:00:00';
        $classTime->academic_id = 1;
        $classTime->school_id = 1;
        $classTime->save();

        $generalSettings = new SmGeneralSettings();
        $generalSettings->school_name = 'Test School';
        $generalSettings->week_start_id = $weekend->id;
        $generalSettings->sub_topic_enable = 1;
        $generalSettings->school_id = 1;
        $generalSettings->save();
    }

    public function test_index_loads_successfully(): void
    {
        $response = $this->get('/lesson/lesson-plan');
        $response->assertStatus(200);
    }

    public function test_index_handles_exception_gracefully(): void
    {
        $response = $this->get('/lesson/lesson-plan?invalid_param=test');
        $response->assertStatus(200);
    }

    public function test_search_teacher_lesson_plan_loads_successfully(): void
    {
        $response = $this->get("/lesson/lesson-plan/{$this->teacher->id}");
        $response->assertStatus(200);
    }

    public function test_search_teacher_lesson_plan_handles_exception(): void
    {
        $response = $this->get('/lesson/lesson-plan/999');
        $response->assertStatus(200);
    }

    public function test_lesson_planner_search_requires_teacher(): void
    {
        $response = $this->from('/lesson/lesson-plan')
            ->post('/lesson/lesson-plan', []);
        
        $response->assertStatus(302);
        $response->assertSessionHasErrors(['teacher']);
    }

    public function test_lesson_planner_search_redirects_with_valid_teacher(): void
    {
        $response = $this->post('/lesson/lesson-plan', [
            'teacher' => $this->teacher->id,
        ]);
        
        $response->assertStatus(302);
        $response->assertRedirect("/lesson/lesson-plan/{$this->teacher->id}");
    }

    public function test_lesson_planner_search_handles_exception(): void
    {
        $response = $this->from('/lesson/lesson-plan')
            ->post('/lesson/lesson-plan', [
                'teacher' => 'invalid_id',
            ]);
        
        $response->assertStatus(302);
    }

    public function test_lesson_planner_lesson_loads_form(): void
    {
        $response = $this->get("/lesson/lesson-plan-lesson/Monday/{$this->teacher->id}/{$this->routine->id}/" . now()->toDateString());
        $response->assertStatus(200);
    }

    public function test_lesson_planner_lesson_with_invalid_routine(): void
    {
        $response = $this->get("/lesson/lesson-plan-lesson/Monday/{$this->teacher->id}/999/" . now()->toDateString());
        $response->assertRedirect();
    }

    public function test_add_new_lesson_plan_creates_successfully(): void
    {
        Storage::fake('public');
        
        $payload = [
            'day' => 'Monday',
            'lesson' => $this->lesson->id,
            'customize' => 'no',
            'topic' => 1,
            'sub_topic' => 'Introduction',
            'youtube_link' => 'https://youtube.com/watch?v=test',
            'photo' => UploadedFile::fake()->create('document.pdf', 100),
            'teaching_method' => 'Interactive Learning',
            'general_Objectives' => 'Understand basic concepts',
            'previous_knowledge' => 'Basic arithmetic',
            'comprehensive_Questions' => 'What is algebra?',
            'zoom_setup' => 'yes',
            'presentation' => 'yes',
            'note' => 'Additional notes',
            'lesson_date' => now()->toDateString(),
            'teacher_id' => $this->teacher->id,
            'subject_id' => $this->subject->id,
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'routine_id' => $this->routine->id,
        ];

        $response = $this->post('/lesson/add-new-lesson-plan', $payload);
        $response->assertStatus(302);

        $this->assertDatabaseHas('lesson_planners', [
            'teacher_id' => $this->teacher->id,
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'subject_id' => $this->subject->id,
            'lesson_detail_id' => $this->lesson->id,
            'teaching_method' => 'Interactive Learning',
        ]);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
    }
}