<?php

namespace Tests\Feature;

use App\User;
use App\Models\SmClass;
use App\Models\SmHomework;
use App\Models\SmStaff;
use App\Models\SmStudent;
use App\Models\SmAssignSubject;
use App\Models\SmHomeworkStudent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Tests\TestCase;

class SmHomeworkControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;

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

    public function test_homework_list_returns_view_for_teacher_and_admin()
    {
        $class = SmClass::factory()->create(['school_id' => Auth::user()->school_id, 'active_status' => 1]);
        $response = $this->get(route('homework-list'));
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.homework.homeworkList');
    }

    public function test_search_homework_requires_class_id_when_university_module_disabled()
    {
        $response = $this->post(route('homework-list-search'), [
            // missing 'class_id'
        ]);
        $response->assertSessionHasErrors('class_id');
    }

    public function test_search_homework_returns_view_with_valid_data()
    {
        $class = SmClass::factory()->create(['school_id' => Auth::user()->school_id, 'active_status' => 1]);
        $response = $this->post(route('homework-list-search'), [
            'class_id' => $class->id,
            'subject_id' => 1,
            'section_id' => 1,
        ]);
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.homework.homeworkList');
    }

    public function test_add_homework_returns_view()
    {
        $class = SmClass::factory()->create(['school_id' => Auth::user()->school_id, 'active_status' => 1]);
        $response = $this->get(route('add-homeworks'));
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.homework.addHomework');
    }

    public function test_save_homework_data_creates_homework_with_required_fields()
    {
        // Create class
        $class = \App\Models\SmClass::factory()->create([
            'school_id' => Auth::user()->school_id,
            'active_status' => 1,
        ]);

        // Create section (fixes the foreign key error)
        $section = \App\Models\SmSection::factory()->create([
            'school_id' => Auth::user()->school_id,
            'active_status' => 1,
        ]);

        $subject = new \App\Models\SmSubject();
        $subject->subject_name = 'Math';
        $subject->subject_type = 1;
        $subject->school_id = Auth::user()->school_id;
        $subject->save();

       

        // Create fake uploaded file
        $file = \Illuminate\Http\UploadedFile::fake()->create('test.pdf');

        // Perform request
        $response = $this->post(route('saveHomeworkData'), [
            'class_id' => $class->id,
            'section_id' => [$section->id],
            'subject_id' => $subject->id,
            'homework_date' => '2025-10-01',
            'submission_date' => '2025-10-10',
            'marks' => 50,
            'description' => 'Test homework',
            'homework_file' => [$file],
        ]);

        // Assertions
        $response->assertRedirect('homework-list');
        $this->assertDatabaseHas('sm_homeworks', [
            'description' => 'Test homework',
            'class_id' => $class->id,
        ]);
    }


    public function test_save_homework_data_missing_required_fields_fails()
    {
        $response = $this->post(route('saveHomeworkData'), [
            // missing required fields
        ]);
        $response->assertSessionHasErrors();
    }

    public function test_evaluation_homework_returns_view_with_students()
    {
        $class = SmClass::factory()->create(['school_id' => Auth::user()->school_id, 'active_status' => 1]);

        $section = \App\Models\SmSection::factory()->create([
            'school_id' => Auth::user()->school_id,
            'active_status' => 1,
        ]);

        $subject = new \App\Models\SmSubject();
        $subject->subject_name = 'Math';
        $subject->subject_type = 1;
        $subject->school_id = Auth::user()->school_id;
        $subject->save();

        $homework = SmHomework::create([
            'class_id' => $class->id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'homework_date' => '2025-10-01',
            'submission_date' => '2025-10-10',
            'marks' => 50,
            'description' => 'Test homework',
            'school_id' => 1,
        ]);
        $response = $this->get(route('evaluation-homework', [$class->id, $section->id, $homework->id]));
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.homework.evaluationHomework');
    }

    public function test_save_homework_evaluation_data_with_students()
    {
        $class = SmClass::factory()->create(['school_id' => Auth::user()->school_id, 'active_status' => 1]);

        $section = \App\Models\SmSection::factory()->create([
            'school_id' => Auth::user()->school_id,
            'active_status' => 1,
        ]);

        $subject = new \App\Models\SmSubject();
        $subject->subject_name = 'Math';
        $subject->subject_type = 1;
        $subject->school_id = Auth::user()->school_id;
        $subject->save();

        $homework = SmHomework::create([
            'class_id' => $class->id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'homework_date' => '2025-10-01',
            'submission_date' => '2025-10-10',
            'marks' => 50,
            'description' => 'Test homework',
            'school_id' => 1,
        ]);
        
        $studentUser = User::factory()->create([
            'role_id' => 2,
            'school_id' => $this->user->school_id,
        ]);

        $student = SmStudent::factory()->create([
            'user_id' => $studentUser->id,
            'academic_id' => 1,
            'dormitory_id' => null,
            'room_id' => null,
            'vechile_id' => null,
            'student_category_id' => null,
            'session_id' => null,
            'bloodgroup_id' => null,
            'religion_id' => null,
            'role_id' => null,
            'gender_id' => null,
        ]);

        $response = $this->post(route('save-homework-evaluation-data'), [
            'homework_id' => $homework->id,
            'student_id' => [$student->id],
            'marks' => [100],
            'teacher_comments' => [$student->id => 'Great work'],
            'homework_status' => [$student->id => 'C'],
        ]);
        $response->assertRedirect('homework-list');
        $this->assertDatabaseHas('sm_homework_students', ['student_id' => $student->id, 'homework_id' => $homework->id]);
    }

    public function test_save_homework_evaluation_data_without_students_fails()
    {
        $response = $this->post(route('save-homework-evaluation-data'), [
            // missing student_id
        ]);
        $response->assertRedirect();
        Session::has('errors');
    }

    public function test_homework_edit_returns_view_with_data()
    {
        $class = SmClass::factory()->create(['school_id' => Auth::user()->school_id, 'active_status' => 1]);

        $section = \App\Models\SmSection::factory()->create([
            'school_id' => Auth::user()->school_id,
            'active_status' => 1,
        ]);

        $subject = new \App\Models\SmSubject();
        $subject->subject_name = 'Math';
        $subject->subject_type = 1;
        $subject->school_id = Auth::user()->school_id;
        $subject->save();
        

        $homework = SmHomework::create([
            'class_id' => $class->id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'homework_date' => '2025-10-01',
            'submission_date' => '2025-10-10',
            'marks' => 50,
            'description' => 'Test homework',
            'school_id' => 1,
        ]);
        $response = $this->get(route('homework_edit', [$homework->id]));
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.homework.homeworkEdit');
        $response->assertViewHas('homeworkList', $homework);
    }

    public function test_homework_update_updates_homework_data()
    {
        $class = SmClass::factory()->create(['school_id' => Auth::user()->school_id, 'active_status' => 1]);

        $section = \App\Models\SmSection::factory()->create([
            'school_id' => Auth::user()->school_id,
            'active_status' => 1,
        ]);

        $subject = new \App\Models\SmSubject();
        $subject->subject_name = 'Math';
        $subject->subject_type = 1;
        $subject->school_id = Auth::user()->school_id;
        $subject->save();

        $homework = SmHomework::create([
            'class_id' => $class->id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'homework_date' => '2025-10-01',
            'submission_date' => '2025-10-10',
            'marks' => 50,
            'description' => 'Old homework',
            'school_id' => 1,
        ]);
        $response = $this->post(route('homework_update'), [
            'id' => $homework->id,
            'class_id' => $class->id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'homework_date' => '2025-10-02',
            'submission_date' => '2025-10-12',
            'marks' => 55,
            'description' => 'Updated homework'
        ]);
        $response->assertRedirect('homework-list');
        $this->assertDatabaseHas('sm_homeworks', ['id' => $homework->id, 'description' => 'Updated homework']);
    }

    public function test_downloads_uploaded_content_for_admin()
    {
        // Setup homework content
        $homework = \App\Models\SmHomework::create([
            'school_id' => 1,
            'homework_date' => now(),
            'submission_date' => now()->addDays(7),
            'description' => 'Test Download',
        ]);
        $studentUser = User::factory()->create([
            'role_id' => 2,
            'school_id' => $this->user->school_id,
        ]);

        $student = SmStudent::factory()->create([
            'user_id' => $studentUser->id,
            'academic_id' => 1,
            'dormitory_id' => null,
            'room_id' => null,
            'vechile_id' => null,
            'student_category_id' => null,
            'session_id' => null,
            'bloodgroup_id' => null,
            'religion_id' => null,
            'role_id' => null,
            'gender_id' => null,
        ]);

        $home_content = new \App\Models\SmUploadHomeworkContent();
        $home_content->homework_id = $homework->id;
        $home_content->student_id = $student->id;
        $home_content->file = json_encode([public_path('uploads/homeworkcontent/681b6b7bdc1e7_1746627451.png')]);
        $home_content->save();

        // Create file
        file_put_contents(public_path('uploads/homeworkcontent/681b6b7bdc1e7_1746627451.png'), 'Test file content');
        $response = $this->get(route('download-uploaded-content-admin', [$homework->id, $student->id]));
        $response->assertStatus(200);
        unlink(public_path('uploads/homeworkcontent/681b6b7bdc1e7_1746627451.png'));
    }

    public function test_displays_evaluation_homework_view()
    {
        $class = SmClass::factory()->create(['school_id' => Auth::user()->school_id, 'active_status' => 1]);

        $section = \App\Models\SmSection::factory()->create([
            'school_id' => Auth::user()->school_id,
            'active_status' => 1,
        ]);

        $subject = new \App\Models\SmSubject();
        $subject->subject_name = 'Math';
        $subject->subject_type = 1;
        $subject->school_id = Auth::user()->school_id;
        $subject->save();

        $homework = SmHomework::create([
            'class_id' => $class->id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'homework_date' => '2025-10-01',
            'submission_date' => '2025-10-10',
            'marks' => 50,
            'description' => 'Old homework',
            'school_id' => 1,
        ]);

        $studentUser = User::factory()->create([
            'role_id' => 2,
            'school_id' => $this->user->school_id,
        ]);

        $student = SmStudent::factory()->create([
            'user_id' => $studentUser->id,
            'academic_id' => 1,
            'dormitory_id' => null,
            'room_id' => null,
            'vechile_id' => null,
            'student_category_id' => null,
            'session_id' => null,
            'bloodgroup_id' => null,
            'religion_id' => null,
            'role_id' => null,
            'gender_id' => null,
        ]);

        $response = $this->get(route('evaluation-homework', [$class->id, $section->id, $homework->id]));
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.homework.evaluationHomework');
    }

    public function test_saves_homework_evaluation_data()
    {
        $homework = SmHomework::create([
            'homework_date' => '2025-10-01',
            'submission_date' => '2025-10-10',
            'marks' => 50,
            'description' => 'Old homework',
            'school_id' => 1,
        ]);

        $studentUser = User::factory()->create([
            'role_id' => 2,
            'school_id' => $this->user->school_id,
        ]);

        $student = SmStudent::factory()->create([
            'user_id' => $studentUser->id,
            'academic_id' => 1,
            'dormitory_id' => null,
            'room_id' => null,
            'vechile_id' => null,
            'student_category_id' => null,
            'session_id' => null,
            'bloodgroup_id' => null,
            'religion_id' => null,
            'role_id' => null,
            'gender_id' => null,
        ]);

        $response = $this->post(route('save-homework-evaluation-data'), [
            'homework_id' => $homework->id,
            'student_id' => [$student->id],
            'marks' => [100],
            'teacher_comments' => [$student->id => 'Good job'],
            'homework_status' => [$student->id => 'C'],
        ]);
        $response->assertRedirect('homework-list');
        $this->assertDatabaseHas('sm_homework_students', [
            'student_id' => $student->id,
            'homework_id' => $homework->id,
        ]);
    }

    public function test_displays_evaluation_report_view()
    {
        $response = $this->get(route('evaluation-report'));
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.reports.evaluation');
    }

    public function test_downloads_evaluation_document()
    {
        // Create file
        file_put_contents(public_path('uploads/homeworkcontent/681b6b7bdc1e7_1746627451.png'), 'Eval content');
        $response = $this->get(route('evaluation-document-download', ['681b6b7bdc1e7_1746627451.png']));
        $response->assertStatus(200);
        unlink(public_path('uploads/homeworkcontent/681b6b7bdc1e7_1746627451.png'));
    }

    public function test_searches_evaluation_report_with_required_fields()
    {
        $class = SmClass::factory()->create(['school_id' => Auth::user()->school_id, 'active_status' => 1]);

        $section = \App\Models\SmSection::factory()->create([
            'school_id' => Auth::user()->school_id,
            'active_status' => 1,
        ]);

        $subject = new \App\Models\SmSubject();
        $subject->subject_name = 'Math';
        $subject->subject_type = 1;
        $subject->school_id = Auth::user()->school_id;
        $subject->save();

        $response = $this->post(route('search-evaluation'), [
            'class_id' => $class->id,
            'subject_id' => $subject->id,
        ]);
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.reports.evaluation');
    }

    public function test_displays_homework_report_view()
    {
        $response = $this->get(route('homework-report'));
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.homework.homework_report');
    }

    public function test_searches_homework_report_with_required_fields()
    {
        $class = SmClass::factory()->create(['school_id' => Auth::user()->school_id, 'active_status' => 1]);

        $section = \App\Models\SmSection::factory()->create([
            'school_id' => Auth::user()->school_id,
            'active_status' => 1,
        ]);

        $subject = new \App\Models\SmSubject();
        $subject->subject_name = 'Math';
        $subject->subject_type = 1;
        $subject->school_id = Auth::user()->school_id;
        $subject->save();

        // $assign_subject = \App\Models\SmAssignSubject::create(['class_id' => $class->id, 'section_id' => $section->id, 'subject_id' => $subject->id]);
        $response = $this->get(route('homework-report-search', [
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'section_id' => $section->id,
        ]));
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.homework.homework_report');
    }

    public function test_views_individual_homework_report()
    {
        $class = SmClass::factory()->create(['school_id' => Auth::user()->school_id, 'active_status' => 1]);

        $section = \App\Models\SmSection::factory()->create([
            'school_id' => Auth::user()->school_id,
            'active_status' => 1,
        ]);

        $subject = new \App\Models\SmSubject();
        $subject->subject_name = 'Math';
        $subject->subject_type = 1;
        $subject->school_id = Auth::user()->school_id;
        $subject->save();

        $homework = SmHomework::create([
            'class_id' => $class->id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'homework_date' => '2025-10-01',
            'submission_date' => '2025-10-10',
            'marks' => 50,
            'description' => 'Old homework',
            'school_id' => 1,
        ]);

        $studentUser = User::factory()->create([
            'role_id' => 2,
            'school_id' => $this->user->school_id,
        ]);

        $student = SmStudent::factory()->create([
            'user_id' => $studentUser->id,
            'academic_id' => 1,
            'dormitory_id' => null,
            'room_id' => null,
            'vechile_id' => null,
            'student_category_id' => null,
            'session_id' => null,
            'bloodgroup_id' => null,
            'religion_id' => null,
            'role_id' => null,
            'gender_id' => null,
        ]);

        $response = $this->get(route('homework-report-view', [$student->id, $class->id, $section->id, $homework->id]));
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.homework.homeworkView');
    }

}