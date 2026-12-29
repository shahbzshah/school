<?php

namespace Tests\Feature;

use App\Models\SmAssignSubject;
use App\Models\SmClass;
use App\Models\SmClassRoom;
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

class SmLessonControllerTest extends TestCase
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
    protected $assignSubject;
    protected $classRoom;

    protected function setUp(): void
    {
        parent::setUp();

        // Create admin user
        $this->adminUser = User::create([
            'role_id' => 1,
            'school_id' => 1,
            'full_name' => 'Admin User',
            'email' => 'admin@example.com',
            'username' => 'admin@example.com',
            'password' => Hash::make('password'),
        ]);

        // Create teacher user
        $this->teacherUser = User::create([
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

        $this->seedAcademicData();
    }

    protected function seedAcademicData(): void
    {
        // Create admin staff
        $adminStaff = new SmStaff();
        $adminStaff->user_id = $this->adminUser->id;
        $adminStaff->role_id = 1;
        $adminStaff->school_id = 1;
        $adminStaff->active_status = 1;
        $adminStaff->full_name = 'Admin User';
        $adminStaff->staff_no = 'ADMIN001';
        $adminStaff->save();

        // Create teacher staff
        $this->teacher = new SmStaff();
        $this->teacher->user_id = $this->teacherUser->id;
        $this->teacher->role_id = 4;
        $this->teacher->school_id = 1;
        $this->teacher->active_status = 1;
        $this->teacher->full_name = 'Teacher User';
        $this->teacher->staff_no = 'TEA001';
        $this->teacher->save();

        // Create class
        $this->class = new SmClass();
        $this->class->class_name = 'Test Class';
        $this->class->school_id = 1;
        $this->class->academic_id = 1;
        $this->class->active_status = 1;
        $this->class->save();

        // Create section
        $this->section = new SmSection();
        $this->section->section_name = 'A';
        $this->section->school_id = 1;
        $this->section->academic_id = 1;
        $this->section->active_status = 1;
        $this->section->save();

        // Create subject
        $this->subject = new SmSubject();
        $this->subject->subject_name = 'Mathematics';
        $this->subject->subject_code = 'MATH001';
        $this->subject->subject_type = 1;
        $this->subject->school_id = 1;
        $this->subject->academic_id = 1;
        $this->subject->active_status = 1;
        $this->subject->save();

        // Create assign subject
        $this->assignSubject = new SmAssignSubject();
        $this->assignSubject->class_id = $this->class->id;
        $this->assignSubject->section_id = $this->section->id;
        $this->assignSubject->subject_id = $this->subject->id;
        $this->assignSubject->teacher_id = $this->teacher->id;
        $this->assignSubject->school_id = 1;
        $this->assignSubject->academic_id = 1;
        $this->assignSubject->active_status = 1;
        $this->assignSubject->save();

        // Create classroom (for foreign key constraints)
        $this->classRoom = new SmClassRoom();
        $this->classRoom->room_no = '101';
        $this->classRoom->capacity = 40;
        $this->classRoom->school_id = 1;
        $this->classRoom->academic_id = 1;
        $this->classRoom->active_status = 1;
        $this->classRoom->save();

        // Create lesson
        $this->lesson = new SmLesson();
        $this->lesson->lesson_title = 'Sample Lesson';
        $this->lesson->class_id = $this->class->id;
        $this->lesson->section_id = $this->section->id;
        $this->lesson->subject_id = $this->subject->id;
        $this->lesson->school_id = 1;
        $this->lesson->academic_id = 1;
        $this->lesson->user_id = $this->user->id;
        $this->lesson->active_status = 1;
        $this->lesson->save();

        // Create general settings
        $generalSettings = new SmGeneralSettings();
        $generalSettings->school_name = 'Test School';
        $generalSettings->site_title = 'Test School Management';
        $generalSettings->school_code = 'TS001';
        $generalSettings->address = 'Test Address';
        $generalSettings->phone = '1234567890';
        $generalSettings->email = 'test@school.com';
        $generalSettings->school_id = 1;
        $generalSettings->session_id = 1;
        $generalSettings->academic_id = 1;
        $generalSettings->active_status = 1;
        $generalSettings->created_at = now();
        $generalSettings->updated_at = now();
        $generalSettings->save();
    }

    // Test storeLesson method
    public function test_store_lesson_creates_successfully(): void
    {
        $lessonData = [
            'class' => $this->class->id,
            'subject' => $this->subject->id,
            'lesson' => ['Introduction to Mathematics', 'Basic Algebra'],
        ];

        $response = $this->post('/lesson/lesson', $lessonData);
        
        $response->assertStatus(302);
        $response->assertRedirect();
    }

    public function test_store_lesson_validates_required_fields(): void
    {
        $response = $this->from('/lesson/lesson')->post('/lesson/lesson', []);
        
        $response->assertStatus(302);
        $response->assertSessionHasErrors(['class', 'subject']);
    }

    public function test_store_lesson_validates_class_field(): void
    {
        $response = $this->from('/lesson/lesson')->post('/lesson/lesson', [
            'subject' => $this->subject->id,
            'lesson' => ['Test Lesson'],
        ]);
        
        $response->assertStatus(302);
        $response->assertSessionHasErrors(['class']);
    }

    public function test_store_lesson_validates_subject_field(): void
    {
        $response = $this->from('/lesson/lesson')->post('/lesson/lesson', [
            'class' => $this->class->id,
            'lesson' => ['Test Lesson'],
        ]);
        
        $response->assertStatus(302);
        $response->assertSessionHasErrors(['subject']);
    }

    public function test_store_lesson_with_single_lesson(): void
    {
        $lessonData = [
            'class' => $this->class->id,
            'subject' => $this->subject->id,
            'lesson' => ['Single Lesson Title'],
        ];

        $response = $this->post('/lesson/lesson', $lessonData);
        
        $response->assertStatus(302);
    }

    // Test updateLesson method
    public function test_update_lesson_successfully(): void
    {
        $updateData = [
            'lesson_detail_id' => [$this->lesson->id],
            'lesson' => ['Updated Lesson Title'],
            'shift' => null,
        ];

        $response = $this->post('/lesson/lesson-update', $updateData);
        
        $response->assertStatus(302);
    }

    public function test_update_lesson_adds_new_lessons(): void
    {
        $updateData = [
            'lesson_detail_id' => [$this->lesson->id],
            'lesson' => ['Updated Lesson Title', 'New Lesson Title'],
            'shift' => null,
        ];

        $response = $this->post('/lesson/lesson-update', $updateData);
        
        $response->assertStatus(302);
    }

    public function test_update_lesson_handles_exception(): void
    {
        $updateData = [
            'lesson_detail_id' => [999], // Non-existent ID
            'lesson' => ['Test Lesson'],
        ];

        $response = $this->post('/lesson/lesson-update', $updateData);
        
        $response->assertStatus(302);
        $response->assertRedirect();
    }

    // Test destroyLesson method
    public function test_destroy_lesson_returns_lesson(): void
    {
        $response = $this->post('/lesson/lesson-delete', ['id' => $this->lesson->id]);
        
        $response->assertStatus(200);
    }

    public function test_destroy_lesson_with_invalid_id(): void
    {
        $response = $this->post('/lesson/lesson-delete', ['id' => 999]);
        
        $response->assertStatus(200);
    }

    // Test lessonListAjax method
    public function test_lesson_list_ajax_returns_data(): void
    {
        $response = $this->get('/lesson/get-all-ajax');
        
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'DT_RowIndex',
                    'lesson_name',
                    'action',
                ]
            ]
        ]);
    }

    public function test_lesson_list_ajax_with_teacher_role(): void
    {
        $this->actingAs($this->teacherUser);

        $response = $this->get('/lesson/get-all-ajax');
        
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'DT_RowIndex',
                    'lesson_name',
                    'action',
                ]
            ]
        ]);
    }

    public function test_lesson_list_ajax_handles_non_ajax_request(): void
    {
        $response = $this->get('/lesson/get-all-ajax', ['HTTP_X-Requested-With' => 'XMLHttpRequest']);
        
        $response->assertStatus(200);
    }

    // Edge cases and error handling
    public function test_store_lesson_with_empty_lesson_array(): void
    {
        $lessonData = [
            'class' => $this->class->id,
            'subject' => $this->subject->id,
            'lesson' => [],
        ];

        $response = $this->post('/lesson/lesson', $lessonData);
        
        $response->assertStatus(302);
        // The fixture lesson remains; the empty request must not add another one.
        $this->assertEquals(1, SmLesson::count());
    }

    public function test_store_lesson_with_invalid_class_id(): void
    {
        $lessonData = [
            'class' => 999,
            'subject' => $this->subject->id,
            'lesson' => ['Test Lesson'],
        ];

        $response = $this->post('/lesson/lesson', $lessonData);
        
        $response->assertStatus(302);
        $response->assertRedirect();
    }

    public function test_store_lesson_with_invalid_subject_id(): void
    {
        $lessonData = [
            'class' => $this->class->id,
            'subject' => 999,
            'lesson' => ['Test Lesson'],
        ];

        $response = $this->post('/lesson/lesson', $lessonData);
        
        $response->assertStatus(302);
        $response->assertRedirect();
    }

    public function test_update_lesson_with_empty_lesson_detail_ids(): void
    {
        $updateData = [
            'lesson_detail_id' => [],
            'lesson' => ['New Lesson'],
        ];

        $response = $this->post('/lesson/lesson-update', $updateData);
        
        $response->assertStatus(302);
        $response->assertRedirect();
    }

    public function test_lesson_list_ajax_returns_null_for_non_ajax(): void
    {
        // Make regular HTTP request (not AJAX)
        $response = $this->get('/lesson/get-all-ajax', ['HTTP_Accept' => 'text/html']);
        
        $response->assertStatus(200);
    }

    // Test lesson creation with multiple sections
    public function test_store_lesson_creates_for_multiple_sections(): void
    {
        // Create another section
        $section2 = new SmSection();
        $section2->section_name = 'B';
        $section2->school_id = 1;
        $section2->academic_id = 1;
        $section2->active_status = 1;
        $section2->save();

        // Create assignment for second section
        $assignSubject2 = new SmAssignSubject();
        $assignSubject2->class_id = $this->class->id;
        $assignSubject2->section_id = $section2->id;
        $assignSubject2->subject_id = $this->subject->id;
        $assignSubject2->teacher_id = $this->teacher->id;
        $assignSubject2->school_id = 1;
        $assignSubject2->academic_id = 1;
        $assignSubject2->active_status = 1;
        $assignSubject2->save();

        $lessonData = [
            'class' => $this->class->id,
            'subject' => $this->subject->id,
            'lesson' => ['Multi-Section Lesson'],
        ];

        $response = $this->post('/lesson/lesson', $lessonData);
        
        $response->assertStatus(302);
    }
}


