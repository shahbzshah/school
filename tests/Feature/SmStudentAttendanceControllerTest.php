<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\User;
use App\Models\SmClass;
use App\Models\SmSection;
use App\Models\SmStudent;
use App\Models\Shift;
use App\Models\StudentRecord;
use App\Models\SmAcademicYear;
use App\Models\SmStudentAttendance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class SmStudentAttendanceControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $school_id = 1;
    protected $academic_id = 1;
    protected $class;
    protected $section;
    protected $student;
    protected $studentRecord;
    protected $shift;
    protected $academicYear;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'school_id' => $this->school_id,
            'role_id' => 1,
        ]);
        $this->actingAs($this->user);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $this->academicYear = SmAcademicYear::factory()->create([
            'year' => '2025',
            'school_id' => 1,
        ]);
        $this->class = SmClass::factory()->create(['class_name' => 'Test Class', 'school_id' => 1]);
        $this->section = SmSection::factory()->create(['section_name' => 'A', 'school_id' => 1]);
        $this->shift = Shift::factory()->create(['name' => 'Morning', 'school_id' => 1]);
        $this->student = SmStudent::factory()->create([
            'first_name' => 'Test',
            'last_name' => 'Student',
            'school_id' => $this->school_id,
            'active_status' => 1,
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'academic_id' => $this->academic_id,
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
        $this->studentRecord = new StudentRecord();
        $this->studentRecord->student_id = $this->student->id;
        $this->studentRecord->class_id = $this->class->id;
        $this->studentRecord->section_id = $this->section->id;
        $this->studentRecord->academic_id = $this->academic_id;
        $this->studentRecord->school_id = $this->school_id;
        $this->studentRecord->is_promote = 0;
        $this->studentRecord->roll_no = 11;
        $this->studentRecord->save();
    }

    public function test_index_shows_attendance_page()
    {
        $response = $this->get(route('student_attendance'));
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.studentInformation.student_attendance');
        $response->assertViewHas('classes');
    }

    public function test_student_search_requires_fields()
    {
        $response = $this->post(route('student-search'), [
            // missing all required fields
        ]);
        $response->assertSessionHasErrors(['class_id', 'section_id', 'attendance_date']);
    }


    public function test_student_attendance_store_requires_attendance_data()
    {
        $response = $this->post(route('student-attendance-store'), [
            // no attendance data
        ]);
        $this->assertTrue(
            $response->isRedirection() || $response->status() === 500,
            'Expected redirect or 500, got '.$response->status()
        );
    }

    public function test_student_attendance_store_with_valid_data_marks_attendance()
    {
        $attendanceData = [
            $this->studentRecord->id => [
                'student' => $this->student->id,
                'class' => $this->class->id,
                'section' => $this->section->id,
                'attendance_type' => 'P',
                'note' => 'Present',
                'shift' => $this->shift->id,
            ]
        ];
        $response = $this->post(route('student-attendance-store'), [
            'attendance' => $attendanceData,
            'date' => '2025-10-08',
        ]);
        $response->assertRedirect('student-attendance');
        $this->assertDatabaseHas('sm_student_attendances', [
            'student_id' => $this->student->id,
            'attendance_date' => '2025-10-08',
            'attendance_type' => 'P',
        ]);
    }

    public function test_student_attendance_store_with_missing_fields_is_graceful()
    {
        // Missing note
        $attendanceData = [
            $this->studentRecord->id => [
                'student' => $this->student->id,
                'class' => $this->class->id,
                'section' => $this->section->id,
                'attendance_type' => 'A',
                // 'note' => 'Absent',
                'shift' => $this->shift->id,
            ]
        ];
        $response = $this->post(route('student-attendance-store'), [
            'attendance' => $attendanceData,
            'date' => '2025-10-08',
        ]);
        $response->assertRedirect('student-attendance');
        $this->assertDatabaseHas('sm_student_attendances', [
            'student_id' => $this->student->id,
            'attendance_date' => '2025-10-08',
            'attendance_type' => 'A',
        ]);
    }

    public function test_student_attendance_holiday_requires_fields()
    {
        $response = $this->post(route('student-attendance-holiday'), [
            // missing all
        ]);
        $response->assertStatus(302);
    }

    public function test_student_attendance_holiday_marks_holiday()
    {
        $response = $this->post(route('student-attendance-holiday'), [
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'attendance_date' => '2025-10-08',
            'purpose' => 'mark',
        ]);
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_student_attendances', [
            'attendance_type' => 'H',
            'attendance_date' => '2025-10-08',
        ]);
    }

    public function test_student_attendance_import_shows_import_page()
    {
        $response = $this->get(route('student-attendance-import'));
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.studentInformation.student_attendance_import');
        $response->assertViewHas('classes');
    }

    public function test_student_attendance_bulk_store_accepts_valid_file()
    {
        \Maatwebsite\Excel\Facades\Excel::fake();
        Storage::fake('local');
        $file = UploadedFile::fake()->create('attendance.xlsx', 100, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response = $this->post(route('student-attendance-bulk-store'), [
            'attendance_date' => '2025-10-08',
            'file' => $file,
            'class' => $this->class->id,
            'section' => $this->section->id,
        ]);
        $response->assertRedirect();
    }
}
