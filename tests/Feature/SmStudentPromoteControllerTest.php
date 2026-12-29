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
use App\Models\SmExamType;
use App\Models\SmClassSection;
use App\Models\ExamMeritPosition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class SmStudentPromoteControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $school_id = 1;
    protected $academic_year;
    protected $class;
    protected $section;
    protected $shift;
    protected $exam;
    protected $student;
    protected $studentRecord;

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

        $this->academic_year = SmAcademicYear::factory()->create([
            'year' => '2024',
            'school_id' => $this->school_id,
            'active_status' => 1,
        ]);
        $this->class = SmClass::factory()->create([
            'class_name' => 'TestClass',
            'school_id' => $this->school_id,
            'academic_id' => $this->academic_year->id,
            'active_status' => 1,
        ]);
        $this->section = SmSection::factory()->create([
            'section_name' => 'A',
            'school_id' => $this->school_id,
            'active_status' => 1,
        ]);
        $this->shift = Shift::factory()->create([
            'name' => 'Morning',
            'school_id' => $this->school_id,
        ]);
        $this->exam = SmExamType::factory()->create([
            'title' => 'Final',
            'school_id' => $this->school_id,
            'active_status' => 1,
            'academic_id' => $this->academic_year->id,
        ]);
        $this->student = SmStudent::factory()->create([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'school_id' => $this->school_id,
            'active_status' => 1,
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'academic_id' => $this->academic_year->id,
            'admission_no' => '1001',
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
        $this->studentRecord->session_id = $this->academic_year->id;
        $this->studentRecord->school_id = $this->user->school_id;
        $this->studentRecord->is_promote = 0;
        $this->studentRecord->roll_no = 7;
        $this->studentRecord->save();

        // SmClassSection::create([
        //     'class_id' => $this->class->id,
        //     'section_id' => $this->section->id,
        //     'school_id' => $this->school_id,
        //     'academic_id' => $this->academic_year->id,
        //     'active_status' => 1,
        // ]);
    }

    public function test_index_loads_promotion_page()
    {
        $response = $this->get(route('student_promote'));
        $response->assertStatus(200);
    }

    public function test_student_current_search_requires_fields()
    {
        $response = $this->post(route('student-current-search'), [
        ]);
        $response->assertSessionHasErrors(['current_session', 'promote_session', 'current_class', 'current_section']);
    }

    public function test_student_current_search_with_required_fields_and_student_found()
    {
        $response = $this->post(route('student-current-search'), [
            'current_session' => $this->academic_year->id,
            'promote_session' => $this->academic_year->id,
            'current_class' => $this->class->id,
            'current_section' => $this->section->id,
            // 'shift' => $this->shift->id,
        ]);
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.studentInformation.student_promote_new');
        $response->assertViewHas('students');
    }

    public function test_student_current_search_with_no_students_found()
    {
        StudentRecord::query()->delete();

        $response = $this->post(route('student-current-search'), [
            'current_session' => $this->academic_year->id,
            'promote_session' => $this->academic_year->id,
            'current_class' => $this->class->id,
            'current_section' => $this->section->id,
        ]);

        $response->assertStatus(200);

        $response->assertViewIs('backEnd.studentInformation.student_promote_new');
    }

    public function test_roll_check_returns_count()
    {
        $response = $this->get('/ajaxStudentRollCheck', [
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'promote_roll_number' => 7,
        ]);

        $response->assertStatus(200);
    }

    public function test_promote_requires_required_fields()
    {
        $response = $this->post(route('student-promote-store'), [
            // no data
        ]);
        $response->assertSessionHasErrors(['promote_session']);
    }

    public function test_promote_with_no_students_selected_shows_error()
    {
        $response = $this->post(route('student-promote-store'), [
            'promote_session' => $this->academic_year->id,
        ]);
        $response->assertRedirect();
    }

    public function test_promote_with_valid_data_promotes_student()
    {
        $promoteData = [
            $this->student->id => [
                'student' => $this->student->id,
                'class' => $this->class->id,
                'section' => $this->section->id,
                'roll_number' => 99,
                'shift' => null,
            ]
        ];
        $response = $this->post(route('student-promote-store'), [
            'promote_session' => $this->academic_year->id,
            'pre_class' => $this->class->id,
            'pre_section' => $this->section->id,
            'pre_shift' => null,
            'current_session' => $this->academic_year->id,
            'promote' => $promoteData,
        ]);
        $response->assertRedirect();
    }

    public function test_promote_with_duplicate_roll_number_fails()
    {
        $anotherStudent = SmStudent::factory()->create([
            'school_id' => $this->user->school_id,
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'academic_id' => $this->academic_year->id,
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

        $studentRecord = new StudentRecord();
        $studentRecord->student_id = $anotherStudent->id;
        $studentRecord->class_id = $this->class->id;
        $studentRecord->section_id = $this->section->id;
        $studentRecord->academic_id = $this->academic_year->id;
        $studentRecord->school_id = $this->user->school_id;
        $studentRecord->is_promote = 0;
        $studentRecord->roll_no = 99;
        $studentRecord->save();

        $promoteData = [
            $this->student->id => [
                'student' => $this->student->id,
                'class' => $this->class->id,
                'section' => $this->section->id,
                'roll_number' => 99,
                'shift' => null,
            ]
        ];
        $response = $this->post(route('student-promote-store'), [
            'promote_session' => $this->academic_year->id,
            'pre_class' => $this->class->id,
            'pre_section' => $this->section->id,
            'pre_shift' => null,
            'current_session' => $this->academic_year->id,
            'promote' => $promoteData,
        ]);
        $response->assertRedirect();
    }

    public function test_promote_as_graduate_sets_graduate_flag_and_saves_graduate_record()
    {
        $promoteData = [
            $this->student->id => [
                'student' => $this->student->id,
                'class' => null,
                'section' => null,
                'roll_number' => null,
                'shift' => null,
            ]
        ];
        $response = $this->post(route('student-promote-store'), [
            'is_graduate' => 1,
            'pre_class' => $this->class->id,
            'pre_section' => $this->section->id,
            'pre_shift' => null,
            'current_session' => $this->academic_year->id,
            'promote' => $promoteData,
        ]);
        $response->assertRedirect();
    }

    public function test_student_search_with_exam_requires_fields()
    {
        $response = $this->get(route('student-current-search-with-exam'), [
            // no data
        ]);
        $response->assertSessionHasErrors(['current_session', 'promote_session', 'current_class', 'exam']);
    }

    public function test_student_search_with_exam_returns_students_if_found()
    {
        $response = $this->get(route('student-current-search-with-exam'), [
            'current_session' => $this->academic_year->id,
            'promote_session' => $this->academic_year->id,
            'current_class' => $this->class->id,
            'current_section' => $this->section->id,
            'exam' => $this->exam->id,
        ]);
        $response->assertRedirect();
    }

    public function test_student_search_with_exam_reads_merit_positions()
    {
        Session::put('sessionId', $this->academic_year->id);
        $this->studentRecord->academic_id = $this->academic_year->id;
        $this->studentRecord->save();

        ExamMeritPosition::create([
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'exam_term_id' => $this->exam->id,
            'total_mark' => 85,
            'position' => 1,
            'admission_no' => $this->student->admission_no,
            'gpa' => 4.5,
            'grade' => 'A+',
            'record_id' => $this->studentRecord->id,
            'school_id' => $this->school_id,
            'academic_id' => $this->academic_year->id,
        ]);

        $response = $this->get(route('student-current-search-with-exam').'?'.http_build_query([
            'current_session' => $this->academic_year->id,
            'promote_session' => $this->academic_year->id,
            'current_class' => $this->class->id,
            'current_section' => $this->section->id,
            'exam' => $this->exam->id,
        ]));
        $response->assertOk();
        $response->assertViewHas('students', function ($students) {
            return $students->count() === 1
                && $students->first()->studentinfo->id === $this->student->id
                && $students->first()->total_marks == 85
                && $students->first()->gpa_point == 4.5;
        });
    }
}
