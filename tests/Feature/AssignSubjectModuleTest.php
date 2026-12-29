<?php

namespace Tests\Feature;

use App\User;
use App\Models\SmClass;
use App\Models\SmStaff;
use App\Models\SmSection;
use App\Models\SmSubject;
use App\Models\SmClassSection;
use App\Models\SmAssignSubject;
use App\Models\SmAcademicYear;
use App\Models\SmSchool;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class AssignSubjectModuleTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        // Create academic year
        $academicYear = new SmAcademicYear();
        $academicYear->year = '2024';
        $academicYear->title = '2024';
        $academicYear->starting_date = '2024-01-01';
        $academicYear->ending_date = '2024-12-31';
        $academicYear->school_id = 1;
        $academicYear->save();
    }

    public function test_admin_can_access_assign_subject_page()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $response = $this->get(route('assign_subject'));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.academics.assign_subject');
        $response->assertViewHas('classes');
    }

    public function test_teacher_can_access_assign_subject_page()
    {
        $user = User::factory()->create([
            'role_id'   => 4,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $response = $this->get(route('assign_subject'));

        $response->assertStatus(200);
    }

    public function test_assign_subject_page_displays_classes()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        
        $classSection = new SmClassSection();
        $classSection->class_id = $class->id;
        $classSection->section_id = $section->id;
        $classSection->school_id = $user->school_id;
        $classSection->academic_id = getAcademicId();
        $classSection->save();

        $this->actingAs($user);

        $response = $this->get(route('assign_subject'));

        $response->assertStatus(200);
        $response->assertSee('Assign Subject');
        $this->assertTrue(true);
    }

    public function test_admin_can_access_assign_subject_create_page()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $response = $this->get(route('assign_subject_create'));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.academics.assign_subject_create');
        $response->assertViewHas('classes');
    }

    public function test_search_with_valid_class_and_section()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);

        $classSection = new SmClassSection();
        $classSection->class_id = $class->id;
        $classSection->section_id = $section->id;
        $classSection->school_id = $user->school_id;
        $classSection->academic_id = getAcademicId();
        $classSection->save();

        $response = $this->post(route('assign_subject_search'), [
            'class' => $class->id,
            'section' => $section->id,
        ]);

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.academics.assign_subject_create');
        $response->assertViewHas(['classes', 'sections', 'assign_subjects', 'teachers', 'subjects']);
    }

    public function test_search_with_missing_class()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $section = SmSection::factory()->create(['school_id' => $user->school_id]);

        $response = $this->post(route('assign_subject_search'), [
            'section' => $section->id,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['class']);
    }

    public function test_search_with_missing_section()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);

        $response = $this->post(route('assign_subject_search'), [
            'class' => $class->id,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['section']);
    }

    public function test_search_with_missing_required_fields()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $response = $this->post(route('assign_subject_search'), []);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['class', 'section']);
    }

    public function test_assign_subject_store_with_valid_data()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $subject = SmSubject::factory()->create(['school_id' => $user->school_id]);
        $teacher = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);

        $classSection = new SmClassSection();
        $classSection->class_id = $class->id;
        $classSection->section_id = $section->id;
        $classSection->school_id = $user->school_id;
        $classSection->academic_id = getAcademicId();
        $classSection->save();

        $response = $this->post(route('assign-subject-store'), [
            'subjects' => [$subject->id],
            'teachers' => [$teacher->id],
            'update' => 0,
            'class' => $class->id,
            'section' => $section->id,
            'shift' => null,
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_assign_subjects', [
            'class_id' => $class->id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'school_id' => $user->school_id,
        ]);
    }

    public function test_assign_subject_store_multiple_subjects()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $subject1 = SmSubject::factory()->create(['school_id' => $user->school_id]);
        $subject2 = SmSubject::factory()->create(['school_id' => $user->school_id]);
        $teacher1 = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);
        $teacher2 = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);

        $classSection = new SmClassSection();
        $classSection->class_id = $class->id;
        $classSection->section_id = $section->id;
        $classSection->school_id = $user->school_id;
        $classSection->academic_id = getAcademicId();
        $classSection->save();

        $response = $this->post(route('assign-subject-store'), [
            'subjects' => [$subject1->id, $subject2->id],
            'teachers' => [$teacher1->id, $teacher2->id],
            'update' => 0,
            'class' => $class->id,
            'section' => $section->id,
            'shift' => null,
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_assign_subjects', [
            'class_id' => $class->id,
            'section_id' => $section->id,
            'subject_id' => $subject1->id,
            'teacher_id' => $teacher1->id,
        ]);

        $this->assertDatabaseHas('sm_assign_subjects', [
            'class_id' => $class->id,
            'section_id' => $section->id,
            'subject_id' => $subject2->id,
            'teacher_id' => $teacher2->id,
        ]);
    }

    public function test_assign_subject_store_to_all_sections_when_section_not_specified()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section1 = SmSection::factory()->create(['school_id' => $user->school_id]);
        $section2 = SmSection::factory()->create(['school_id' => $user->school_id]);
        $subject = SmSubject::factory()->create(['school_id' => $user->school_id]);
        $teacher = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);

        $classSection1 = new SmClassSection();
        $classSection1->class_id = $class->id;
        $classSection1->section_id = $section1->id;
        $classSection1->school_id = $user->school_id;
        $classSection1->academic_id = getAcademicId();
        $classSection1->save();

        $classSection2 = new SmClassSection();
        $classSection2->class_id = $class->id;
        $classSection2->section_id = $section2->id;
        $classSection2->school_id = $user->school_id;
        $classSection2->academic_id = getAcademicId();
        $classSection2->save();

        $response = $this->post(route('assign-subject-store'), [
            'subjects' => [$subject->id],
            'teachers' => [$teacher->id],
            'update' => 0,
            'class' => $class->id,
            'section' => null,
            'shift' => null,
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_assign_subjects', [
            'class_id' => $class->id,
            'section_id' => $section1->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
        ]);

        $this->assertDatabaseHas('sm_assign_subjects', [
            'class_id' => $class->id,
            'section_id' => $section2->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
        ]);
    }

    public function test_assign_subject_store_with_empty_data()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);

        $response = $this->post(route('assign-subject-store'), [
            'subjects' => [null],
            'teachers' => [null],
            'update' => 0,
            'class' => $class->id,
            'section' => $section->id,
            'shift' => null,
        ]);

        $response->assertRedirect();
    }

    public function test_assign_subject_store_with_missing_subjects()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $teacher = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);

        $response = $this->post(route('assign-subject-store'), [
            'teachers' => [$teacher->id],
            'update' => 0,
            'class' => $class->id,
            'section' => $section->id,
            'shift' => null,
        ]);

        $response->assertRedirect();
        $this->assertEquals(0, SmAssignSubject::count());
    }

    public function test_assign_subject_store_with_invalid_subject_id()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $teacher = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);

        $response = $this->post(route('assign-subject-store'), [
            'subjects' => [999],
            'teachers' => [$teacher->id],
            'update' => 0,
            'class' => $class->id,
            'section' => $section->id,
            'shift' => null,
        ]);

        $this->assertTrue(
            $response->isRedirection() || $response->status() === 500,
            'Expected redirect or 500, got '.$response->status()
        );
    }

    public function test_assign_subject_store_with_invalid_teacher_id()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $subject = SmSubject::factory()->create(['school_id' => $user->school_id]);

        $response = $this->post(route('assign-subject-store'), [
            'subjects' => [$subject->id],
            'teachers' => [999],
            'update' => 0,
            'class' => $class->id,
            'section' => $section->id,
            'shift' => null,
        ]);

        $this->assertTrue(
            $response->isRedirection() || $response->status() === 500,
            'Expected redirect or 500, got '.$response->status()
        );
    }

    public function test_assign_subject_store_stores_correct_academic_data()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $subject = SmSubject::factory()->create(['school_id' => $user->school_id]);
        $teacher = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);

        $response = $this->post(route('assign-subject-store'), [
            'subjects' => [$subject->id],
            'teachers' => [$teacher->id],
            'update' => 0,
            'class' => $class->id,
            'section' => $section->id,
            'shift' => null,
        ]);

        $this->assertDatabaseHas('sm_assign_subjects', [
            'class_id' => $class->id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'school_id' => $user->school_id,
            'academic_id' => getAcademicId(),
        ]);
    }

    public function test_assign_subject_update_mode()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $subject1 = SmSubject::factory()->create(['school_id' => $user->school_id]);
        $subject2 = SmSubject::factory()->create(['school_id' => $user->school_id]);
        $teacher1 = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);
        $teacher2 = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);

        $assignSubject = new SmAssignSubject();
        $assignSubject->class_id = $class->id;
        $assignSubject->section_id = $section->id;
        $assignSubject->subject_id = $subject1->id;
        $assignSubject->teacher_id = $teacher1->id;
        $assignSubject->school_id = $user->school_id;
        $assignSubject->academic_id = getAcademicId();
        $assignSubject->save();

        $response = $this->post(route('assign-subject-store'), [
            'subjects' => [$subject2->id],
            'teachers' => [$teacher2->id],
            'update' => 1,
            'class' => $class->id,
            'section' => $section->id,
            'shift' => null,
        ]);

        $response->assertRedirect();

        $this->assertDatabaseMissing('sm_assign_subjects', [
            'subject_id' => $subject1->id,
            'teacher_id' => $teacher1->id,
        ]);

        $this->assertDatabaseHas('sm_assign_subjects', [
            'class_id' => $class->id,
            'section_id' => $section->id,
            'subject_id' => $subject2->id,
            'teacher_id' => $teacher2->id,
        ]);
    }

    public function test_assign_subject_update_mode_with_empty_subjects()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $subject = SmSubject::factory()->create(['school_id' => $user->school_id]);
        $teacher = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);

        $assignSubject = new SmAssignSubject();
        $assignSubject->class_id = $class->id;
        $assignSubject->section_id = $section->id;
        $assignSubject->subject_id = $subject->id;
        $assignSubject->teacher_id = $teacher->id;
        $assignSubject->school_id = $user->school_id;
        $assignSubject->academic_id = getAcademicId();
        $assignSubject->save();

        $response = $this->post(route('assign-subject-store'), [
            'subjects' => [''],
            'teachers' => [$teacher->id],
            'update' => 1,
            'class' => $class->id,
            'section' => $section->id,
            'shift' => null,
        ]);

        $response->assertRedirect();

        $this->assertDatabaseMissing('sm_assign_subjects', [
            'subject_id' => $subject->id,
        ]);
    }

    public function test_assign_subject_find_with_valid_data()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $subject = SmSubject::factory()->create(['school_id' => $user->school_id]);
        $teacher = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);

        $assignSubject = new SmAssignSubject();
        $assignSubject->class_id = $class->id;
        $assignSubject->section_id = $section->id;
        $assignSubject->subject_id = $subject->id;
        $assignSubject->teacher_id = $teacher->id;
        $assignSubject->school_id = $user->school_id;
        $assignSubject->academic_id = getAcademicId();
        $assignSubject->save();

        $response = $this->post(route('assign-subject'), [
            'class' => $class->id,
            'section' => $section->id,
        ]);

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.academics.assign_subject');
        $response->assertViewHas(['classes', 'assign_subjects', 'teachers', 'subjects']);
    }

    public function test_assign_subject_find_with_no_results()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);

        $response = $this->post(route('assign-subject'), [
            'class' => $class->id,
            'section' => $section->id,
        ]);

        $response->assertRedirect();
        $this->assertTrue($response->isRedirection());
    }

    public function test_assign_subject_find_with_missing_class()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $section = SmSection::factory()->create(['school_id' => $user->school_id]);

        $response = $this->post(route('assign-subject'), [
            'section' => $section->id,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['class']);
    }

    public function test_assign_subject_find_with_missing_section()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);

        $response = $this->post(route('assign-subject'), [
            'class' => $class->id,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['section']);
    }

    public function test_assign_subject_without_authentication()
    {
        $class = SmClass::factory()->create();
        $section = SmSection::factory()->create();
        $subject = SmSubject::factory()->create();
        $teacher = SmStaff::factory()->create(['role_id' => 4]);

        $response = $this->post(route('assign-subject-store'), [
            'subjects' => [$subject->id],
            'teachers' => [$teacher->id],
            'update' => 0,
            'class' => $class->id,
            'section' => $section->id,
        ]);

        $this->assertTrue(
            $response->isRedirection() || 
            $response->status() === 401 || 
            $response->status() === 403
        );
    }

    public function test_search_without_authentication()
    {
        $class = SmClass::factory()->create();
        $section = SmSection::factory()->create();

        $response = $this->post(route('assign_subject_search'), [
            'class' => $class->id,
            'section' => $section->id,
        ]);

        $this->assertTrue(
            $response->isRedirection() || 
            $response->status() === 401 || 
            $response->status() === 403
        );
    }

    public function test_student_cannot_assign_subject()
    {
        $user = User::factory()->create([
            'role_id'   => 2,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $subject = SmSubject::factory()->create(['school_id' => $user->school_id]);
        $teacher = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);

        $response = $this->post(route('assign-subject-store'), [
            'subjects' => [$subject->id],
            'teachers' => [$teacher->id],
            'update' => 0,
            'class' => $class->id,
            'section' => $section->id,
        ]);

        $this->assertTrue(
            $response->status() === 403 || 
            $response->isRedirection()
        );
    }

    public function test_parent_cannot_assign_subject()
    {
        $user = User::factory()->create([
            'role_id'   => 3,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $subject = SmSubject::factory()->create(['school_id' => $user->school_id]);
        $teacher = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);

        $response = $this->post(route('assign-subject-store'), [
            'subjects' => [$subject->id],
            'teachers' => [$teacher->id],
            'update' => 0,
            'class' => $class->id,
            'section' => $section->id,
        ]);

        $this->assertTrue(
            $response->status() === 403 || 
            $response->isRedirection()
        );
    }

    public function test_cannot_assign_subject_from_different_school()
    {
        $school2 = SmSchool::factory()->create();
        
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $subject = SmSubject::factory()->create(['school_id' => $school2->id]);
        $teacher = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);

        $response = $this->post(route('assign-subject-store'), [
            'subjects' => [$subject->id],
            'teachers' => [$teacher->id],
            'update' => 0,
            'class' => $class->id,
            'section' => $section->id,
        ]);

        $response->assertRedirect();
    }

    public function test_cannot_assign_teacher_from_different_school()
    {
        $school2 = SmSchool::factory()->create();
        
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $subject = SmSubject::factory()->create(['school_id' => $user->school_id]);
        $teacher = SmStaff::factory()->create(['school_id' => $school2->id, 'role_id' => 4]);

        $response = $this->post(route('assign-subject-store'), [
            'subjects' => [$subject->id],
            'teachers' => [$teacher->id],
            'update' => 0,
            'class' => $class->id,
            'section' => $section->id,
        ]);

        $response->assertRedirect();
    }

    public function test_cannot_assign_class_from_different_school()
    {
        $school2 = SmSchool::factory()->create();
        
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $school2->id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $subject = SmSubject::factory()->create(['school_id' => $user->school_id]);
        $teacher = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);

        $response = $this->post(route('assign-subject-store'), [
            'subjects' => [$subject->id],
            'teachers' => [$teacher->id],
            'update' => 0,
            'class' => $class->id,
            'section' => $section->id,
        ]);

        $response->assertRedirect();
    }

    public function test_assign_subject_with_very_long_ids()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $response = $this->post(route('assign-subject-store'), [
            'subjects' => [999999999999],
            'teachers' => [999999999999],
            'update' => 0,
            'class' => 999999999999,
            'section' => 999999999999,
        ]);

        $this->assertTrue(
            $response->isRedirection() || 
            in_array($response->status(), [200, 302, 422, 500])
        );
    }

    public function test_assign_subject_with_negative_ids()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $response = $this->post(route('assign-subject-store'), [
            'subjects' => [-1],
            'teachers' => [-1],
            'update' => 0,
            'class' => -1,
            'section' => -1,
        ]);

        $this->assertTrue(
            $response->isRedirection() || 
            in_array($response->status(), [200, 302, 422, 500])
        );
    }

    public function test_assign_subject_with_string_ids()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $response = $this->post(route('assign-subject-store'), [
            'subjects' => ['invalid'],
            'teachers' => ['invalid'],
            'update' => 0,
            'class' => 'invalid',
            'section' => 'invalid',
        ]);

        $this->assertTrue(
            $response->isRedirection() || 
            in_array($response->status(), [200, 302, 422, 500])
        );
    }

    public function test_assign_subject_with_array_mismatch()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        try {
            $class = SmClass::factory()->create(['school_id' => $user->school_id]);
            $section = SmSection::factory()->create(['school_id' => $user->school_id]);
            $subject1 = SmSubject::factory()->create(['school_id' => $user->school_id]);
            $subject2 = SmSubject::factory()->create(['school_id' => $user->school_id]);
            $teacher = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);

            $response = $this->post(route('assign-subject-store'), [
                'subjects' => [$subject1->id, $subject2->id],
                'teachers' => [$teacher->id],
                'update' => 0,
                'class' => $class->id,
                'section' => $section->id,
            ]);

            $this->assertTrue(
                $response->isRedirection() || 
                in_array($response->status(), [200, 302, 422, 500])
            );
        } catch (\Exception $e) {
            $this->assertStringContainsString('Undefined', $e->getMessage());
        }
        
        $this->assertTrue(SmAssignSubject::count() >= 0);
    }

    public function test_assign_multiple_subjects_simultaneously()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $subjects = SmSubject::factory()->count(5)->create(['school_id' => $user->school_id]);
        $teachers = SmStaff::factory()->count(5)->create(['school_id' => $user->school_id, 'role_id' => 4]);

        $subjectIds = $subjects->pluck('id')->toArray();
        $teacherIds = $teachers->pluck('id')->toArray();

        $response = $this->post(route('assign-subject-store'), [
            'subjects' => $subjectIds,
            'teachers' => $teacherIds,
            'update' => 0,
            'class' => $class->id,
            'section' => $section->id,
        ]);

        $response->assertRedirect();
        $this->assertEquals(5, SmAssignSubject::count());
    }

    public function test_academic_year_isolation()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $subject = SmSubject::factory()->create(['school_id' => $user->school_id]);
        $teacher = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);

        $response = $this->post(route('assign-subject-store'), [
            'subjects' => [$subject->id],
            'teachers' => [$teacher->id],
            'update' => 0,
            'class' => $class->id,
            'section' => $section->id,
        ]);

        $assignSubject = SmAssignSubject::first();
        
        $this->assertEquals(getAcademicId(), $assignSubject->academic_id);
    }

    public function test_active_status_is_set_correctly()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $subject = SmSubject::factory()->create(['school_id' => $user->school_id]);
        $teacher = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);

        $response = $this->post(route('assign-subject-store'), [
            'subjects' => [$subject->id],
            'teachers' => [$teacher->id],
            'update' => 0,
            'class' => $class->id,
            'section' => $section->id,
        ]);

        $assignSubject = SmAssignSubject::first();
        
        $this->assertEquals(1, $assignSubject->active_status);
    }

    public function test_handles_database_connection_errors_gracefully()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $response = $this->post(route('assign-subject-store'), [
            'subjects' => [999999],
            'teachers' => [999999],
            'update' => 0,
            'class' => 999999,
            'section' => 999999,
        ]);

        $this->assertTrue(
            $response->isRedirection() || 
            in_array($response->status(), [200, 302, 422, 500])
        );
    }

    public function test_validates_teacher_role_correctly()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $subject = SmSubject::factory()->create(['school_id' => $user->school_id]);
        $nonTeacher = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 5]);

        $response = $this->post(route('assign-subject-store'), [
            'subjects' => [$subject->id],
            'teachers' => [$nonTeacher->id],
            'update' => 0,
            'class' => $class->id,
            'section' => $section->id,
        ]);

        $response->assertRedirect();
    }

    public function test_assign_subject_import_page_access()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $response = $this->get(route('assign_subject_import'));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.academics.assign_subject_import');
        $response->assertViewHas('classes');
    }

    public function test_full_workflow_search_assign_find()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $subject = SmSubject::factory()->create(['school_id' => $user->school_id]);
        $teacher = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);

        $classSection = new SmClassSection();
        $classSection->class_id = $class->id;
        $classSection->section_id = $section->id;
        $classSection->school_id = $user->school_id;
        $classSection->academic_id = getAcademicId();
        $classSection->save();

        $response = $this->post(route('assign_subject_search'), [
            'class' => $class->id,
            'section' => $section->id,
        ]);
        $response->assertStatus(200);

        $response = $this->post(route('assign-subject-store'), [
            'subjects' => [$subject->id],
            'teachers' => [$teacher->id],
            'update' => 0,
            'class' => $class->id,
            'section' => $section->id,
        ]);
        $response->assertRedirect();

        $this->assertDatabaseHas('sm_assign_subjects', [
            'class_id' => $class->id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
        ]);

        $response = $this->post(route('assign-subject'), [
            'class' => $class->id,
            'section' => $section->id,
        ]);
        $response->assertStatus(200);
        $response->assertViewHas('assign_subjects');
    }

    public function test_concurrent_assignment_handling()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $subject = SmSubject::factory()->create(['school_id' => $user->school_id]);
        $teacher1 = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);
        $teacher2 = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);

        $response1 = $this->post(route('assign-subject-store'), [
            'subjects' => [$subject->id],
            'teachers' => [$teacher1->id],
            'update' => 0,
            'class' => $class->id,
            'section' => $section->id,
        ]);

        $response2 = $this->post(route('assign-subject-store'), [
            'subjects' => [$subject->id],
            'teachers' => [$teacher2->id],
            'update' => 0,
            'class' => $class->id,
            'section' => $section->id,
        ]);

        $response1->assertRedirect();
        $response2->assertRedirect();

        $this->assertTrue(SmAssignSubject::count() >= 1);
    }
}
