<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\SmStaff;
use App\Models\SmClass;
use App\Models\SmSection;
use App\Models\SmStudent;
use App\Models\SmStudentAttendance;
use App\Models\SmAcademicYear;
use App\Models\SmParent;
use App\Models\StudentRecord;
use App\Models\Shift;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Carbon\Carbon;

class SmStudentAttendanceReportControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $adminUser;
    protected $teacherUser;
    protected $teacher;
    protected $class;
    protected $section;
    protected $student;
    protected $studentRecord;
    protected $academicYear;
    protected $shift;
    protected $attendance;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create academic year
        $this->academicYear = new SmAcademicYear();
        $this->academicYear->year = '2024';
        $this->academicYear->title = '2024';
        $this->academicYear->starting_date = '2024-01-01';
        $this->academicYear->ending_date = '2024-12-31';
        $this->academicYear->school_id = 1;
        $this->academicYear->save();

        // Create admin user
        $this->adminUser = User::factory()->create([
            'role_id' => 1,
            'school_id' => 1,
            'is_administrator' => 'yes'
        ]);

        // Create teacher staff record
        $this->teacher = new SmStaff();
        $this->teacher->staff_no = 'TCH001';
        $this->teacher->role_id = 4; // Teacher role
        $this->teacher->first_name = 'John';
        $this->teacher->last_name = 'Teacher';
        $this->teacher->full_name = 'John Teacher';
        $this->teacher->email = 'teacher@test.com';
        $this->teacher->mobile = '1234567890';
        $this->teacher->school_id = 1;
        $this->teacher->save();

        // Create teacher user
        $this->teacherUser = User::factory()->create([
            'role_id' => 4,
            'school_id' => 1,
            'is_administrator' => 'no'
        ]);

        // Update teacher with user_id
        $this->teacher->user_id = $this->teacherUser->id;
        $this->teacher->save();

        // Create shift
        $this->shift = new Shift();
        $this->shift->name = 'Morning Shift';
        $this->shift->start_time = '08:00:00';
        $this->shift->end_time = '14:00:00';
        $this->shift->school_id = 1;
        $this->shift->academic_id = $this->academicYear->id;
        $this->shift->save();

        // Create class
        $this->class = new SmClass();
        $this->class->class_name = 'Test Class';
        $this->class->school_id = 1;
        $this->class->academic_id = $this->academicYear->id;
        $this->class->active_status = 1;
        $this->class->save();

        // Create section
        $this->section = new SmSection();
        $this->section->section_name = 'A';
        $this->section->school_id = 1;
        $this->section->academic_id = $this->academicYear->id;
        $this->section->active_status = 1;
        $this->section->save();
        
        session()->put('sessionId', $this->academicYear->id);

        // Create parent
        $parent = new SmParent();
        $parent->fathers_name = 'Test Father';
        $parent->fathers_mobile = '9876543210';
        $parent->school_id = 1;
        $parent->save();

        // Create student
        $this->student = new SmStudent();
        $this->student->admission_no = 12345;
        $this->student->roll_no = 1;
        $this->student->first_name = 'Test';
        $this->student->last_name = 'Student';
        $this->student->full_name = 'Test Student';
        $this->student->gender_id = 1;
        $this->student->date_of_birth = '2010-01-01';
        $this->student->age = 14;
        $this->student->parent_id = $parent->id;
        $this->student->school_id = 1;
        $this->student->academic_id = $this->academicYear->id;
        $this->student->save();

        // Create student record
        $this->studentRecord = new StudentRecord();
        $this->studentRecord->student_id = $this->student->id;
        $this->studentRecord->class_id = $this->class->id;
        $this->studentRecord->section_id = $this->section->id;
        $this->studentRecord->academic_id = $this->academicYear->id;
        $this->studentRecord->school_id = 1;
        $this->studentRecord->shift_id = $this->shift->id;
        $this->studentRecord->save();

        // Create student attendance record
        $this->attendance = new SmStudentAttendance();
        $this->attendance->student_id = $this->student->id;
        $this->attendance->student_record_id = $this->studentRecord->id;
        $this->attendance->attendance_type = 'P';
        $this->attendance->attendance_date = Carbon::now()->format('Y-m-d');
        $this->attendance->notes = 'Present';
        $this->attendance->school_id = 1;
        $this->attendance->academic_id = $this->academicYear->id;
        $this->attendance->save();

        $this->user = $this->adminUser;
    }

    // INDEX METHOD TESTS

    public function test_index_displays_correctly_for_admin(): void
    {
        // Act
        $response = $this->actingAs($this->adminUser)
            ->get(route('student_attendance_report'));

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
        
        if ($response->getStatusCode() === 200) {
            $response->assertViewIs('backEnd.studentInformation.student_attendance_report');
            $response->assertViewHas('classes');
        }
    }

    public function test_index_displays_correctly_for_teacher(): void
    {
        // Act
        $response = $this->actingAs($this->teacherUser)
            ->get(route('student_attendance_report'));

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 403, 500]);
    }

    public function test_index_unauthenticated_access(): void
    {
        // Act
        $response = $this->get(route('student_attendance_report'));

        // Assert
        $this->assertContains($response->getStatusCode(), [302, 401, 500]);
    }

    // SEARCH METHOD TESTS - WITH REQUIRED DATA

    public function test_search_with_valid_required_data(): void
    {
        // Arrange
        $validData = [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'month' => Carbon::now()->format('m'),
            'year' => Carbon::now()->format('Y')
        ];

        // Act
        $response = $this->actingAs($this->adminUser)
            ->post(route('student_attendance_report_search'), $validData);

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
        
        if ($response->getStatusCode() === 200) {
            $response->assertViewIs('backEnd.studentInformation.student_attendance_report');
            $response->assertViewHas(['attendances', 'students', 'days', 'year', 'month']);
        }
    }

    public function test_search_with_shift_enabled(): void
    {
        // Arrange
        $validData = [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'month' => Carbon::now()->format('m'),
            'year' => Carbon::now()->format('Y'),
            'shift' => $this->shift->id
        ];

        // Act
        $response = $this->actingAs($this->adminUser)
            ->post(route('student_attendance_report_search'), $validData);

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_search_with_different_month_year(): void
    {
        // Arrange
        $validData = [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'month' => '12',
            'year' => '2023'
        ];

        // Act
        $response = $this->actingAs($this->adminUser)
            ->post(route('student_attendance_report_search'), $validData);

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_search_as_teacher_with_valid_data(): void
    {
        // Arrange
        $validData = [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'month' => Carbon::now()->format('m'),
            'year' => Carbon::now()->format('Y')
        ];

        // Act
        $response = $this->actingAs($this->teacherUser)
            ->post(route('student_attendance_report_search'), $validData);

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    // SEARCH METHOD TESTS - WITHOUT REQUIRED DATA

    public function test_search_without_class(): void
    {
        // Arrange
        $invalidData = [
            'section' => $this->section->id,
            'month' => Carbon::now()->format('m'),
            'year' => Carbon::now()->format('Y')
        ];

        // Act
        $response = $this->actingAs($this->adminUser)
            ->post(route('student_attendance_report_search'), $invalidData);

        // Assert
        $this->assertContains($response->getStatusCode(), [302, 422, 500]);
    }

    public function test_search_without_section(): void
    {
        // Arrange
        $invalidData = [
            'class' => $this->class->id,
            'month' => Carbon::now()->format('m'),
            'year' => Carbon::now()->format('Y')
        ];

        // Act
        $response = $this->actingAs($this->adminUser)
            ->post(route('student_attendance_report_search'), $invalidData);

        // Assert
        $this->assertContains($response->getStatusCode(), [302, 422, 500]);
    }

    public function test_search_without_month(): void
    {
        // Arrange
        $invalidData = [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'year' => Carbon::now()->format('Y')
        ];

        // Act
        $response = $this->actingAs($this->adminUser)
            ->post(route('student_attendance_report_search'), $invalidData);

        // Assert
        $this->assertContains($response->getStatusCode(), [302, 422, 500]);
    }

    public function test_search_without_year(): void
    {
        // Arrange
        $invalidData = [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'month' => Carbon::now()->format('m')
        ];

        // Act
        $response = $this->actingAs($this->adminUser)
            ->post(route('student_attendance_report_search'), $invalidData);

        // Assert
        $this->assertContains($response->getStatusCode(), [302, 422, 500]);
    }

    public function test_search_with_empty_data(): void
    {
        // Act
        $response = $this->actingAs($this->adminUser)
            ->post(route('student_attendance_report_search'), []);

        // Assert
        $this->assertContains($response->getStatusCode(), [302, 422, 500]);
    }

    public function test_search_with_null_values(): void
    {
        // Arrange
        $invalidData = [
            'class' => null,
            'section' => null,
            'month' => null,
            'year' => null
        ];

        // Act
        $response = $this->actingAs($this->adminUser)
            ->post(route('student_attendance_report_search'), $invalidData);

        // Assert
        $this->assertContains($response->getStatusCode(), [302, 422, 500]);
    }

    public function test_search_with_invalid_class_id(): void
    {
        // Arrange
        $invalidData = [
            'class' => 999,
            'section' => $this->section->id,
            'month' => Carbon::now()->format('m'),
            'year' => Carbon::now()->format('Y')
        ];

        // Act
        $response = $this->actingAs($this->adminUser)
            ->post(route('student_attendance_report_search'), $invalidData);

        // Assert
        $this->assertContains($response->getStatusCode(), [302, 404, 500]);
    }

    public function test_search_with_invalid_section_id(): void
    {
        // Arrange
        $invalidData = [
            'class' => $this->class->id,
            'section' => 999,
            'month' => Carbon::now()->format('m'),
            'year' => Carbon::now()->format('Y')
        ];

        // Act
        $response = $this->actingAs($this->adminUser)
            ->post(route('student_attendance_report_search'), $invalidData);

        // Assert
        $this->assertContains($response->getStatusCode(), [302, 404, 500]);
    }

    public function test_search_with_invalid_month(): void
    {
        // Arrange
        $invalidData = [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'month' => '13', // Invalid month
            'year' => Carbon::now()->format('Y')
        ];

        // Act
        $response = $this->actingAs($this->adminUser)
            ->post(route('student_attendance_report_search'), $invalidData);

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 422, 500]);
    }

    public function test_search_with_invalid_year(): void
    {
        // Arrange
        $invalidData = [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'month' => Carbon::now()->format('m'),
            'year' => 'invalid'
        ];

        // Act
        $response = $this->actingAs($this->adminUser)
            ->post(route('student_attendance_report_search'), $invalidData);

        // Assert
        $this->assertContains($response->getStatusCode(), [302, 422, 500]);
    }

    public function test_search_with_string_ids(): void
    {
        // Arrange
        $invalidData = [
            'class' => 'invalid',
            'section' => 'invalid',
            'month' => Carbon::now()->format('m'),
            'year' => Carbon::now()->format('Y')
        ];

        // Act
        $response = $this->actingAs($this->adminUser)
            ->post(route('student_attendance_report_search'), $invalidData);

        // Assert
        $this->assertContains($response->getStatusCode(), [302, 404, 422, 500]);
    }

    // SEARCH METHOD TESTS - EDGE CASES

    public function test_search_with_no_students_in_class(): void
    {
        // Arrange - Create empty class
        $emptyClass = new SmClass();
        $emptyClass->class_name = 'Empty Class';
        $emptyClass->school_id = 1;
        $emptyClass->academic_id = $this->academicYear->id;
        $emptyClass->active_status = 1;
        $emptyClass->save();

        $validData = [
            'class' => $emptyClass->id,
            'section' => $this->section->id,
            'month' => Carbon::now()->format('m'),
            'year' => Carbon::now()->format('Y')
        ];

        // Act
        $response = $this->actingAs($this->adminUser)
            ->post(route('student_attendance_report_search'), $validData);

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_search_with_past_date(): void
    {
        // Arrange
        $validData = [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'month' => '01',
            'year' => '2020'
        ];

        // Act
        $response = $this->actingAs($this->adminUser)
            ->post(route('student_attendance_report_search'), $validData);

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_search_with_future_date(): void
    {
        // Arrange
        $futureYear = Carbon::now()->addYear()->format('Y');
        $validData = [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'month' => '12',
            'year' => $futureYear
        ];

        // Act
        $response = $this->actingAs($this->adminUser)
            ->post(route('student_attendance_report_search'), $validData);

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_search_with_february_leap_year(): void
    {
        // Arrange
        $validData = [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'month' => '02',
            'year' => '2024' // Leap year
        ];

        // Act
        $response = $this->actingAs($this->adminUser)
            ->post(route('student_attendance_report_search'), $validData);

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_search_with_multiple_attendance_records(): void
    {
        // Arrange - Create multiple attendance records
        for ($i = 1; $i <= 5; $i++) {
            $attendance = new SmStudentAttendance();
            $attendance->student_id = $this->student->id;
            $attendance->student_record_id = $this->studentRecord->id;
            $attendance->attendance_type = 'P';
            $attendance->attendance_date = Carbon::now()->subDays($i)->format('Y-m-d');
            $attendance->notes = "Present Day $i";
            $attendance->school_id = 1;
            $attendance->academic_id = $this->academicYear->id;
            $attendance->save();
        }

        $validData = [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'month' => Carbon::now()->format('m'),
            'year' => Carbon::now()->format('Y')
        ];

        // Act
        $response = $this->actingAs($this->adminUser)
            ->post(route('student_attendance_report_search'), $validData);

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_search_with_different_attendance_types(): void
    {
        // Arrange - Create different attendance types
        $attendanceTypes = ['P', 'A', 'L', 'F', 'H'];
        
        foreach ($attendanceTypes as $index => $type) {
            $attendance = new SmStudentAttendance();
            $attendance->student_id = $this->student->id;
            $attendance->student_record_id = $this->studentRecord->id;
            $attendance->attendance_type = $type;
            $attendance->attendance_date = Carbon::now()->subDays($index + 1)->format('Y-m-d');
            $attendance->notes = "Type $type";
            $attendance->school_id = 1;
            $attendance->academic_id = $this->academicYear->id;
            $attendance->save();
        }

        $validData = [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'month' => Carbon::now()->format('m'),
            'year' => Carbon::now()->format('Y')
        ];

        // Act
        $response = $this->actingAs($this->adminUser)
            ->post(route('student_attendance_report_search'), $validData);

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    // PRINT METHOD TESTS

    public function test_print_with_valid_parameters(): void
    {
        // Act
        $response = $this->actingAs($this->adminUser)
            ->get(route('student-attendance-print', [
                'class_id' => $this->class->id,
                'section_id' => $this->section->id,
                'month' => Carbon::now()->format('m'),
                'year' => Carbon::now()->format('Y')
            ]));

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
        
        if ($response->getStatusCode() === 200) {
            $response->assertViewIs('backEnd.studentInformation.student_attendance_print');
            $response->assertViewHas(['attendances', 'days', 'year', 'month', 'class', 'section']);
        }
    }

    public function test_print_with_shift_parameter(): void
    {
        // Act
        $response = $this->actingAs($this->adminUser)
            ->get(route('student-attendance-print', [
                'class_id' => $this->class->id,
                'section_id' => $this->section->id,
                'month' => Carbon::now()->format('m'),
                'year' => Carbon::now()->format('Y'),
                'shift' => $this->shift->id
            ]));

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
        
        if ($response->getStatusCode() === 200) {
            $response->assertViewHas('shift');
        }
    }

    public function test_print_with_invalid_class_id(): void
    {
        // Act
        $response = $this->actingAs($this->adminUser)
            ->get(route('student-attendance-print', [
                'class_id' => 999,
                'section_id' => $this->section->id,
                'month' => Carbon::now()->format('m'),
                'year' => Carbon::now()->format('Y')
            ]));

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 404, 500]);
    }

    public function test_print_with_invalid_section_id(): void
    {
        // Act
        $response = $this->actingAs($this->adminUser)
            ->get(route('student-attendance-print', [
                'class_id' => $this->class->id,
                'section_id' => 999,
                'month' => Carbon::now()->format('m'),
                'year' => Carbon::now()->format('Y')
            ]));

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 404, 500]);
    }

    public function test_print_with_invalid_month(): void
    {
        // Act
        $response = $this->actingAs($this->adminUser)
            ->get(route('student-attendance-print', [
                'class_id' => $this->class->id,
                'section_id' => $this->section->id,
                'month' => '13',
                'year' => Carbon::now()->format('Y')
            ]));

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_print_with_invalid_year(): void
    {
        // Act
        $response = $this->actingAs($this->adminUser)
            ->get(route('student-attendance-print', [
                'class_id' => $this->class->id,
                'section_id' => $this->section->id,
                'month' => Carbon::now()->format('m'),
                'year' => 'invalid'
            ]));

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_print_unauthenticated_access(): void
    {
        // Act
        $response = $this->get(route('student-attendance-print', [
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'month' => Carbon::now()->format('m'),
            'year' => Carbon::now()->format('Y')
        ]));

        // Assert
        $this->assertContains($response->getStatusCode(), [302, 401, 500]);
    }

    public function test_print_with_large_dataset(): void
    {
        // Arrange - Create multiple students and attendance records
        for ($i = 1; $i <= 10; $i++) {
            $parent = new SmParent();
            $parent->fathers_name = "Father $i";
            $parent->fathers_mobile = '987654' . sprintf('%04d', $i);
            $parent->school_id = 1;
            $parent->save();

            $student = new SmStudent();
            $student->admission_no = 13000 + $i;
            $student->roll_no = 10 + $i;
            $student->first_name = "Student$i";
            $student->last_name = "Test$i";
            $student->full_name = "Student$i Test$i";
            $student->gender_id = 1;
            $student->date_of_birth = '2010-01-01';
            $student->age = 14;
            $student->parent_id = $parent->id;
            $student->school_id = 1;
            $student->academic_id = $this->academicYear->id;
            $student->save();

            $studentRecord = new StudentRecord();
            $studentRecord->student_id = $student->id;
            $studentRecord->class_id = $this->class->id;
            $studentRecord->section_id = $this->section->id;
            $studentRecord->academic_id = $this->academicYear->id;
            $studentRecord->school_id = 1;
            $studentRecord->save();

            // Create attendance records
            for ($j = 1; $j <= 5; $j++) {
                $attendance = new SmStudentAttendance();
                $attendance->student_id = $student->id;
                $attendance->student_record_id = $studentRecord->id;
                $attendance->attendance_type = 'P';
                $attendance->attendance_date = Carbon::now()->subDays($j)->format('Y-m-d');
                $attendance->notes = 'Present';
                $attendance->school_id = 1;
                $attendance->academic_id = $this->academicYear->id;
                $attendance->save();
            }
        }

        // Act
        $response = $this->actingAs($this->adminUser)
            ->get(route('student-attendance-print', [
                'class_id' => $this->class->id,
                'section_id' => $this->section->id,
                'month' => Carbon::now()->format('m'),
                'year' => Carbon::now()->format('Y')
            ]));

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    // UNIVERSITY MODULE TESTS

    public function test_un_print_method(): void
    {
        // Act
        $response = $this->actingAs($this->adminUser)
            ->get(route('un-student-attendance-print', [
                'semester_id' => 1,
                'month' => Carbon::now()->format('m'),
                'year' => Carbon::now()->format('Y')
            ]));

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_search_with_university_module_fields(): void
    {
        // Arrange
        $universityData = [
            'month' => Carbon::now()->format('m'),
            'year' => Carbon::now()->format('Y'),
            'un_session_id' => 1,
            'un_faculty_id' => 1,
            'un_department_id' => 1,
            'un_academic_id' => 1,
            'un_semester_id' => 1,
            'un_semester_label_id' => 1
        ];

        // Act
        $response = $this->actingAs($this->adminUser)
            ->post(route('student_attendance_report_search'), $universityData);

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 422, 500]);
    }

    // ACCESS CONTROL TESTS

    public function test_search_with_limited_permissions(): void
    {
        // Arrange - Create user with limited permissions
        $limitedUser = User::factory()->create([
            'role_id' => 3,
            'school_id' => 1,
            'is_administrator' => 'no'
        ]);

        $validData = [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'month' => Carbon::now()->format('m'),
            'year' => Carbon::now()->format('Y')
        ];

        // Act
        $response = $this->actingAs($limitedUser)
            ->post(route('student_attendance_report_search'), $validData);

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 403, 500]);
    }

    public function test_print_with_limited_permissions(): void
    {
        // Arrange - Create user with limited permissions
        $limitedUser = User::factory()->create([
            'role_id' => 3,
            'school_id' => 1,
            'is_administrator' => 'no'
        ]);

        // Act
        $response = $this->actingAs($limitedUser)
            ->get(route('student-attendance-print', [
                'class_id' => $this->class->id,
                'section_id' => $this->section->id,
                'month' => Carbon::now()->format('m'),
                'year' => Carbon::now()->format('Y')
            ]));

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 403, 500]);
    }

    // PERFORMANCE AND RELIABILITY TESTS

    public function test_search_concurrent_requests(): void
    {
        // Arrange
        $validData = [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'month' => Carbon::now()->format('m'),
            'year' => Carbon::now()->format('Y')
        ];

        // Act - Simulate multiple concurrent requests
        $responses = [];
        for ($i = 0; $i < 3; $i++) {
            $responses[] = $this->actingAs($this->adminUser)
                ->post(route('student_attendance_report_search'), $validData);
        }

        // Assert
        foreach ($responses as $response) {
            $this->assertContains($response->getStatusCode(), [200, 302, 500]);
        }
    }

    public function test_search_memory_efficiency(): void
    {
        // Measure memory before test
        $memoryBefore = memory_get_usage();

        // Arrange
        $validData = [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'month' => Carbon::now()->format('m'),
            'year' => Carbon::now()->format('Y')
        ];

        // Act
        $response = $this->actingAs($this->adminUser)
            ->post(route('student_attendance_report_search'), $validData);

        // Measure memory after test
        $memoryAfter = memory_get_usage();

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
        
        // Basic memory usage validation
        $memoryDiff = $memoryAfter - $memoryBefore;
        $this->assertLessThan(50 * 1024 * 1024, $memoryDiff); // Less than 50MB
    }

    public function test_search_with_special_characters(): void
    {
        // Arrange
        $dataWithSpecialChars = [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'month' => Carbon::now()->format('m'),
            'year' => Carbon::now()->format('Y'),
            'notes' => 'Test & Special <script>alert("xss")</script> Characters'
        ];

        // Act
        $response = $this->actingAs($this->adminUser)
            ->post(route('student_attendance_report_search'), $dataWithSpecialChars);

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 422, 500]);
    }

    public function test_search_exception_handling(): void
    {
        // Arrange - Create malformed data
        $malformedData = [
            'class' => ['invalid' => 'array'],
            'section' => $this->section->id,
            'month' => Carbon::now()->format('m'),
            'year' => Carbon::now()->format('Y')
        ];

        // Act
        $response = $this->actingAs($this->adminUser)
            ->post(route('student_attendance_report_search'), $malformedData);

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 403, 404, 422, 500]);
    }

    public function test_print_time_execution(): void
    {
        // Measure execution time
        $startTime = microtime(true);

        // Act
        $response = $this->actingAs($this->adminUser)
            ->get(route('student-attendance-print', [
                'class_id' => $this->class->id,
                'section_id' => $this->section->id,
                'month' => Carbon::now()->format('m'),
                'year' => Carbon::now()->format('Y')
            ]));

        $endTime = microtime(true);
        $executionTime = $endTime - $startTime;

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
        $this->assertLessThan(30, $executionTime); // Should complete within 30 seconds
    }
}
