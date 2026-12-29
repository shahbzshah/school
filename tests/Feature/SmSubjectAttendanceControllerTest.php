<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\User;
use App\Models\SmClass;
use App\Models\SmSection;
use App\Models\SmStudent;
use App\Models\SmSubject;
use App\Models\SmAssignSubject;
use App\Models\Shift;
use App\Models\StudentRecord;
use App\Models\SmAcademicYear;
use App\Models\SmSubjectAttendance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class SmSubjectAttendanceControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $school_id = 1;
    protected $academic_id = 1;
    protected $class;
    protected $section;
    protected $subject;
    protected $student;
    protected $studentRecord;
    protected $shift;
    protected $assignSubject;
    protected $academicYear;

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
        
        $this->class = SmClass::factory()->create(['class_name' => 'Test Class', 'school_id' => 1]);
        $this->section = SmSection::factory()->create(['section_name' => 'A', 'school_id' => 1]);
        $this->shift = Shift::factory()->create(['name' => 'Morning', 'school_id' => 1]);

        $this->subject = SmSubject::factory()->create([
            'subject_name' => 'Math',
            'school_id' => $this->school_id,
        ]);
        $this->student = SmStudent::factory()->create([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'school_id' => 1,
            'active_status' => 1,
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

        $this->academicYear = SmAcademicYear::factory()->create([
            'year' => '2025',
            'school_id' => 1,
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

        $this->assignSubject = new SmAssignSubject();
        $this->assignSubject->class_id = $this->class->id;
        $this->assignSubject->section_id = $this->section->id;
        $this->assignSubject->subject_id = $this->subject->id;
        $this->assignSubject->school_id = $this->school_id;
        $this->assignSubject->save();
    }

    public function test_index_shows_subject_attendance_page()
    {
        $response = $this->get(route('subject-wise-attendance'));
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.studentInformation.subject_attendance');
        $response->assertViewHas('classes');
    }

    public function test_store_attendance_requires_fields()
    {
        $response = $this->post(route('subject-attendance-store'), []);
        $response->assertStatus(302);
    }

    public function test_store_attendance_with_required_data()
    {
        $attendanceData = [
            $this->studentRecord->id => [
                'student' => $this->student->id,
                'class' => $this->class->id,
                'section' => $this->section->id,
                'attendance_type' => 'P',
                'note' => 'Present',
            ]
        ];
        $response = $this->post(route('subject-attendance-store'), [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'subject' => $this->subject->id,
            'attendance_date' => '2025-10-08',
            'date' => '2025-10-08',
            'attendance' => $attendanceData,
        ]);
        $response->assertRedirect('subject-wise-attendance');
        $this->assertDatabaseHas('sm_subject_attendances', [
            'student_id' => $this->student->id,
            'attendance_type' => 'P',
            'attendance_date' => '2025-10-08',
        ]);
    }

    public function test_store_attendance_with_missing_note_is_graceful()
    {
        $attendanceData = [
            $this->studentRecord->id => [
                'student' => $this->student->id,
                'class' => $this->class->id,
                'section' => $this->section->id,
                'attendance_type' => 'A',
                // 'note' => null,
            ]
        ];
        $response = $this->post(route('subject-attendance-store'), [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'subject' => $this->subject->id,
            'attendance_date' => '2025-10-08',
            'date' => '2025-10-08',
            'attendance' => $attendanceData,
        ]);
        $response->assertRedirect('subject-wise-attendance');
        $this->assertDatabaseHas('sm_subject_attendances', [
            'student_id' => $this->student->id,
            'attendance_type' => 'A',
            'attendance_date' => '2025-10-08',
        ]);
    }

    public function test_store_attendance_second_with_required_data()
    {
        $attendanceData = [
            $this->studentRecord->id => [
                'student' => $this->student->id,
                'class' => $this->class->id,
                'section' => $this->section->id,
                'attendance_type' => 'P',
                'note' => 'Present',
            ]
        ];
        $response = $this->post(route('subject-attendance-store-second'), [
            'subject' => $this->subject->id,
            'attendance_date' => '2025-10-08',
            'attendance' => $attendanceData,
        ]);
        $response->assertOk();
        $this->assertDatabaseHas('sm_subject_attendances', [
            'student_id' => $this->student->id,
            'attendance_type' => 'P',
            'attendance_date' => '2025-10-08',
        ]);
    }

    public function test_subject_holiday_store_requires_fields()
    {
        $response = $this->post(route('student-subject-holiday-store'), []);
        $response->assertStatus(302);
    }

    public function test_subject_holiday_store_with_valid_data()
    {
        $response = $this->post(route('student-subject-holiday-store'), [
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'attendance_date' => '2025-10-08',
            'subject_id' => $this->subject->id,
            'purpose' => 'mark'
        ]);
        $response->assertRedirect('subject-wise-attendance');
        $this->assertDatabaseHas('sm_subject_attendances', [
            'attendance_type' => 'H',
            'attendance_date' => '2025-10-08',
        ]);
    }

    public function test_subject_attendance_report_shows_report_page()
    {
        $response = $this->get(route('subject-attendance-report'));
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.studentInformation.subject_attendance_report_view');
        $response->assertViewHas('classes');
    }

    public function test_subject_attendance_report_search_requires_fields()
    {
        $response = $this->post(route('subject-attendance-report-search'), []);
        $response->assertSessionHasErrors(['year', 'month', 'class', 'section']);
    }

    public function test_subject_attendance_report_search_with_required_data()
    {
        $response = $this->post(route('subject-attendance-report-search'), [
            'year' => 2025,
            'month' => 10,
            'class' => $this->class->id,
            'section' => $this->section->id,
        ]);
        if ($response->getStatusCode() == 302) {
            $response->assertSessionHas('message');
        } else {
            $response->assertStatus(200);
            $response->assertViewIs('backEnd.studentInformation.subject_attendance_report_view');
        }
    }

    public function test_subject_attendance_average_report_shows_page()
    {
        $response = $this->get('/subject-attendance-average-report');
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.studentInformation.subject_attendance_report_average_view');
        $response->assertViewHas('classes');
    }

    public function test_subject_attendance_average_report_search_requires_fields()
    {
        $response = $this->post('/subject-attendance-average-report', []);
        $response->assertSessionHasErrors(['year', 'month', 'class_id', 'section_id']);
    }

    public function test_subject_wise_attendance_import_shows_import_page()
    {
        $response = $this->get(route('subject-wise-attendance-import'));
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.studentInformation.subject_wise_attendance_import');
        $response->assertViewHas('classes');
    }

    public function test_subject_wise_attendance_bulk_store_requires_fields()
    {
        Storage::fake('local');
        $response = $this->post(route('subject-wise-attendance-bulk-store'), []);
        $response->assertStatus(302);
    }

    public function test_subject_wise_attendance_bulk_store_with_valid_file()
    {
        Storage::fake('local');
        $file = UploadedFile::fake()->create('attendance.xlsx', 100, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response = $this->post(route('subject-wise-attendance-bulk-store'), [
            'file' => $file,
            'class' => $this->class->id,
            'section' => $this->section->id,
            'subject_id' => $this->subject->id,
        ]);
        $response->assertRedirect();
    }
}
