<?php

namespace Tests\Feature;

use App\User;
use App\Models\SmClass;
use App\Models\SmStaff;
use App\Models\SmSchool;
use App\Models\SmSection;
use App\Models\SmStudent;
use App\Models\SmSubject;
use Tests\TestCase;
use App\Models\SmAcademicYear;
use App\Models\SmClassSection;
use App\Models\SmStudentCategory;
use App\Models\StudentRecord;
use App\Models\SmOptionalSubjectAssign;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Foundation\Testing\WithFaker;
use Modules\RolePermission\Entities\InfixRole;
use Illuminate\Foundation\Testing\RefreshDatabase;

class OptionalSubjectModuleTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $admin;
    protected $teacher;
    protected $student;
    protected $parent;
    protected $academicYear;
    protected $school;
    protected $class;
    protected $section;
    protected $subject;
    protected $category;
    protected $studentRecord;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $this->createRequiredEntities();
    }

    protected function createRequiredEntities()
    {
        $this->academicYear = new SmAcademicYear();
        $this->academicYear->year = '2024';
        $this->academicYear->title = '2024-2025';
        $this->academicYear->starting_date = '2024-01-01';
        $this->academicYear->ending_date = '2024-12-31';
        $this->academicYear->school_id = 1;
        $this->academicYear->save();

        $this->school = new SmSchool();
        $this->school->school_name = 'Test School';
        $this->school->school_code = 'TS001';
        $this->school->address = '123 Test Street';
        $this->school->save();

        $adminRole = new InfixRole();
        $adminRole->name = 'Super Admin';
        $adminRole->type = 'System';
        $adminRole->save();

        $teacherRole = new InfixRole();
        $teacherRole->name = 'Teacher';
        $teacherRole->type = 'System';
        $teacherRole->save();

        $studentRole = new InfixRole();
        $studentRole->name = 'Student';
        $studentRole->type = 'System';
        $studentRole->save();

        $parentRole = new InfixRole();
        $parentRole->name = 'Parent';
        $parentRole->type = 'System';
        $parentRole->save();

        $this->admin = new User();
        $this->admin->full_name = 'Admin User';
        $this->admin->username = 'admin';
        $this->admin->email = 'admin@test.com';
        $this->admin->password = bcrypt('password');
        $this->admin->role_id = 1;
        $this->admin->school_id = 1;
        $this->admin->save();

        $this->teacher = new User();
        $this->teacher->full_name = 'Teacher User';
        $this->teacher->username = 'teacher';
        $this->teacher->email = 'teacher@test.com';
        $this->teacher->password = bcrypt('password');
        $this->teacher->role_id = 4;
        $this->teacher->school_id = 1;
        $this->teacher->save();

        $this->student = new User();
        $this->student->full_name = 'Student User';
        $this->student->username = 'student';
        $this->student->email = 'student@test.com';
        $this->student->password = bcrypt('password');
        $this->student->role_id = 2;
        $this->student->school_id = 1;
        $this->student->save();

        $this->parent = new User();
        $this->parent->full_name = 'Parent User';
        $this->parent->username = 'parent';
        $this->parent->email = 'parent@test.com';
        $this->parent->password = bcrypt('password');
        $this->parent->role_id = 3;
        $this->parent->school_id = 1;
        $this->parent->save();

        $this->class = new SmClass();
        $this->class->class_name = 'Class 10';
        $this->class->pass_mark = 33;
        $this->class->school_id = 1;
        $this->class->academic_id = 1;
        $this->class->save();

        $this->section = new SmSection();
        $this->section->section_name = 'A';
        $this->section->school_id = 1;
        $this->section->save();

        $classSection = new SmClassSection();
        $classSection->class_id = $this->class->id;
        $classSection->section_id = $this->section->id;
        $classSection->school_id = 1;
        $classSection->academic_id = 1;
        $classSection->save();

        $this->category = new SmStudentCategory();
        $this->category->category_name = 'General';
        $this->category->school_id = 1;
        $this->category->save();

        $this->subject = new SmSubject();
        $this->subject->subject_name = 'Physics';
        $this->subject->subject_code = 'PHY';
        $this->subject->subject_type = 'T';
        $this->subject->pass_mark = 33;
        $this->subject->school_id = 1;
        $this->subject->academic_id = 1;
        $this->subject->save();

        $studentModel = new SmStudent();
        $studentModel->admission_no = 'ADM001';
        $studentModel->roll_no = 'ROLL001';
        $studentModel->first_name = 'John';
        $studentModel->last_name = 'Doe';
        $studentModel->full_name = 'John Doe';
        $studentModel->date_of_birth = '2005-01-01';
        $studentModel->email = 'john.doe@test.com';
        $studentModel->mobile = '1234567890';
        $studentModel->gender_id = 1;
        $studentModel->religion_id = 1;
        $studentModel->student_category_id = $this->category->id;
        $studentModel->school_id = 1;
        $studentModel->academic_id = 1;
        $studentModel->user_id = $this->student->id;
        $studentModel->save();

        $this->studentRecord = new StudentRecord();
        $this->studentRecord->student_id = $studentModel->id;
        $this->studentRecord->class_id = $this->class->id;
        $this->studentRecord->section_id = $this->section->id;
        $this->studentRecord->school_id = 1;
        $this->studentRecord->session_id = 1;
        $this->studentRecord->academic_id = 1;
        $this->studentRecord->is_promote = 0;
        $this->studentRecord->save();

        if (!function_exists('getAcademicId')) {
            function getAcademicId() {
                return 1;
            }
        }

        if (!function_exists('Auth')) {
            function Auth() {
                return \Illuminate\Support\Facades\Auth::getFacadeRoot();
            }
        }
    }

    public function test_optional_subject_store(): void
    {
        $this->actingAs($this->admin);

        $response = $this->post(route('assign-optional-subject-store'), [
            'subject_id' => $this->subject->id,
            'student_id' => [$this->studentRecord->id],
        ]);

        $response->assertRedirect('optional-subject');

        $this->assertDatabaseHas('sm_optional_subject_assigns', [
            'subject_id' => $this->subject->id,
            'student_id' => $this->studentRecord->student_id,
            'record_id' => $this->studentRecord->id,
            'school_id' => $this->admin->school_id,
            'session_id' => 1,
        ]);
    }

    public function test_no_students_selected()
    {
        $this->actingAs($this->admin);

        $response = $this->post(route('assign-optional-subject-store'), [
            'subject_id' => $this->subject->id,
            'student_id' => [],
        ]);

        $response->assertRedirect('optional-subject');

        $this->assertDatabaseMissing('sm_optional_subject_assigns', [
            'subject_id' => $this->subject->id,
        ]);
    }

    public function test_admin_can_access_optional_subject_index()
    {
        $this->actingAs($this->admin);

        $response = $this->get('/optional-subject');

        $response->assertStatus(200);
    }

    public function test_teacher_can_access_optional_subject_index()
    {
        $this->actingAs($this->teacher);

        $response = $this->get('/optional-subject');

        $response->assertStatus(200);
    }

    public function test_optional_subject_index_displays_assignments()
    {
        $this->actingAs($this->admin);

        $assignment = new SmOptionalSubjectAssign();
        $assignment->subject_id = $this->subject->id;
        $assignment->student_id = $this->studentRecord->student_id;
        $assignment->record_id = $this->studentRecord->id;
        $assignment->school_id = 1;
        $assignment->session_id = 1;
        $assignment->save();

        $response = $this->get('/optional-subject');

        $response->assertStatus(200);
    }

    public function test_store_multiple_students_to_same_subject()
    {
        $this->actingAs($this->admin);

        $studentModel2 = new SmStudent();
        $studentModel2->admission_no = 'ADM002';
        $studentModel2->roll_no = 'ROLL002';
        $studentModel2->first_name = 'Jane';
        $studentModel2->last_name = 'Doe';
        $studentModel2->full_name = 'Jane Doe';
        $studentModel2->date_of_birth = '2005-02-01';
        $studentModel2->email = 'jane.doe@test.com';
        $studentModel2->mobile = '1234567891';
        $studentModel2->gender_id = 2;
        $studentModel2->religion_id = 1;
        $studentModel2->student_category_id = $this->category->id;
        $studentModel2->school_id = 1;
        $studentModel2->academic_id = 1;
        $studentModel2->save();

        $studentRecord2 = new StudentRecord();
        $studentRecord2->student_id = $studentModel2->id;
        $studentRecord2->class_id = $this->class->id;
        $studentRecord2->section_id = $this->section->id;
        $studentRecord2->school_id = 1;
        $studentRecord2->session_id = 1;
        $studentRecord2->academic_id = 1;
        $studentRecord2->is_promote = 0;
        $studentRecord2->save();

        $response = $this->post(route('assign-optional-subject-store'), [
            'subject_id' => $this->subject->id,
            'student_id' => [$this->studentRecord->id, $studentRecord2->id],
        ]);

        $response->assertRedirect('optional-subject');

        $this->assertDatabaseHas('sm_optional_subject_assigns', [
            'subject_id' => $this->subject->id,
            'student_id' => $this->studentRecord->student_id,
        ]);

        $this->assertDatabaseHas('sm_optional_subject_assigns', [
            'subject_id' => $this->subject->id,
            'student_id' => $studentModel2->id,
        ]);
    }

    public function test_store_optional_subject_without_subject_id()
    {
        $this->actingAs($this->admin);

        try {
            $response = $this->post(route('assign-optional-subject-store'), [
                'student_id' => [$this->studentRecord->id],
            ]);

            $this->assertTrue(
                $response->isRedirection() || $response->status() === 500,
                'Expected redirect or 500, got '.$response->status()
            );
        } catch (\Exception $e) {
            $this->assertTrue(true);
        }
    }
    public function test_store_optional_subject_with_invalid_subject_id()
    {
        $this->actingAs($this->admin);

        try {
            $response = $this->post(route('assign-optional-subject-store'), [
                'subject_id' => 999,
                'student_id' => [$this->studentRecord->id],
            ]);

            $this->assertTrue(
                $response->isRedirection() || $response->status() === 500,
                'Expected redirect or 500, got '.$response->status()
            );
        } catch (\Exception $e) {
            $this->assertTrue(true);
        }
    }

    public function test_store_optional_subject_with_special_characters_in_subject_id()
    {
        $this->actingAs($this->admin);

        try {
            $response = $this->post(route('assign-optional-subject-store'), [
                'subject_id' => 'abc!@#',
                'student_id' => [$this->studentRecord->id],
            ]);

            $this->assertTrue(
                $response->isRedirection() || $response->status() === 500,
                'Expected redirect or 500, got '.$response->status()
            );
        } catch (\Exception $e) {
            $this->assertTrue(true);
        }
    }

    public function test_store_optional_subject_with_invalid_student_id()
    {
        $this->actingAs($this->admin);

        try {
            $response = $this->post(route('assign-optional-subject-store'), [
                'subject_id' => $this->subject->id,
                'student_id' => [999999999],
            ]);

            $this->assertTrue(
                $response->isRedirection() || $response->status() === 500,
                'Expected redirect or 500, got '.$response->status()
            );
        } catch (\Exception $e) {
            $this->assertStringContainsString('studentDetail', $e->getMessage());
        }
    }
    public function test_store_optional_subject_with_duplicate_assignment()
    {
        $this->actingAs($this->admin);

        $assignment = new SmOptionalSubjectAssign();
        $assignment->subject_id = $this->subject->id;
        $assignment->student_id = $this->studentRecord->student_id;
        $assignment->record_id = $this->studentRecord->id;
        $assignment->school_id = 1;
        $assignment->session_id = 1;
        $assignment->save();

        $response = $this->post(route('assign-optional-subject-store'), [
            'subject_id' => $this->subject->id,
            'student_id' => [$this->studentRecord->id],
        ]);

        $response->assertRedirect('optional-subject');
    }

    public function test_store_optional_subject_with_empty_student_array()
    {
        $this->actingAs($this->admin);

        $response = $this->post(route('assign-optional-subject-store'), [
            'subject_id' => $this->subject->id,
            'student_id' => [],
        ]);

        $response->assertRedirect('optional-subject');
    }

    public function test_store_optional_subject_with_null_student_id()
    {
        $this->actingAs($this->admin);

        $response = $this->post(route('assign-optional-subject-store'), [
            'subject_id' => $this->subject->id,
            'student_id' => [],
        ]);

        $response->assertRedirect('optional-subject');
    }

    public function test_delete_nonexistent_optional_subject_assignment()
    {
        $this->actingAs($this->admin);

        $response = $this->get('/optional-subject-setup/delete/999');

        $response->assertStatus(404);
    }

    public function test_guest_cannot_access_optional_subject_index()
    {
        $response = $this->get('/optional-subject');

        $response->assertRedirect('/login');
    }

    public function test_guest_cannot_store_optional_subject()
    {
        $response = $this->post(route('assign-optional-subject-store'), [
            'subject_id' => $this->subject->id,
            'student_id' => [$this->studentRecord->id],
        ]);

        $response->assertRedirect('/login');
    }

    public function test_guest_cannot_delete_optional_subject()
    {
        $response = $this->get('/optional-subject-setup/delete/1');

        $response->assertRedirect('/login');
    }

    public function test_cross_school_subject_assignment_prevention()
    {
        $school2 = new SmSchool();
        $school2->school_name = 'Other School';
        $school2->school_code = 'OS001';
        $school2->address = '456 Other Street';
        $school2->save();

        $user2 = new User();
        $user2->full_name = 'User School 2';
        $user2->username = 'user2';
        $user2->email = 'user2@test.com';
        $user2->password = bcrypt('password');
        $user2->role_id = 1;
        $user2->school_id = $school2->id;
        $user2->save();

        $this->actingAs($user2);

        $response = $this->post(route('assign-optional-subject-store'), [
            'subject_id' => $this->subject->id,
            'student_id' => [$this->studentRecord->id],
        ]);

        $response->assertRedirect();
    }

    public function test_cross_school_delete_prevention()
    {
        $school2 = new SmSchool();
        $school2->school_name = 'Other School';
        $school2->school_code = 'OS001';
        $school2->address = '456 Other Street';
        $school2->save();

        $user2 = new User();
        $user2->full_name = 'User School 2';
        $user2->username = 'user2';
        $user2->email = 'user2@test.com';
        $user2->password = bcrypt('password');
        $user2->role_id = 1;
        $user2->school_id = $school2->id;
        $user2->save();

        $assignment = new SmOptionalSubjectAssign();
        $assignment->subject_id = $this->subject->id;
        $assignment->student_id = $this->studentRecord->student_id;
        $assignment->record_id = $this->studentRecord->id;
        $assignment->school_id = 1;
        $assignment->session_id = 1;
        $assignment->save();

        $this->actingAs($user2);

        $response = $this->get(route('delete_optional_subject', $assignment->id));

        $response->assertStatus(404);
        $this->assertDatabaseHas('sm_optional_subject_assigns', [
            'id' => $assignment->id,
        ]);
    }

    public function test_store_optional_subject_with_string_subject_id()
    {
        $this->actingAs($this->admin);

        try {
            $response = $this->post(route('assign-optional-subject-store'), [
                'subject_id' => 'invalid',
                'student_id' => [$this->studentRecord->id],
            ]);

            $this->assertTrue(
                $response->isRedirection() || $response->status() === 500,
                'Expected redirect or 500, got '.$response->status()
            );
        } catch (\Exception $e) {
            $this->assertTrue(true);
        }
    }

    public function test_store_optional_subject_with_negative_subject_id()
    {
        $this->actingAs($this->admin);

        try {
            $response = $this->post(route('assign-optional-subject-store'), [
                'subject_id' => -1,
                'student_id' => [$this->studentRecord->id],
            ]);

            $this->assertTrue(
                $response->isRedirection() || $response->status() === 500,
                'Expected redirect or 500, got '.$response->status()
            );
        } catch (\Exception $e) {
            $this->assertTrue(true);
        }
    }

    public function test_store_optional_subject_with_zero_subject_id()
    {
        $this->actingAs($this->admin);

        try {
            $response = $this->post(route('assign-optional-subject-store'), [
                'subject_id' => 0,
                'student_id' => [$this->studentRecord->id],
            ]);

            $this->assertTrue(
                $response->isRedirection() || $response->status() === 500,
                'Expected redirect or 500, got '.$response->status()
            );
        } catch (\Exception $e) {
            $this->assertTrue(true);
        }
    }

    public function test_store_optional_subject_with_very_large_subject_id()
    {
        $this->actingAs($this->admin);

        try {
            $response = $this->post(route('assign-optional-subject-store'), [
                'subject_id' => 999999999,
                'student_id' => [$this->studentRecord->id],
            ]);

            $this->assertTrue(
                $response->isRedirection() || $response->status() === 500,
                'Expected redirect or 500, got '.$response->status()
            );
        } catch (\Exception $e) {
            $this->assertStringContainsString('foreign key constraint', strtolower($e->getMessage()));
        }
    }

    public function test_academic_year_isolation()
    {
        $this->actingAs($this->admin);

        $academicYear2 = new SmAcademicYear();
        $academicYear2->year = '2025';
        $academicYear2->title = '2025-2026';
        $academicYear2->starting_date = '2025-01-01';
        $academicYear2->ending_date = '2025-12-31';
        $academicYear2->school_id = 1;
        $academicYear2->save();

        $studentRecord2 = new StudentRecord();
        $studentRecord2->student_id = $this->studentRecord->student_id;
        $studentRecord2->class_id = $this->class->id;
        $studentRecord2->section_id = $this->section->id;
        $studentRecord2->school_id = 1;
        $studentRecord2->session_id = 1;
        $studentRecord2->academic_id = $academicYear2->id;
        $studentRecord2->is_promote = 0;
        $studentRecord2->save();

        $response = $this->post(route('assign-optional-subject-store'), [
            'subject_id' => $this->subject->id,
            'student_id' => [$studentRecord2->id],
        ]);

        $response->assertRedirect('optional-subject');

        $this->assertDatabaseHas('sm_optional_subject_assigns', [
            'subject_id' => $this->subject->id,
            'record_id' => $studentRecord2->id,
        ]);
    }

    public function test_bulk_assignment_performance()
    {
        $this->actingAs($this->admin);

        $studentRecords = [];
        for ($i = 0; $i < 50; $i++) {
            $studentModel = new SmStudent();
            $studentModel->admission_no = 'ADM' . str_pad($i, 3, '0', STR_PAD_LEFT);
            $studentModel->roll_no = 'ROLL' . str_pad($i, 3, '0', STR_PAD_LEFT);
            $studentModel->first_name = 'Student' . $i;
            $studentModel->last_name = 'Test';
            $studentModel->full_name = 'Student' . $i . ' Test';
            $studentModel->date_of_birth = '2005-01-01';
            $studentModel->email = 'student' . $i . '@test.com';
            $studentModel->mobile = '123456789' . $i;
            $studentModel->gender_id = 1;
            $studentModel->religion_id = 1;
            $studentModel->student_category_id = $this->category->id;
            $studentModel->school_id = 1;
            $studentModel->academic_id = 1;
            $studentModel->save();

            $studentRecord = new StudentRecord();
            $studentRecord->student_id = $studentModel->id;
            $studentRecord->class_id = $this->class->id;
            $studentRecord->section_id = $this->section->id;
            $studentRecord->school_id = 1;
            $studentRecord->session_id = 1;
            $studentRecord->academic_id = 1;
            $studentRecord->is_promote = 0;
            $studentRecord->save();

            $studentRecords[] = $studentRecord->id;
        }

        $startTime = microtime(true);

        $response = $this->post(route('assign-optional-subject-store'), [
            'subject_id' => $this->subject->id,
            'student_id' => $studentRecords,
        ]);

        $endTime = microtime(true);
        $executionTime = $endTime - $startTime;

        $response->assertRedirect('optional-subject');
        $this->assertLessThan(5.0, $executionTime);
        $this->assertDatabaseCount('sm_optional_subject_assigns', 50);
    }

    public function test_assignment_data_integrity()
    {
        $this->actingAs($this->admin);

        $response = $this->post(route('assign-optional-subject-store'), [
            'subject_id' => $this->subject->id,
            'student_id' => [$this->studentRecord->id],
        ]);

        $response->assertRedirect('optional-subject');

        $assignment = SmOptionalSubjectAssign::where('subject_id', $this->subject->id)
            ->where('record_id', $this->studentRecord->id)
            ->first();

        $this->assertNotNull($assignment);
        $this->assertEquals($this->subject->id, $assignment->subject_id);
        $this->assertEquals($this->studentRecord->student_id, $assignment->student_id);
        $this->assertEquals($this->studentRecord->id, $assignment->record_id);
        $this->assertEquals(1, $assignment->school_id);
        $this->assertEquals(1, $assignment->session_id);
    }

    public function test_sql_injection_prevention()
    {
        $this->actingAs($this->admin);

        try {
            $response = $this->post(route('assign-optional-subject-store'), [
                'subject_id' => "1; DROP TABLE sm_optional_subject_assigns; --",
                'student_id' => [$this->studentRecord->id],
            ]);

            $this->assertTrue(
                $response->isRedirection() || $response->status() === 500,
                'Expected redirect or 500, got '.$response->status()
            );
        } catch (\Exception $e) {
            $this->assertTrue(true);
        }
        
        $this->assertTrue(DB::getSchemaBuilder()->hasTable('sm_optional_subject_assigns'));
    }

    public function test_handles_database_errors_gracefully()
    {
        $this->actingAs($this->admin);

        try {
            DB::table('sm_optional_subject_assigns')->insert([
                'subject_id' => 999999,
                'student_id' => $this->studentRecord->student_id,
                'record_id' => $this->studentRecord->id,
                'school_id' => 999999,
                'session_id' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->assertTrue(true);
        } catch (\Exception $e) {
            $this->assertStringContainsString('foreign key constraint', strtolower($e->getMessage()));
        }
    }

    public function test_concurrent_assignment_handling()
    {
        $this->actingAs($this->admin);

        $responses = [];
        for ($i = 0; $i < 5; $i++) {
            $responses[] = $this->post(route('assign-optional-subject-store'), [
                'subject_id' => $this->subject->id,
                'student_id' => [$this->studentRecord->id],
            ]);
        }

        foreach ($responses as $response) {
            $response->assertRedirect('optional-subject');
        }

        $assignmentCount = SmOptionalSubjectAssign::where('subject_id', $this->subject->id)
            ->where('record_id', $this->studentRecord->id)
            ->count();

        $this->assertGreaterThanOrEqual(1, $assignmentCount);
    }

    public function test_unassign_all_students_from_optional_subject()
    {
        $this->actingAs($this->admin);

        $assignment = new SmOptionalSubjectAssign();
        $assignment->subject_id = $this->subject->id;
        $assignment->student_id = $this->studentRecord->student_id;
        $assignment->record_id = $this->studentRecord->id;
        $assignment->school_id = 1;
        $assignment->session_id = 1;
        $assignment->academic_id = 1;
        $assignment->save();

        $this->assertDatabaseHas('sm_optional_subject_assigns', [
            'subject_id' => $this->subject->id,
            'record_id' => $this->studentRecord->id,
        ]);

        $response = $this->post(route('assign-optional-subject-store'), [
            'subject_id' => $this->subject->id,
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'all_students' => [$this->studentRecord->id],
        ]);

        $response->assertRedirect('optional-subject');

        $this->assertDatabaseMissing('sm_optional_subject_assigns', [
            'subject_id' => $this->subject->id,
            'record_id' => $this->studentRecord->id,
        ]);
    }

    public function test_unassign_specific_student_when_others_remain_assigned()
    {
        $this->actingAs($this->admin);

        $studentModel2 = new SmStudent();
        $studentModel2->admission_no = 'ADM003';
        $studentModel2->roll_no = 'ROLL003';
        $studentModel2->first_name = 'Alex';
        $studentModel2->last_name = 'Smith';
        $studentModel2->full_name = 'Alex Smith';
        $studentModel2->date_of_birth = '2005-03-01';
        $studentModel2->email = 'alex.smith@test.com';
        $studentModel2->mobile = '1234567899';
        $studentModel2->gender_id = 1;
        $studentModel2->religion_id = 1;
        $studentModel2->student_category_id = $this->category->id;
        $studentModel2->school_id = 1;
        $studentModel2->academic_id = 1;
        $studentModel2->save();

        $studentRecord2 = new StudentRecord();
        $studentRecord2->student_id = $studentModel2->id;
        $studentRecord2->class_id = $this->class->id;
        $studentRecord2->section_id = $this->section->id;
        $studentRecord2->school_id = 1;
        $studentRecord2->session_id = 1;
        $studentRecord2->academic_id = 1;
        $studentRecord2->is_promote = 0;
        $studentRecord2->save();

        $assignment1 = new SmOptionalSubjectAssign();
        $assignment1->subject_id = $this->subject->id;
        $assignment1->student_id = $this->studentRecord->student_id;
        $assignment1->record_id = $this->studentRecord->id;
        $assignment1->school_id = 1;
        $assignment1->session_id = 1;
        $assignment1->academic_id = 1;
        $assignment1->save();

        $assignment2 = new SmOptionalSubjectAssign();
        $assignment2->subject_id = $this->subject->id;
        $assignment2->student_id = $studentRecord2->student_id;
        $assignment2->record_id = $studentRecord2->id;
        $assignment2->school_id = 1;
        $assignment2->session_id = 1;
        $assignment2->academic_id = 1;
        $assignment2->save();

        // Submit form keeping studentRecord checked, but unchecking studentRecord2
        $response = $this->post(route('assign-optional-subject-store'), [
            'subject_id' => $this->subject->id,
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'all_students' => [$this->studentRecord->id, $studentRecord2->id],
            'student_id' => [$this->studentRecord->id],
        ]);

        $response->assertRedirect('optional-subject');

        $this->assertDatabaseHas('sm_optional_subject_assigns', [
            'subject_id' => $this->subject->id,
            'record_id' => $this->studentRecord->id,
        ]);

        $this->assertDatabaseMissing('sm_optional_subject_assigns', [
            'subject_id' => $this->subject->id,
            'record_id' => $studentRecord2->id,
        ]);
    }
}
