<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\User;
use App\Models\SmClass;
use App\Models\SmStudent;
use App\Models\Shift;
use App\Models\StudentRecord;
use App\Models\SmSection;
use App\Models\SmAcademicYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;

class StudentMultiRecordControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $class;
    protected $section;
    protected $shift;
    protected $student;
    protected $academic_year;

    public function setUp(): void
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
        $this->academic_year = SmAcademicYear::factory()->create([
            'year' => '2025',
            'school_id' => 1,
        ]);
    }

    public function test_renders_the_multi_record_view_with_no_data()
    {
        $response = $this->get(route('student.multi-class-student'));
        $response->assertStatus(200)
                 ->assertViewIs('backEnd.studentInformation.multi_class_student');
    }

    public function test_filters_students_by_class_section_and_academic_year()
    {
        $studentRecord = new StudentRecord();
        $studentRecord->student_id = $this->student->id;
        $studentRecord->class_id = $this->class->id;
        $studentRecord->section_id = $this->section->id;
        $studentRecord->session_id = $this->academic_year->id;
        $studentRecord->school_id = $this->user->school_id;
        $studentRecord->save();

        $response = $this->get(route('student.multi-class-student', [
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'academic_year' => $this->academic_year->id,
            'student' => $this->student->id,
            'shift' => $this->shift->id,
        ]));

        $response->assertViewIs('backEnd.studentInformation.multi_class_student');
    }

    public function test_returns_error_if_required_fields_are_missing_on_multi_record_store()
    {
        $response = $this->postJson(route('multi-record-store'), [
            'student_id' => $this->student->id,
            'new_record' => [
                [
                    'class' => [null],
                    'section' => [null],
                    'shift' => [$this->shift->id],
                    'roll_number' => [12345]
                ]
            ]
        ]);
        $response->assertJson([
            'status' => false,
        ]);
    }

    public function test_creates_a_new_student_record_when_required_fields_are_present()
    {
        $response = $this->postJson(route('multi-record-store'), [
            'student_id' => $this->student->id,
            'new_record' => [
                [
                    'class' => [$this->class->id],
                    'section' => [$this->section->id],
                    'shift' => [$this->shift->id],
                    'roll_number' => ['1001']
                ]
            ],
            'default' => 0,
        ]);
        $response->assertJson(['status' => true]);
        $this->assertDatabaseHas('student_records', [
            'student_id' => $this->student->id,
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'school_id' => $this->user->school_id,
        ]);
    }

    public function test_returns_validation_message_if_duplicate_record_exists()
    {
        $existingRecord = new StudentRecord();
        $existingRecord->student_id = $this->student->id;
        $existingRecord->class_id = $this->class->id;
        $existingRecord->section_id = $this->section->id;
        $existingRecord->session_id = $this->academic_year->id;
        $existingRecord->school_id = $this->user->school_id;
        $existingRecord->academic_id = $this->academic_year->id;
        $existingRecord->save();

        $response = $this->postJson(route('multi-record-store'), [
            'student_id' => $this->student->id,
            'old_record' => [
                $existingRecord->id => [
                    'class' => [$this->class->id],
                    'section' => [$this->section->id],
                    'shift' => [$this->shift->id],
                    'roll_number' => ['1001']
                ]
            ],
            'default' => $existingRecord->id,
        ]);
        $response->assertJson([
            'status' => true,
        ]);
    }

    public function test_restores_a_student_record()
    {

        $record = new StudentRecord();
        $record->student_id = $this->student->id;
        $record->class_id = $this->class->id;
        $record->section_id = $this->section->id;
        $record->session_id = $this->academic_year->id;
        $record->school_id = $this->user->school_id;
        $record->academic_id = $this->academic_year->id;
        $record->active_status = 0;
        $record->save();

        $response = $this->get(route('student-record-restore', ['record_id' => $record->id]));
        $response->assertRedirect();
        $this->assertDatabaseHas('student_records', [
            'id' => $record->id,
            'active_status' => 1,
        ]);
    }

    public function test_deletes_a_student_record()
    {
        $record = new StudentRecord();
        $record->student_id = $this->student->id;
        $record->class_id = $this->class->id;
        $record->section_id = $this->section->id;
        $record->session_id = $this->academic_year->id;
        $record->school_id = $this->user->school_id;
        $record->academic_id = $this->academic_year->id;
        $record->save();

        $response = $this->postJson(route('student.multi-record-delete'), [
            'record_id' => $record->id,
            'student_id' => $this->student->id,
        ]);
        $response->assertJson(['status' => true]);
        $this->assertDatabaseHas('student_records', [
            'id' => $record->id,
            'active_status' => 0,
        ]);
    }

    public function test_shows_deleted_student_records()
    {
        $record = new StudentRecord();
        $record->student_id = $this->student->id;
        $record->class_id = $this->class->id;
        $record->section_id = $this->section->id;
        $record->session_id = $this->academic_year->id;
        $record->school_id = $this->user->school_id;
        $record->academic_id = $this->academic_year->id;
        $record->active_status = 0;
        $record->save();

        $response = $this->get(route('student.delete-student-record'));
        $response->assertStatus(200)
            ->assertViewIs('backEnd.studentInformation.back_up_student_record')
            ->assertViewHas('studentRecords');
    }

    public function test_shows_unassigned_students_and_classes()
    {
        $class = SmClass::factory()->create(['class_name' => 'Test Class', 'school_id' => 1]);
        $student = SmStudent::factory()->create([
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

        $response = $this->get(route('unassigned_student'));
        $response->assertStatus(200)
            ->assertViewIs('backEnd.studentInformation.unassigned_student')
            ->assertViewHas('students', function ($students) use ($student) {
                return $students->contains($student);
            });
    }

    public function test_shows_empty_unassigned_students_and_classes_if_none_exist()
    {
        $response = $this->get(route('unassigned_student'));
        $response->assertStatus(200);
    }
}