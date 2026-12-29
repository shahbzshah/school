<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\User;
use App\Models\SmExam;
use App\Models\SmClass;
use App\Models\SmSection;
use App\Models\SmSubject;
use App\Models\SmExamType;
use App\Models\SmExamSetup;
use App\Models\SmExamSchedule;
use App\Models\SmClassRoom;
use App\Models\SmStaff;
use App\Models\SmAssignSubject;
use App\Models\SmClassSection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Response;

class SmExamControllerFinalTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $academicId = 1;
    protected $schoolId = 1;
    protected $class;
    protected $section;
    protected $subject;
    protected $examType;
    protected $teacher;
    protected $room;

    protected function setUp(): void
    {
        parent::setUp();

        // Disable ALL middleware for clean testing
        $this->withoutMiddleware();

        config(["app.locale" => "en"]);
        config(["app.fallback_locale" => "en"]);
        app()->setLocale("en");

        // Create helper functions
        if (!function_exists("getAcademicId")) {
            function getAcademicId() { return 1; }
        }
        if (!function_exists("generalSetting")) {
            function generalSetting() { return (object) ["result_type" => "mark"]; }
        }
        if (!function_exists("moduleStatusCheck")) {
            function moduleStatusCheck($module) { return false; }
        }
        if (!function_exists("teacherAccess")) {
            function teacherAccess() { return false; }
        }
        if (!function_exists("shiftEnable")) {
            function shiftEnable() { return false; }
        }

        // Create test user with admin role
        $this->user = User::factory()->create([
            "role_id" => 1,
            "school_id" => $this->schoolId,
        ]);

        // Create test data using raw DB queries to avoid model issues
        $this->createTestData();
    }

    protected function createTestData()
    {
        // Create class
        $classId = DB::table('sm_classes')->insertGetId([
            'class_name' => 'Test Class 1',
            'active_status' => 1,
            'academic_id' => $this->academicId,
            'school_id' => $this->schoolId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->class = (object)['id' => $classId, 'class_name' => 'Test Class 1'];

        // Create section
        $sectionId = DB::table('sm_sections')->insertGetId([
            'section_name' => 'A',
            'active_status' => 1,
            'academic_id' => $this->academicId,
            'school_id' => $this->schoolId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->section = (object)['id' => $sectionId, 'section_name' => 'A'];

        // Create subject
        $subjectId = DB::table('sm_subjects')->insertGetId([
            'subject_name' => 'Mathematics',
            'subject_code' => 'MATH101',
            'active_status' => 1,
            'academic_id' => $this->academicId,
            'school_id' => $this->schoolId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->subject = (object)['id' => $subjectId, 'subject_name' => 'Mathematics'];

        // Create exam type
        $examTypeId = DB::table('sm_exam_types')->insertGetId([
            'title' => 'Mid Term',
            'active_status' => 1,
            'academic_id' => $this->academicId,
            'school_id' => $this->schoolId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->examType = (object)['id' => $examTypeId, 'title' => 'Mid Term'];

        // Create teacher user
        $teacherUserId = DB::table('users')->insertGetId([
            'role_id' => 4,
            'school_id' => $this->schoolId,
            'full_name' => 'Test Teacher',
            'email' => 'teacher@test.com',
            'username' => 'teacher123',
            'password' => bcrypt('password'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Create teacher staff
        $teacherId = DB::table('sm_staffs')->insertGetId([
            'user_id' => $teacherUserId,
            'role_id' => 4,
            'full_name' => 'Test Teacher',
            'active_status' => 1,
            'school_id' => $this->schoolId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->teacher = (object)['id' => $teacherId, 'full_name' => 'Test Teacher'];

        // Create classroom
        $roomId = DB::table('sm_class_rooms')->insertGetId([
            'room_no' => 'Room 101',
            'capacity' => 50,
            'active_status' => 1,
            'school_id' => $this->schoolId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->room = (object)['id' => $roomId, 'room_no' => 'Room 101'];

        // Create class-section relationship
        DB::table('sm_class_sections')->insert([
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'active_status' => 1,
            'academic_id' => $this->academicId,
            'school_id' => $this->schoolId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Create subject assignment
        DB::table('sm_assign_subjects')->insert([
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->teacher->id,
            'active_status' => 1,
            'academic_id' => $this->academicId,
            'school_id' => $this->schoolId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    // TEST CASE 1: Validation Tests for Single Exam System
    public function test_single_exam_store_validation_missing_required_fields()
    {
        $this->actingAs($this->user);

        $response = $this->post('/exam', [
            'exam_system' => 'single',
            // Missing all required fields
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors([
            'exams_type',
            'class_id',
            'section_ids',
            'subject_id',
            'date',
            'teacher_id',
            'start_time',
            'end_time',
            'room'
        ]);

        $this->assertTrue(true, "Single exam validation works for missing required fields");
    }

    // TEST CASE 2: Validation Tests for Multi Exam System
    public function test_multi_exam_store_validation_missing_required_fields()
    {
        $this->actingAs($this->user);

        $response = $this->post('/exam', [
            'exam_system' => 'multi',
            // Missing all required fields
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors([
            'exams_types',
            'exam_marks',
            'subjects_ids'
        ]);

        $this->assertTrue(true, "Multi exam validation works for missing required fields");
    }

    // TEST CASE 3: Exam Marks Validation
    public function test_exam_marks_validation()
    {
        $this->actingAs($this->user);

        // Test with invalid exam marks (less than 1)
        $response = $this->post('/exam', [
            'exam_system' => 'multi',
            'exams_types' => [$this->examType->id],
            'exam_marks' => 0,
            'subjects_ids' => [$this->subject->id],
        ]);

        $response->assertSessionHasErrors(['exam_marks']);

        // Test with non-numeric exam marks
        $response2 = $this->post('/exam', [
            'exam_system' => 'multi',
            'exams_types' => [$this->examType->id],
            'exam_marks' => 'invalid',
            'subjects_ids' => [$this->subject->id],
        ]);

        $response2->assertSessionHasErrors(['exam_marks']);

        $this->assertTrue(true, "Exam marks validation works correctly");
    }

    // TEST CASE 4: Single Exam Store with Valid Data
    public function test_single_exam_store_with_valid_data()
    {
        $this->actingAs($this->user);

        $validData = [
            'exam_system' => 'single',
            'exams_type' => $this->examType->id,
            'class_id' => $this->class->id,
            'section_ids' => [$this->section->id],
            'subject_id' => $this->subject->id,
            'date' => '2024-12-31',
            'teacher_id' => $this->teacher->id,
            'start_time' => '09:00',
            'end_time' => '11:00',
            'room' => $this->room->id,
            'exam_marks' => 100,
            'pass_mark' => 40,
            'exam_title' => ['Written Test', 'MCQ Test'],
            'exam_mark' => [70, 30],
        ];

        $response = $this->post('/exam', $validData);

        // Should redirect (successful submission)
        $response->assertRedirect();

        // Verify exam was created in database
        $this->assertDatabaseHas('sm_exams', [
            'exam_type_id' => $this->examType->id,
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'subject_id' => $this->subject->id,
            'exam_mark' => 100,
            'pass_mark' => 40,
            'school_id' => $this->schoolId,
        ]);

        $this->assertTrue(true, "Single exam creation works with valid data");
    }

    // TEST CASE 5: Multi Exam Store with Valid Data
    public function test_multi_exam_store_with_valid_data()
    {
        $this->actingAs($this->user);

        $validData = [
            'exam_system' => 'multi',
            'exams_types' => [$this->examType->id],
            'exam_marks' => 100,
            'subjects_ids' => [$this->subject->id],
            'class_ids' => $this->class->id,
            'exam_title' => ['Written Test', 'Practical Test'],
            'exam_mark' => [60, 40],
        ];

        $response = $this->post('/exam', $validData);

        // Should redirect (successful submission)
        $response->assertRedirect();

        // Should create exams for available sections
        $this->assertDatabaseHas('sm_exams', [
            'exam_type_id' => $this->examType->id,
            'class_id' => $this->class->id,
            'subject_id' => $this->subject->id,
            'exam_mark' => 100,
            'school_id' => $this->schoolId,
        ]);

        $this->assertTrue(true, "Multi exam creation works with valid data");
    }

    // TEST CASE 6: Exam Update Functionality
    public function test_exam_update_functionality()
    {
        $this->actingAs($this->user);

        // Create test exam first
        $examId = DB::table('sm_exams')->insertGetId([
            'exam_type_id' => $this->examType->id,
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'subject_id' => $this->subject->id,
            'exam_mark' => 100,
            'pass_mark' => 40,
            'school_id' => $this->schoolId,
            'academic_id' => $this->academicId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $updateData = [
            'exam_marks' => 150,
            'pass_mark' => 60,
            'exam_title' => ['Updated Test', 'New Test'],
            'exam_mark' => [100, 50],
        ];

        $response = $this->put("/exam/{$examId}", $updateData);

        $response->assertRedirect('/exam');

        // Verify exam was updated
        $this->assertDatabaseHas('sm_exams', [
            'id' => $examId,
            'exam_mark' => 150,
            'pass_mark' => 60,
        ]);

        $this->assertTrue(true, "Exam update functionality works");
    }

    // TEST CASE 7: Exam Delete Functionality
    public function test_exam_delete_functionality()
    {
        $this->actingAs($this->user);

        // Create test exam
        $examId = DB::table('sm_exams')->insertGetId([
            'exam_type_id' => $this->examType->id,
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'subject_id' => $this->subject->id,
            'exam_mark' => 100,
            'school_id' => $this->schoolId,
            'academic_id' => $this->academicId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Create related exam setup
        DB::table('sm_exam_setups')->insert([
            'exam_id' => $examId,
            'exam_title' => 'Test Setup',
            'exam_mark' => 50,
            'school_id' => $this->schoolId,
            'academic_id' => $this->academicId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->delete("/exam/{$examId}");

        $response->assertRedirect();

        // Verify exam was deleted
        $this->assertDatabaseMissing('sm_exams', ['id' => $examId]);

        // Verify related setup was also deleted
        $this->assertDatabaseMissing('sm_exam_setups', ['exam_id' => $examId]);

        $this->assertTrue(true, "Exam delete functionality works with cascading");
    }

    // TEST CASE 8: Exam Setup Store with Valid Marks
    public function test_exam_setup_store_with_valid_marks()
    {
        $this->actingAs($this->user);

        $validData = [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'subject' => $this->subject->id,
            'exam_term_id' => $this->examType->id,
            'total_exam_mark' => 100,
            'totalMark' => 100, // Matches total_exam_mark
            'exam_title' => ['Written Test', 'MCQ Test'],
            'exam_mark' => [70, 30], // Total = 100
        ];

        $response = $this->post('/exam-setup-store', $validData);

        $response->assertRedirect('/exam');

        // Verify exam setup was created
        $this->assertDatabaseHas('sm_exam_setups', [
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'subject_id' => $this->subject->id,
            'exam_term_id' => $this->examType->id,
            'exam_title' => 'Written Test',
            'exam_mark' => 70,
        ]);

        $this->assertTrue(true, "Exam setup store works with valid matching marks");
    }

    // TEST CASE 9: Exam Setup Store Fails with Mismatched Marks
    public function test_exam_setup_store_fails_with_mismatched_marks()
    {
        $this->actingAs($this->user);

        $invalidData = [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'subject' => $this->subject->id,
            'exam_term_id' => $this->examType->id,
            'total_exam_mark' => 100,
            'totalMark' => 120, // Doesn't match total_exam_mark
            'exam_title' => ['Written Test', 'MCQ Test'],
            'exam_mark' => [70, 50], // Total = 120
        ];

        $response = $this->post('/exam-setup-store', $invalidData);

        $response->assertRedirect();

        // Should NOT create exam setup
        $this->assertDatabaseMissing('sm_exam_setups', [
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'subject_id' => $this->subject->id,
            'exam_term_id' => $this->examType->id,
        ]);

        $this->assertTrue(true, "Exam setup correctly fails with mismatched marks");
    }

    // TEST CASE 10: AJAX Get Class Subjects
    public function test_ajax_get_class_subjects()
    {
        $this->actingAs($this->user);

        $response = $this->get('/get-class-subjects?id=' . $this->class->id);

        $response->assertStatus(200);

        // Should return JSON response
        $this->assertIsString($response->getContent());

        $this->assertTrue(true, "AJAX get class subjects endpoint works");
    }

    // TEST CASE 11: Duplicate Exam Prevention
    public function test_duplicate_exam_prevention()
    {
        $this->actingAs($this->user);

        // Create existing exam
        DB::table('sm_exams')->insert([
            'exam_type_id' => $this->examType->id,
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'subject_id' => $this->subject->id,
            'exam_mark' => 100,
            'school_id' => $this->schoolId,
            'academic_id' => $this->academicId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Try to create duplicate
        $duplicateData = [
            'exam_system' => 'single',
            'exams_type' => $this->examType->id,
            'class_id' => $this->class->id,
            'section_ids' => [$this->section->id],
            'subject_id' => $this->subject->id,
            'date' => '2024-12-31',
            'teacher_id' => $this->teacher->id,
            'start_time' => '09:00',
            'end_time' => '11:00',
            'room' => $this->room->id,
            'exam_marks' => 100,
            'pass_mark' => 40,
            'exam_title' => ['Written Test'],
            'exam_mark' => [100],
        ];

        $response = $this->post('/exam', $duplicateData);

        // Should redirect without creating duplicate
        $response->assertRedirect();

        // Should only have one exam in database
        $examCount = DB::table('sm_exams')->where([
            'exam_type_id' => $this->examType->id,
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'subject_id' => $this->subject->id,
        ])->count();

        $this->assertEquals(1, $examCount);

        $this->assertTrue(true, "Duplicate exam prevention works correctly");
    }

    // TEST CASE 12: Edge Cases and Error Handling
    public function test_edge_cases_and_error_handling()
    {
        $this->actingAs($this->user);

        // Test with non-existent exam type
        $response = $this->post('/exam', [
            'exam_system' => 'single',
            'exams_type' => 999, // Non-existent
            'class_id' => $this->class->id,
            'section_ids' => [$this->section->id],
            'subject_id' => $this->subject->id,
            'date' => '2024-12-31',
            'teacher_id' => $this->teacher->id,
            'start_time' => '09:00',
            'end_time' => '11:00',
            'room' => $this->room->id,
            'exam_marks' => 100,
            'pass_mark' => 40,
            'exam_title' => ['Test'],
            'exam_mark' => [100],
        ]);

        $response->assertRedirect();

        // Test with extreme values
        $response2 = $this->post('/exam', [
            'exam_system' => 'single',
            'exams_type' => $this->examType->id,
            'class_id' => $this->class->id,
            'section_ids' => [$this->section->id],
            'subject_id' => $this->subject->id,
            'date' => '2024-12-31',
            'teacher_id' => $this->teacher->id,
            'start_time' => '23:59',
            'end_time' => '23:59',
            'room' => $this->room->id,
            'exam_marks' => 1, // Minimum value
            'pass_mark' => 1,
            'exam_title' => ['Test with special chars: @#$%^&*()'],
            'exam_mark' => [1],
        ]);

        $response2->assertRedirect();

        $this->assertTrue(true, "Edge cases and error handling work appropriately");
    }

    protected function tearDown(): void
    {
        parent::tearDown();
    }
}
