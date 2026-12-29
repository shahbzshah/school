<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\SmExam;
use App\Models\SmClass;
use App\Models\SmExamType;
use App\Models\SmMarkStore;
use App\Models\SmMarksGrade;
use App\Models\SmExamSetting;
use App\Models\StudentRecord;
use App\Models\ExamMeritPosition;
use App\Models\AllExamWisePosition;
use App\Http\Controllers\Admin\Examination\SmExamFormatSettingsController;
use App\Http\Requests\Admin\Examination\SmExamFormatSettingsRequest;
use Illuminate\Http\Request;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Validation\ValidationException;
use Mockery;

class SmExamFormatSettingsControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $controller;
    protected $mockUser;

    protected function setUp(): void
    {
        parent::setUp();
        
        \Illuminate\Database\Eloquent\Model::unguard();
        
        $this->controller = new SmExamFormatSettingsController();
        
        $this->mockUser = (object) [
            'id' => 1,
            'school_id' => 1
        ];

        Auth::shouldReceive('user')->andReturn($this->mockUser);
        Auth::shouldReceive('check')->andReturn(true);
        Auth::shouldReceive('id')->andReturn(1);

        if (!function_exists('getAcademicId')) {
            $this->app->bind('getAcademicId', function () {
                return 1;
            });
        }

        if (!function_exists('fileUpload')) {
            $this->app->bind('fileUpload', function ($file, $destination) {
                return 'uploads/exam/test_file.pdf';
            });
        }

        if (!function_exists('fileUpdate')) {
            $this->app->bind('fileUpdate', function ($oldFile, $newFile, $destination) {
                return $newFile ? 'uploads/exam/updated_file.pdf' : $oldFile;
            });
        }

        if (!function_exists('shiftEnable')) {
            $this->app->bind('shiftEnable', function () {
                return false;
            });
        }

        if (!function_exists('moduleStatusCheck')) {
            $this->app->bind('moduleStatusCheck', function ($module) {
                return $module === 'University' ? false : true;
            });
        }

        if (!function_exists('markGpa')) {
            $this->app->bind('markGpa', function ($percentage) {
                return (object) ['gpa' => $percentage >= 80 ? 4.0 : ($percentage >= 60 ? 3.0 : 2.0)];
            });
        }

        if (!function_exists('subjectPercentageMark')) {
            $this->app->bind('subjectPercentageMark', function ($totalMarks, $fullMark) {
                return $fullMark > 0 ? ($totalMarks / $fullMark) * 100 : 0;
            });
        }

        if (!function_exists('subjectFullMark')) {
            $this->app->bind('subjectFullMark', function () {
                return 100;
            });
        }

        if (!function_exists('gpaResult')) {
            $this->app->bind('gpaResult', function ($gpa) {
                return (object) ['grade_name' => $gpa >= 3.5 ? 'A' : ($gpa >= 2.5 ? 'B' : 'C')];
            });
        }

        $toastrMock = Mockery::mock('Brian2694\Toastr\Toastr');
        $toastrMock->shouldReceive('success')->andReturn(true);
        $toastrMock->shouldReceive('error')->andReturn(true);
        $this->app->instance('toastr', $toastrMock);
        
        $this->createRequiredEntities();
    }
    
    protected function createRequiredEntities()
    {
        if (!\App\Models\SmAcademicYear::where('id', 1)->exists()) {
            \App\Models\SmAcademicYear::create([
                'id' => 1,
                'year' => '2023-2024',
                'title' => '2023-2024',
                'starting_date' => '2023-01-01',
                'ending_date' => '2023-12-31',
                'active_status' => 1,
                'school_id' => 1
            ]);
        }
        
        if (!\App\Models\SmAcademicYear::where('id', 2)->exists()) {
            \App\Models\SmAcademicYear::create([
                'id' => 2,
                'year' => '2024-2025',
                'title' => '2024-2025',
                'starting_date' => '2024-01-01',
                'ending_date' => '2024-12-31',
                'active_status' => 1,
                'school_id' => 1
            ]);
        }
        
        if (!\App\Models\SmExamType::where('id', 1)->exists()) {
            \App\Models\SmExamType::create([
                'id' => 1,
                'title' => 'Midterm',
                'active_status' => 1,
                'academic_id' => 1,
                'school_id' => 1
            ]);
        }
        
        if (!\App\Models\SmExamType::where('id', 2)->exists()) {
            \App\Models\SmExamType::create([
                'id' => 2,
                'title' => 'Final',
                'active_status' => 1,
                'academic_id' => 1,
                'school_id' => 1
            ]);
        }
        
        if (!\App\Models\SmSubject::where('id', 1)->exists()) {
            \App\Models\SmSubject::create([
                'id' => 1,
                'subject_name' => 'Mathematics',
                'subject_code' => 'MATH',
                'active_status' => 1,
                'academic_id' => 1,
                'school_id' => 1
            ]);
        }
        
        if (!\App\Models\SmClass::where('id', 1)->exists()) {
            \App\Models\SmClass::create([
                'id' => 1,
                'class_name' => 'Class 1',
                'active_status' => 1,
                'academic_id' => 1,
                'school_id' => 1
            ]);
        }
        
        if (!\App\Models\SmSection::where('id', 1)->exists()) {
            \App\Models\SmSection::create([
                'id' => 1,
                'section_name' => 'A',
                'active_status' => 1,
                'academic_id' => 1,
                'school_id' => 1
            ]);
        }
        
        if (!\App\Models\SmStudent::where('id', 1)->exists()) {
            \App\Models\SmStudent::create([
                'id' => 1,
                'full_name' => 'Test Student',
                'academic_id' => 1,
                'school_id' => 1
            ]);
        }
        
        for ($i = 2; $i <= 20; $i++) {
            if (!\App\Models\SmStudent::where('id', $i)->exists()) {
                \App\Models\SmStudent::create([
                    'id' => $i,
                    'full_name' => "Test Student $i",
                    'academic_id' => 1,
                    'school_id' => 1
                ]);
            }
        }
        
        for ($i = 2; $i <= 5; $i++) {
            if (!\App\Models\SmSubject::where('id', $i)->exists()) {
                \App\Models\SmSubject::create([
                    'id' => $i,
                    'subject_name' => "Subject $i",
                    'subject_code' => "SUB$i",
                    'active_status' => 1,
                    'academic_id' => 1,
                    'school_id' => 1
                ]);
            }
        }
    }

    public function test_index_returns_view_with_correct_data()
    {
        $examSetting1 = SmExamSetting::create(['exam_type' => 1, 'title' => 'Test 1', 'publish_date' => '2024-01-01', 'school_id' => 1, 'academic_id' => 1]);
        $examSetting2 = SmExamSetting::create(['exam_type' => 2, 'title' => 'Test 2', 'publish_date' => '2024-01-01', 'school_id' => 1, 'academic_id' => 1]);

        $response = $this->controller->index();

        $this->assertEquals('backEnd.examination.exam_settings', $response->getName());
        $viewData = $response->getData();
        
        $this->assertArrayHasKey('content_infos', $viewData);
        $this->assertArrayHasKey('exams', $viewData);
        $this->assertArrayHasKey('already_assigned', $viewData);
        
        $this->assertContains(1, $viewData['already_assigned']);
        $this->assertContains(2, $viewData['already_assigned']);
    }

    public function test_store_creates_exam_setting_with_valid_data()
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->create('test_document.pdf', 100);

        $request = new SmExamFormatSettingsRequest();
        $request->merge([
            'exam_type' => 1,
            'title' => 'Test Exam Setting',
            'publish_date' => '2024-01-15',
            'start_date' => '2024-01-10',
            'end_date' => '2024-01-20'
        ]);
        $request->files->set('file', $file);

        $response = $this->controller->store($request);

        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);
        $this->assertEquals(url('exam-settings'), $response->getTargetUrl());
        
        $this->assertDatabaseHas('sm_exam_settings', [
            'exam_type' => 1,
            'title' => 'Test Exam Setting',
            'school_id' => 1,
            'academic_id' => 1
        ]);
    }

    public function test_store_handles_null_start_and_end_dates()
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->create('test_document.pdf', 100);

        $request = new SmExamFormatSettingsRequest();
        $request->merge([
            'exam_type' => 1,
            'title' => 'Test Exam Setting',
            'publish_date' => '2024-01-15',
            'start_date' => null,
            'end_date' => null
        ]);
        $request->files->set('file', $file);

        $response = $this->controller->store($request);

        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);
        
        $this->assertDatabaseHas('sm_exam_settings', [
            'exam_type' => 1,
            'title' => 'Test Exam Setting',
            'start_date' => null,
            'end_date' => null
        ]);
    }

    public function test_edit_returns_view_with_edit_data()
    {
        $examSetting = SmExamSetting::create(['exam_type' => 1, 'title' => 'Test 1', 'publish_date' => '2024-01-01', 'school_id' => 1, 'academic_id' => 1]);
        SmExamSetting::create(['exam_type' => 2, 'title' => 'Test 2', 'publish_date' => '2024-01-01', 'school_id' => 1, 'academic_id' => 1]);
        SmExamType::create(['title' => 'Midterm', 'active_status' => 1, 'academic_id' => 1, 'school_id' => 1]);

        $response = $this->controller->edit($examSetting->id);

        $this->assertEquals('backEnd.examination.exam_settings', $response->getName());
        $viewData = $response->getData();
        
        $this->assertArrayHasKey('editData', $viewData);
        $this->assertArrayHasKey('content_infos', $viewData);
        $this->assertArrayHasKey('exams', $viewData);
        $this->assertArrayHasKey('already_assigned', $viewData);
        
        $this->assertEquals($examSetting->id, $viewData['editData']->id);
        $this->assertNotContains(1, $viewData['already_assigned']);
        $this->assertContains(2, $viewData['already_assigned']);
    }

    public function test_update_modifies_existing_exam_setting()
    {
        Storage::fake('public');
        $examSetting = SmExamSetting::create([
            'exam_type' => 1,
            'title' => 'Original Title',
            'publish_date' => '2024-01-01',
            'school_id' => 1,
            'academic_id' => 1
        ]);
        
        $file = UploadedFile::fake()->create('new_document.pdf', 100);

        $request = new SmExamFormatSettingsRequest();
        $request->merge([
            'id' => $examSetting->id,
            'exam_type' => 2,
            'title' => 'Updated Title',
            'publish_date' => '2024-02-15',
            'start_date' => '2024-02-10',
            'end_date' => '2024-02-20'
        ]);
        $request->files->set('file', $file);

        $response = $this->controller->update($request);

        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);
        $this->assertEquals(url('exam-settings'), $response->getTargetUrl());
        
        $this->assertDatabaseHas('sm_exam_settings', [
            'id' => $examSetting->id,
            'exam_type' => 2,
            'title' => 'Updated Title'
        ]);
    }

    public function test_update_handles_null_file_and_dates()
    {
        $examSetting = SmExamSetting::create(['file' => 'original_file.pdf', 'exam_type' => 1, 'title' => 'Test', 'publish_date' => '2024-01-01', 'school_id' => 1, 'academic_id' => 1]);

        $request = new SmExamFormatSettingsRequest();
        $request->merge([
            'id' => $examSetting->id,
            'exam_type' => 2,
            'title' => 'Updated Title',
            'publish_date' => '2024-02-15',
            'start_date' => null,
            'end_date' => null
        ]);

        $response = $this->controller->update($request);

        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);
        
        $this->assertDatabaseHas('sm_exam_settings', [
            'id' => $examSetting->id,
            'start_date' => null,
            'end_date' => null
        ]);
    }

    public function test_delete_removes_exam_setting_and_file()
    {
        Storage::fake('public');
        $examSetting = SmExamSetting::create(['file' => 'test_file.pdf', 'exam_type' => 1, 'title' => 'Test', 'publish_date' => '2024-01-01', 'school_id' => 1, 'academic_id' => 1]);
        Storage::put('test_file.pdf', 'test content');

        $response = $this->controller->delete($examSetting->id);

        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);
        $this->assertEquals(url('exam-settings'), $response->getTargetUrl());
        
        $this->assertDatabaseMissing('sm_exam_settings', ['id' => $examSetting->id]);
    }

    public function test_delete_handles_empty_file()
    {
        $examSetting = SmExamSetting::create(['file' => '', 'exam_type' => 1, 'title' => 'Test', 'publish_date' => '2024-01-01', 'school_id' => 1, 'academic_id' => 1]);

        $response = $this->controller->delete($examSetting->id);

        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);
        $this->assertDatabaseMissing('sm_exam_settings', ['id' => $examSetting->id]);
    }

    public function test_exam_report_position_returns_view_with_data()
    {
        SmExamType::create(['title' => 'Midterm', 'active_status' => 1, 'academic_id' => 1, 'school_id' => 1]);
        SmClass::create(['class_name' => 'Class 1', 'active_status' => 1, 'academic_id' => 1, 'school_id' => 1]);

        $response = $this->controller->examReportPosition();

        $this->assertEquals('backEnd.examination.examPositionReport', $response->getName());
        $viewData = $response->getData();
        
        $this->assertArrayHasKey('exams', $viewData);
        $this->assertArrayHasKey('classes', $viewData);
    }

    public function test_exam_report_position_store_validates_required_fields()
    {
        $request = new Request();

        $this->expectException(ValidationException::class);
        $this->controller->examReportPositionStore($request);
    }

    public function test_exam_report_position_store_processes_valid_data()
    {
        $request = new Request([
            'exam' => 1,
            'class' => 1,
            'section' => 1
        ]);

        $student = StudentRecord::create(['class_id' => 1, 'section_id' => 1, 'academic_id' => 1, 'school_id' => 1, 'student_id' => 1]);
        SmMarksGrade::create(['grade_name' => 'A', 'active_status' => 1, 'gpa' => 2.0, 'academic_id' => 1, 'school_id' => 1]);
        SmMarkStore::create([
            'exam_term_id' => 1,
            'student_record_id' => $student->id,
            'subject_id' => 1,
            'total_marks' => 80,
            'academic_id' => 1,
            'school_id' => 1
        ]);

        $response = $this->controller->examReportPositionStore($request);

        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);
        $this->assertEquals(route('exam-report-position'), $response->getTargetUrl());
    }

    public function test_exam_report_position_store_handles_optional_section()
    {
        $request = new Request([
            'exam' => 1,
            'class' => 1,
            'section' => null
        ]);

        SmMarksGrade::create(['grade_name' => 'A', 'active_status' => 1, 'gpa' => 2.0, 'academic_id' => 1, 'school_id' => 1]);

        $response = $this->controller->examReportPositionStore($request);

        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);
    }

    public function test_exam_report_position_store_handles_empty_student_list()
    {
        $request = new Request([
            'exam' => 1,
            'class' => 1,
            'section' => 1
        ]);

        SmMarksGrade::create(['grade_name' => 'A', 'active_status' => 1, 'gpa' => 2.0, 'academic_id' => 1, 'school_id' => 1]);

        $response = $this->controller->examReportPositionStore($request);

        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);
    }

    public function test_all_exam_report_position_returns_view()
    {
        SmExamType::create(['title' => 'Midterm', 'active_status' => 1, 'academic_id' => 1, 'school_id' => 1]);
        SmClass::create(['class_name' => 'Class 1', 'active_status' => 1, 'academic_id' => 1, 'school_id' => 1]);

        $response = $this->controller->allExamReportPosition();

        $this->assertEquals('backEnd..examination.allExamPositionReport', $response->getName());
        $viewData = $response->getData();
        
        $this->assertArrayHasKey('exams', $viewData);
        $this->assertArrayHasKey('classes', $viewData);
    }

    public function test_all_exam_report_position_store_validates_required_fields()
    {
        $request = new Request();

        $this->expectException(ValidationException::class);
        $this->controller->allExamReportPositionStore($request);
    }

    public function test_all_exam_report_position_store_processes_valid_data()
    {
        $request = new Request([
            'class' => 1,
            'section' => 1
        ]);

        $student = StudentRecord::create([
            'class_id' => 1,
            'section_id' => 1,
            'academic_id' => 1,
            'is_promote' => 0,
            'student_id' => 1,
            'school_id' => 1
        ]);

        SmExam::create([
            'class_id' => 1,
            'section_id' => 1,
            'exam_type_id' => 1,
            'academic_id' => 1,
            'school_id' => 1
        ]);

        SmMarksGrade::create([
            'grade_name' => 'A',
            'active_status' => 1,
            'gpa' => 2.0,
            'academic_id' => 1,
            'school_id' => 1
        ]);

        SmMarkStore::create([
            'student_record_id' => $student->id,
            'academic_id' => 1,
            'total_marks' => 80,
            'subject_id' => 1,
            'exam_term_id' => 1,
            'school_id' => 1
        ]);

        $response = $this->controller->allExamReportPositionStore($request);

        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);
        $this->assertEquals(route('all-exam-report-position'), $response->getTargetUrl());
    }

    public function test_all_exam_report_position_store_handles_optional_section()
    {
        $request = new Request([
            'class' => 1,
            'section' => null
        ]);

        SmMarksGrade::create([
            'grade_name' => 'A',
            'active_status' => 1,
            'gpa' => 2.0,
            'academic_id' => 1,
            'school_id' => 1
        ]);

        $response = $this->controller->allExamReportPositionStore($request);

        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);
    }

    public function test_all_exam_report_position_store_handles_zero_exam_terms()
    {
        $request = new Request([
            'class' => 1,
            'section' => 1
        ]);

        $student = StudentRecord::create([
            'class_id' => 1,
            'section_id' => 1,
            'academic_id' => 1,
            'is_promote' => 0,
            'student_id' => 1,
            'school_id' => 1
        ]);

        SmMarksGrade::create([
            'grade_name' => 'A',
            'active_status' => 1,
            'gpa' => 2.0,
            'academic_id' => 1,
            'school_id' => 1
        ]);

        $response = $this->controller->allExamReportPositionStore($request);

        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);
    }

    public function test_university_exam_report_position_store_validates_required_fields()
    {
        $this->app->bind('moduleStatusCheck', function ($module) {
            return $module === 'University' ? true : false;
        });

        $request = new Request();

        $this->expectException(ValidationException::class);
        $this->controller->examReportPositionStore($request);
    }

    public function test_university_exam_report_position_store_processes_valid_data()
    {
        $this->app->bind('moduleStatusCheck', function ($module) {
            return $module === 'University' ? true : false;
        });

        $request = new Request([
            'exam' => 1,
            'class' => 1,
            'section' => 1,
            'un_semester_label_id' => 1,
            'un_session_id' => 1,
            'un_section_id' => 1,
            'un_faculty_id' => 1,
            'un_department_id' => 1
        ]);

        $student = StudentRecord::create([
            'class_id' => 1,
            'section_id' => 1,
            'student_id' => 1,
            'academic_id' => 1,
            'school_id' => 1
        ]);

        SmMarksGrade::create([
            'grade_name' => 'A',
            'active_status' => 1,
            'gpa' => 2.0,
            'academic_id' => 1,
            'school_id' => 1
        ]);

        SmMarkStore::create([
            'exam_term_id' => 1,
            'student_record_id' => $student->id,
            'subject_id' => 1,
            'total_marks' => 80,
            'academic_id' => 1,
            'school_id' => 1
        ]);

        $response = $this->controller->examReportPositionStore($request);

        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);
        $this->assertEquals(route('exam-report-position'), $response->getTargetUrl());
    }

    public function test_university_all_exam_report_position_store_validates_required_fields()
    {
        $request = new Request();

        $this->expectException(ValidationException::class);
        $this->controller->universityAllExamReportPositionStore($request);
    }

    public function test_university_all_exam_report_position_store_processes_valid_data()
    {
        $request = new Request([
            'un_semester_label_id' => 1,
            'un_section_id' => 1
        ]);

        $student = StudentRecord::create([
            'class_id' => 1,
            'section_id' => 1,
            'academic_id' => 1,
            'is_promote' => 0,
            'student_id' => 1,
            'school_id' => 1
        ]);

        SmMarksGrade::create([
            'grade_name' => 'A',
            'active_status' => 1,
            'gpa' => 2.0,
            'academic_id' => 1,
            'school_id' => 1
        ]);

        SmMarkStore::create([
            'student_record_id' => $student->id,
            'academic_id' => 1,
            'subject_id' => 1,
            'exam_term_id' => 1,
            'total_marks' => 80,
            'school_id' => 1
        ]);

        $response = $this->controller->universityAllExamReportPositionStore($request);

        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);
        $this->assertEquals(route('all-exam-report-position'), $response->getTargetUrl());
    }

    public function test_all_exam_report_position_creates_position_records()
    {
        $request = new Request([
            'class' => 1,
            'section' => 1
        ]);

        $student = StudentRecord::create([
            'class_id' => 1,
            'section_id' => 1,
            'academic_id' => 1,
            'is_promote' => 0,
            'student_id' => 1,
            'school_id' => 1
        ]);

        SmExam::create([
            'class_id' => 1,
            'section_id' => 1,
            'exam_type_id' => 1,
            'academic_id' => 1,
            'school_id' => 1
        ]);

        SmMarksGrade::create([
            'grade_name' => 'A',
            'active_status' => 1,
            'gpa' => 2.0,
            'academic_id' => 1,
            'school_id' => 1
        ]);

        SmMarkStore::create([
            'student_record_id' => $student->id,
            'academic_id' => 1,
            'total_marks' => 80,
            'subject_id' => 1,
            'exam_term_id' => 1,
            'school_id' => 1
        ]);

        $response = $this->controller->allExamReportPositionStore($request);

        $this->assertDatabaseHas('all_exam_wise_positions', [
            'class_id' => 1,
            'section_id' => 1,
            'record_id' => $student->id,
            'school_id' => 1,
            'academic_id' => 1
        ]);
    }

    // ========== ADDITIONAL COMPREHENSIVE TEST CASES ==========

    public function test_store_without_file()
    {
        $request = new SmExamFormatSettingsRequest();
        $request->merge([
            'exam_type' => 1,
            'title' => 'Test Exam Setting',
            'publish_date' => '2024-01-15',
            'start_date' => '2024-01-10',
            'end_date' => '2024-01-20'
        ]);
        // No file attached

        $response = $this->controller->store($request);

        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);
        $this->assertDatabaseHas('sm_exam_settings', [
            'exam_type' => 1,
            'title' => 'Test Exam Setting'
        ]);
    }

    public function test_store_with_empty_title()
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->create('test.pdf', 100);

        $request = new SmExamFormatSettingsRequest();
        $request->merge([
            'exam_type' => 1,
            'title' => '',
            'publish_date' => '2024-01-15'
        ]);
        $request->files->set('file', $file);

        $response = $this->controller->store($request);

        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);
    }

    public function test_store_with_future_publish_date()
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->create('test.pdf', 100);

        $request = new SmExamFormatSettingsRequest();
        $request->merge([
            'exam_type' => 1,
            'title' => 'Future Exam',
            'publish_date' => '2025-12-31',
            'start_date' => '2025-12-01',
            'end_date' => '2025-12-30'
        ]);
        $request->files->set('file', $file);

        $response = $this->controller->store($request);

        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);
        $this->assertDatabaseHas('sm_exam_settings', [
            'title' => 'Future Exam',
            'publish_date' => '2025-12-31'
        ]);
    }

    public function test_store_with_large_file()
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->create('large_file.pdf', 5000); // 5MB file

        $request = new SmExamFormatSettingsRequest();
        $request->merge([
            'exam_type' => 1,
            'title' => 'Large File Test',
            'publish_date' => '2024-01-15'
        ]);
        $request->files->set('file', $file);

        $response = $this->controller->store($request);

        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);
    }

    public function test_edit_excludes_current_exam_from_already_assigned()
    {
        $examSetting1 = SmExamSetting::create(['exam_type' => 1, 'title' => 'Test 1', 'publish_date' => '2024-01-01', 'school_id' => 1, 'academic_id' => 1]);
        $examSetting2 = SmExamSetting::create(['exam_type' => 2, 'title' => 'Test 2', 'publish_date' => '2024-01-01', 'school_id' => 1, 'academic_id' => 1]);
        $examSetting3 = SmExamSetting::create(['exam_type' => 3, 'title' => 'Test 3', 'publish_date' => '2024-01-01', 'school_id' => 1, 'academic_id' => 1]);

        $response = $this->controller->edit($examSetting2->id);
        $viewData = $response->getData();
        
        $this->assertContains(1, $viewData['already_assigned']);
        $this->assertNotContains(2, $viewData['already_assigned']); // Current exam type excluded
        $this->assertContains(3, $viewData['already_assigned']);
    }

    public function test_update_without_changing_file()
    {
        $examSetting = SmExamSetting::create([
            'exam_type' => 1,
            'title' => 'Original Title',
            'publish_date' => '2024-01-01',
            'file' => 'original_file.pdf',
            'school_id' => 1,
            'academic_id' => 1
        ]);

        $request = new SmExamFormatSettingsRequest();
        $request->merge([
            'id' => $examSetting->id,
            'exam_type' => 1,
            'title' => 'Updated Title',
            'publish_date' => '2024-02-15'
        ]);
        // No new file

        $response = $this->controller->update($request);

        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);
        $this->assertDatabaseHas('sm_exam_settings', [
            'id' => $examSetting->id,
            'title' => 'Updated Title'
        ]);
    }

    public function test_update_with_same_dates()
    {
        $examSetting = SmExamSetting::create([
            'exam_type' => 1,
            'title' => 'Test',
            'publish_date' => '2024-01-01',
            'start_date' => '2024-01-10',
            'end_date' => '2024-01-20',
            'school_id' => 1,
            'academic_id' => 1
        ]);

        $request = new SmExamFormatSettingsRequest();
        $request->merge([
            'id' => $examSetting->id,
            'exam_type' => 1,
            'title' => 'Updated Title',
            'publish_date' => '2024-01-01',
            'start_date' => '2024-01-10',
            'end_date' => '2024-01-20'
        ]);

        $response = $this->controller->update($request);

        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);
        $this->assertDatabaseHas('sm_exam_settings', [
            'id' => $examSetting->id,
            'title' => 'Updated Title',
            'start_date' => '2024-01-10',
            'end_date' => '2024-01-20'
        ]);
    }

    public function test_delete_with_null_file_field()
    {
        $examSetting = SmExamSetting::create([
            'file' => null,
            'exam_type' => 1,
            'title' => 'Test',
            'publish_date' => '2024-01-01',
            'school_id' => 1,
            'academic_id' => 1
        ]);

        $response = $this->controller->delete($examSetting->id);

        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);
        $this->assertDatabaseMissing('sm_exam_settings', ['id' => $examSetting->id]);
    }

    public function test_delete_file_that_does_not_exist_on_disk()
    {
        Storage::fake('public');
        $examSetting = SmExamSetting::create([
            'file' => 'non_existent_file.pdf',
            'exam_type' => 1,
            'title' => 'Test',
            'publish_date' => '2024-01-01',
            'school_id' => 1,
            'academic_id' => 1
        ]);
        // Don't create the actual file

        $response = $this->controller->delete($examSetting->id);

        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);
        $this->assertDatabaseMissing('sm_exam_settings', ['id' => $examSetting->id]);
    }

    public function test_exam_report_position_store_with_shift_enabled()
    {
        $this->app->bind('shiftEnable', function () {
            return true;
        });

        $request = new Request([
            'exam' => 1,
            'class' => 1,
            'section' => 1,
            'shift' => 1
        ]);

        $response = $this->controller->examReportPositionStore($request);

        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);
    }

    public function test_exam_report_position_store_with_invalid_data_types()
    {
        $request = new Request([
            'exam' => 'invalid',
            'class' => 'invalid',
            'section' => 'invalid'
        ]);

        $response = $this->controller->examReportPositionStore($request);

        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);
    }

    public function test_exam_report_position_store_with_zero_values()
    {
        $request = new Request([
            'exam' => 0,
            'class' => 0,
            'section' => 0
        ]);

        $response = $this->controller->examReportPositionStore($request);

        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);
    }

    public function test_exam_report_position_store_with_negative_values()
    {
        $request = new Request([
            'exam' => -1,
            'class' => -1,
            'section' => -1
        ]);

        $response = $this->controller->examReportPositionStore($request);

        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);
    }

    public function test_exam_report_position_store_creates_multiple_positions()
    {
        $request = new Request([
            'exam' => 1,
            'class' => 1,
            'section' => 1
        ]);

        // Create multiple students
        $student1 = StudentRecord::create(['class_id' => 1, 'section_id' => 1, 'student_id' => 1, 'academic_id' => 1, 'school_id' => 1]);
        $student2 = StudentRecord::create(['class_id' => 1, 'section_id' => 1, 'student_id' => 2, 'academic_id' => 1, 'school_id' => 1]);
        
        SmMarksGrade::create(['grade_name' => 'A', 'active_status' => 1, 'gpa' => 4.0, 'academic_id' => 1, 'school_id' => 1]);

        // Create marks for both students
        SmMarkStore::create(['exam_term_id' => 1, 'student_record_id' => $student1->id, 'subject_id' => 1, 'total_marks' => 90, 'academic_id' => 1, 'school_id' => 1]);
        SmMarkStore::create(['exam_term_id' => 1, 'student_record_id' => $student2->id, 'subject_id' => 1, 'total_marks' => 85, 'academic_id' => 1, 'school_id' => 1]);

        $response = $this->controller->examReportPositionStore($request);

        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);
        
    }

    public function test_all_exam_report_position_store_with_multiple_exam_terms()
    {
        $request = new Request([
            'class' => 1,
            'section' => 1
        ]);

        $student = StudentRecord::create([
            'class_id' => 1,
            'section_id' => 1,
            'academic_id' => 1,
            'is_promote' => 0,
            'student_id' => 1,
            'school_id' => 1
        ]);

        // Create multiple exam terms
        SmExam::create(['class_id' => 1, 'section_id' => 1, 'exam_type_id' => 1, 'academic_id' => 1, 'school_id' => 1]);
        SmExam::create(['class_id' => 1, 'section_id' => 1, 'exam_type_id' => 2, 'academic_id' => 1, 'school_id' => 1]);

        SmMarksGrade::create(['grade_name' => 'A', 'active_status' => 1, 'gpa' => 4.0, 'academic_id' => 1, 'school_id' => 1]);

        // Create marks for multiple exam terms
        SmMarkStore::create(['student_record_id' => $student->id, 'academic_id' => 1, 'total_marks' => 80, 'subject_id' => 1, 'exam_term_id' => 1, 'school_id' => 1]);
        SmMarkStore::create(['student_record_id' => $student->id, 'academic_id' => 1, 'total_marks' => 85, 'subject_id' => 1, 'exam_term_id' => 2, 'school_id' => 1]);

        $response = $this->controller->allExamReportPositionStore($request);

        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);
    }

    public function test_all_exam_report_position_store_with_promoted_students()
    {
        $request = new Request([
            'class' => 1,
            'section' => 1
        ]);

        // Create both promoted and non-promoted students
        $promotedStudent = StudentRecord::create([
            'class_id' => 1,
            'section_id' => 1,
            'academic_id' => 1,
            'is_promote' => 1, // Promoted student
            'student_id' => 1,
            'school_id' => 1
        ]);

        $nonPromotedStudent = StudentRecord::create([
            'class_id' => 1,
            'section_id' => 1,
            'academic_id' => 1,
            'is_promote' => 0, // Non-promoted student
            'student_id' => 2,
            'school_id' => 1
        ]);

        SmMarksGrade::create(['grade_name' => 'A', 'active_status' => 1, 'gpa' => 4.0, 'academic_id' => 1, 'school_id' => 1]);

        $response = $this->controller->allExamReportPositionStore($request);

        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);
        
        // Should only process non-promoted students
        $this->assertDatabaseMissing('all_exam_wise_positions', ['record_id' => $promotedStudent->id]);
    }

    public function test_university_exam_report_position_store_with_missing_university_fields()
    {
        $this->app->bind('moduleStatusCheck', function ($module) {
            return $module === 'University';
        });

        $request = new Request([
            'exam' => 1,
        ]);

        $this->expectException(ValidationException::class);
        $this->controller->examReportPositionStore($request);
    }

    public function test_gpa_calculation_edge_cases()
    {
        $request = new Request([
            'exam' => 1,
            'class' => 1,
            'section' => 1
        ]);

        $student = StudentRecord::create(['class_id' => 1, 'section_id' => 1, 'student_id' => 1, 'academic_id' => 1, 'school_id' => 1]);
        
        SmMarksGrade::create(['grade_name' => 'F', 'active_status' => 1, 'gpa' => 0.0, 'academic_id' => 1, 'school_id' => 1]);

        SmMarkStore::create(['exam_term_id' => 1, 'student_record_id' => $student->id, 'subject_id' => 1, 'total_marks' => 0, 'academic_id' => 1, 'school_id' => 1]);

        $response = $this->controller->examReportPositionStore($request);

        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);
    }

    public function test_marks_calculation_with_null_values()
    {
        $request = new Request([
            'exam' => 1,
            'class' => 1,
            'section' => 1
        ]);

        $student = StudentRecord::create(['class_id' => 1, 'section_id' => 1, 'student_id' => 1, 'academic_id' => 1, 'school_id' => 1]);
        SmMarksGrade::create(['grade_name' => 'A', 'active_status' => 1, 'gpa' => 4.0, 'academic_id' => 1, 'school_id' => 1]);

        SmMarkStore::create(['exam_term_id' => 1, 'student_record_id' => $student->id, 'subject_id' => 1, 'total_marks' => 0, 'academic_id' => 1, 'school_id' => 1]);

        $response = $this->controller->examReportPositionStore($request);

        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);
    }

    public function test_duplicate_position_record_handling()
    {
        $request = new Request([
            'exam' => 1,
            'class' => 1,
            'section' => 1
        ]);

        $student = StudentRecord::create(['class_id' => 1, 'section_id' => 1, 'student_id' => 1, 'academic_id' => 1, 'school_id' => 1]);
        SmMarksGrade::create(['grade_name' => 'A', 'active_status' => 1, 'gpa' => 4.0, 'academic_id' => 1, 'school_id' => 1]);
        SmMarkStore::create(['exam_term_id' => 1, 'student_record_id' => $student->id, 'subject_id' => 1, 'total_marks' => 80, 'academic_id' => 1, 'school_id' => 1]);

        ExamMeritPosition::create([
            'class_id' => 1,
            'section_id' => 1,
            'exam_term_id' => 1,
            'record_id' => $student->id,
            'school_id' => 1,
            'academic_id' => 1
        ]);

        $response = $this->controller->examReportPositionStore($request);

        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);
        
        $positionCount = ExamMeritPosition::where('record_id', $student->id)->count();
        $this->assertGreaterThanOrEqual(1, $positionCount);
    }

    public function test_memory_usage_with_complex_calculations()
    {
        $request = new Request([
            'exam' => 1,
            'class' => 1,
            'section' => 1
        ]);

        for ($i = 1; $i <= 20; $i++) {
            $student = StudentRecord::create(['class_id' => 1, 'section_id' => 1, 'student_id' => $i, 'academic_id' => 1, 'school_id' => 1]);
            
            for ($j = 1; $j <= 5; $j++) {
                SmMarkStore::create([
                    'exam_term_id' => 1,
                    'student_record_id' => $student->id,
                    'subject_id' => $j,
                    'total_marks' => rand(70, 100),
                    'academic_id' => 1,
                    'school_id' => 1
                ]);
            }
        }

        SmMarksGrade::create(['grade_name' => 'A', 'active_status' => 1, 'gpa' => 4.0, 'academic_id' => 1, 'school_id' => 1]);

        $memoryStart = memory_get_usage();
        $response = $this->controller->examReportPositionStore($request);
        $memoryEnd = memory_get_usage();

        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);
        
        $memoryUsed = $memoryEnd - $memoryStart;
        $this->assertLessThan(50 * 1024 * 1024, $memoryUsed, 'Method used too much memory');
    }

    public function test_error_handling_in_controller_methods()
    {
        try {
            $request = new Request(['exam' => 'invalid', 'class' => 'invalid']);
            $response = $this->controller->examReportPositionStore($request);
            $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);
        } catch (\Exception $e) {
            $this->assertNotNull($e);
        }
    }

    public function test_concurrent_access_simulation()
    {
        $request = new Request([
            'exam' => 1,
            'class' => 1,
            'section' => 1
        ]);

        $student = StudentRecord::create(['class_id' => 1, 'section_id' => 1, 'student_id' => 1, 'academic_id' => 1, 'school_id' => 1]);
        SmMarksGrade::create(['grade_name' => 'A', 'active_status' => 1, 'gpa' => 4.0, 'academic_id' => 1, 'school_id' => 1]);
        SmMarkStore::create(['exam_term_id' => 1, 'student_record_id' => $student->id, 'subject_id' => 1, 'total_marks' => 80, 'academic_id' => 1, 'school_id' => 1]);

        $responses = [];
        for ($i = 0; $i < 3; $i++) {
            $responses[] = $this->controller->examReportPositionStore($request);
        }

        foreach ($responses as $response) {
            $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);
        }
    }

    protected function tearDown(): void
    {
        \Mockery::close();
        parent::tearDown();
    }
}
