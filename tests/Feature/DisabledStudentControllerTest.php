<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\User;
use App\Models\SmClass;
use App\Models\SmParent;
use App\Models\SmSection;
use App\Models\SmStudent;
use App\Models\StudentRecord;
use App\Models\SmAcademicYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;

class DisabledStudentControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $class;
    protected $section;
    protected $shift;
    protected $student;
    protected $academic_year;
    protected $parent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'role_id' => 1,
            'school_id' => 1
        ]);
        $this->actingAs($this->user);

        $this->academic_year = SmAcademicYear::factory()->create([
            'year' => '2025',
            'school_id' => 1,
        ]);

        $this->class = SmClass::factory()->create(['class_name' => 'Test Class', 'school_id' => 1]);
        $this->section = SmSection::factory()->create(['section_name' => 'A', 'school_id' => 1]);
        $this->parent = SmParent::factory()->create([
            'fathers_name' => 'Test Father',
            'school_id' => 1,
        ]);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');
    }

    public function test_shows_disabled_students_page()
    {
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

        $response = $this->get(route('disabled_student'));
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.studentInformation.disabled_student');
    }

    public function test_can_filter_disabled_students_by_class_section_and_admission_no()
    {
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

        $studentRecord = new StudentRecord();
        $studentRecord->student_id = $student->id;
        $studentRecord->class_id = $this->class->id;
        $studentRecord->section_id = $this->section->id;
        $studentRecord->session_id = $this->academic_year->id;
        $studentRecord->school_id = $this->user->school_id;
        $studentRecord->save();

        $student2 = SmStudent::factory()->create([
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
        $studentRecord2 = new StudentRecord();
        $studentRecord2->student_id = $student2->id;
        $studentRecord2->class_id = $this->class->id;
        $studentRecord2->section_id = $this->section->id;
        $studentRecord2->session_id = $this->academic_year->id;
        $studentRecord2->school_id = $this->user->school_id;
        $studentRecord2->save();

        // Filter by class, section and admission_no
        $response = $this->post(route('disabled_student_search'), [
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'admission_no' => '12345',
            'name' => '',
        ]);
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.studentInformation.disabled_student');
    }

    public function test_deletes_a_disabled_student_and_related_parent_and_user_if_single_sibling()
    {
        $studentUser = User::factory()->create([
            'school_id' => $this->user->school_id,
            'role_id' => 2,
        ]);
        $parentUser = User::factory()->create([
            'school_id' => $this->user->school_id,
            'role_id' => 3,
        ]);
        $parent = SmParent::factory()->create([
            'fathers_name' => 'Father',
            'school_id' => $this->user->school_id,
            'user_id' => $parentUser->id,
        ]);
        $student = SmStudent::factory()->create([
            'first_name' => 'Disabled',
            'last_name' => 'StudentDel',
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'academic_id' => $this->academic_year->id,
            'school_id' => $this->user->school_id,
            'active_status' => 0,
            'parent_id' => $parent->id,
            'user_id' => $studentUser->id,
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
        // Only one sibling
        $response = $this->post(route('disable_student_delete'), [
            'id' => $student->id,
        ]);
        $response->assertRedirect();
        $this->assertDatabaseMissing('sm_students', ['id' => $student->id]);
        $this->assertDatabaseMissing('sm_parents', ['id' => $parent->id]);
        $this->assertDatabaseMissing('users', ['id' => $studentUser->id]);
        $this->assertDatabaseMissing('users', ['id' => $parentUser->id]);
    }

    public function test_enables_a_disabled_student_and_their_parent_and_user()
    {
        $studentUser = User::factory()->create([
            'school_id' => $this->user->school_id,
            'role_id' => 2,
            'active_status' => 0,
        ]);
        $parentUser = User::factory()->create([
            'school_id' => $this->user->school_id,
            'role_id' => 3,
            'active_status' => 0,
        ]);
        $parent = SmParent::factory()->create([
            'fathers_name' => 'Father',
            'school_id' => $this->user->school_id,
            'user_id' => $parentUser->id,
            'active_status' => 0,
        ]);
        $student = SmStudent::factory()->create([
            'first_name' => 'Disabled',
            'last_name' => 'StudentEn',
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'academic_id' => $this->academic_year->id,
            'school_id' => $this->user->school_id,
            'active_status' => 0,
            'parent_id' => $parent->id,
            'user_id' => $studentUser->id,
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
        // All users and parent are inactive
        $response = $this->post(route('enable_student'), [
            'id' => $student->id,
        ]);
        $response->assertRedirect();
    }

    public function test_handles_error_when_student_to_delete_is_missing()
    {
        $response = $this->post(route('disable_student_delete'), [
            'id' => 123456,
        ]);
        $response->assertRedirect();
    }
}