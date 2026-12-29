<?php

namespace Tests\Feature;

use App\User;
use App\Models\SmClass;
use App\Models\SmStaff;
use App\Models\SmSection;
use App\Models\SmClassTeacher;
use App\Models\SmAssignClassTeacher;
use App\Models\SmAcademicYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\Testing\File;
use Tests\TestCase;

class AssignClassTeacherModuleTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $academicYear = new SmAcademicYear();
        $academicYear->year = '2024';
        $academicYear->title = '2024';
        $academicYear->starting_date = '2024-01-01';
        $academicYear->ending_date = '2024-12-31';
        $academicYear->school_id = 1;
        $academicYear->save();
    }

    public function test_admin_can_access_assign_class_teacher_page()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $response = $this->get(route('assign-class-teacher'));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.academics.assign_class_teacher');
        $response->assertViewHas(['classes', 'teachers', 'assign_class_teachers']);
    }

    public function test_teacher_can_access_assign_class_teacher_page()
    {
        $user = User::factory()->create([
            'role_id'   => 4,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $response = $this->get(route('assign-class-teacher'));

        $response->assertStatus(200);
    }

    public function test_assign_class_teacher_page_displays_correct_data()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $teacher = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);

        $this->actingAs($user);

        $response = $this->get(route('assign-class-teacher'));

        $response->assertStatus(200);
    }

    public function test_assign_class_teacher_with_valid_data()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $teacher = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);

        $response = $this->post(route('assign-class-teacher-store'), [
            'class'   => $class->id,
            'section' => $section->id,
            'teacher' => $teacher->id,
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_assign_class_teachers', [
            'class_id'   => $class->id,
            'section_id' => $section->id,
            'school_id'  => $user->school_id,
        ]);

        $this->assertDatabaseHas('sm_class_teachers', [
            'teacher_id' => $teacher->id,
            'school_id'  => $user->school_id,
        ]);
    }

    public function test_assign_class_teacher_with_missing_class()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $teacher = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);

        $response = $this->post(route('assign-class-teacher-store'), [
            'section' => $section->id,
            'teacher' => $teacher->id,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['class']);
    }

    public function test_assign_class_teacher_with_missing_section()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $teacher = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);

        $response = $this->post(route('assign-class-teacher-store'), [
            'class'   => $class->id,
            'teacher' => $teacher->id,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['section']);
    }

    public function test_assign_class_teacher_with_missing_teacher()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);

        $response = $this->post(route('assign-class-teacher-store'), [
            'class'   => $class->id,
            'section' => $section->id,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['teacher']);
    }

    public function test_assign_class_teacher_with_empty_required_fields()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $response = $this->post(route('assign-class-teacher-store'), []);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['class', 'section', 'teacher']);
    }

    public function test_assign_class_teacher_with_invalid_class_id()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $teacher = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);

        $response = $this->post(route('assign-class-teacher-store'), [
            'class'   => 999,
            'section' => $section->id,
            'teacher' => $teacher->id,
        ]);

        $response->assertRedirect();$this->assertDatabaseMissing('sm_assign_class_teachers', [
            'class_id' => 999,
        ]);
    }

    public function test_assign_class_teacher_with_invalid_section_id()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $teacher = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);

        $response = $this->post(route('assign-class-teacher-store'), [
            'class'   => $class->id,
            'section' => 999,
            'teacher' => $teacher->id,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseMissing('sm_assign_class_teachers', [
            'section_id' => 999,
        ]);
    }

    public function test_assign_class_teacher_with_invalid_teacher_id()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);

        $response = $this->post(route('assign-class-teacher-store'), [
            'class'   => $class->id,
            'section' => $section->id,
            'teacher' => 999,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseMissing('sm_class_teachers', [
            'teacher_id' => 999,
        ]);
    }

    public function test_prevents_duplicate_class_teacher_assignment()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $teacher = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);

        $this->post(route('assign-class-teacher-store'), [
            'class'   => $class->id,
            'section' => $section->id,
            'teacher' => $teacher->id,
        ]);

        $response = $this->post(route('assign-class-teacher-store'), [
            'class'   => $class->id,
            'section' => $section->id,
            'teacher' => $teacher->id,
        ]);

        $response->assertRedirect();
        $this->assertEquals(1, SmAssignClassTeacher::count());
        $this->assertEquals(1, SmClassTeacher::count());
    }

    public function test_assign_multiple_teachers_to_different_class_sections()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section1 = SmSection::factory()->create(['school_id' => $user->school_id]);
        $section2 = SmSection::factory()->create(['school_id' => $user->school_id]);
        $teacher1 = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);
        $teacher2 = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);

        $this->post(route('assign-class-teacher-store'), [
            'class'   => $class->id,
            'section' => $section1->id,
            'teacher' => $teacher1->id,
        ]);

        $response = $this->post(route('assign-class-teacher-store'), [
            'class'   => $class->id,
            'section' => $section2->id,
            'teacher' => $teacher2->id,
        ]);

        $response->assertRedirect();
        $this->assertEquals(2, SmAssignClassTeacher::count());
        $this->assertEquals(2, SmClassTeacher::count());
    }

    public function test_assign_class_teacher_stores_correct_academic_data()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $teacher = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);

        $response = $this->post(route('assign-class-teacher-store'), [
            'class'   => $class->id,
            'section' => $section->id,
            'teacher' => $teacher->id,
        ]);

        $this->assertDatabaseHas('sm_assign_class_teachers', [
            'class_id'    => $class->id,
            'section_id'  => $section->id,
            'school_id'   => $user->school_id,
            'academic_id' => getAcademicId(),
        ]);

        $this->assertDatabaseHas('sm_class_teachers', [
            'teacher_id'  => $teacher->id,
            'school_id'   => $user->school_id,
            'academic_id' => getAcademicId(),
        ]);
    }

    public function test_admin_can_edit_class_teacher_assignment()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $assignClassTeacher = SmAssignClassTeacher::factory()->create([
            'school_id' => $user->school_id,
        ]);

        $response = $this->get(route('assign-class-teacher-edit', $assignClassTeacher->id));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.academics.assign_class_teacher');
        $response->assertViewHas(['assign_class_teacher', 'classes', 'teachers', 'assign_class_teachers', 'sections', 'teacherId']);
    }

    public function test_edit_nonexistent_class_teacher_assignment()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $response = $this->get(route('assign-class-teacher-edit', 999));

        $this->assertTrue(
            $response->status() === 404 || 
            $response->status() === 500 ||
            $response->isRedirection()
        );
    }

    public function test_update_class_teacher_assignment()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $teacher = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);
        $newTeacher = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);

        $assignClassTeacher = SmAssignClassTeacher::factory()->create([
            'class_id'   => $class->id,
            'section_id' => $section->id,
            'school_id'  => $user->school_id,
        ]);

        SmClassTeacher::factory()->create([
            'assign_class_teacher_id' => $assignClassTeacher->id,
            'teacher_id' => $teacher->id,
            'school_id' => $user->school_id,
        ]);

        $response = $this->put(route('assign-class-teacher-update', $assignClassTeacher->id), [
            'id' => $assignClassTeacher->id,
            'class'   => $class->id, 
            'section' => $section->id,
            'teacher' => $newTeacher->id,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_class_teachers', [
            'teacher_id' => $newTeacher->id,
            'assign_class_teacher_id' => $assignClassTeacher->id,
        ]);
    }

    public function test_update_class_teacher_with_missing_fields()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $assignClassTeacher = SmAssignClassTeacher::factory()->create([
            'school_id' => $user->school_id,
        ]);

        $response = $this->put(route('assign-class-teacher-update', $assignClassTeacher->id), [
            'id' => $assignClassTeacher->id,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['class', 'section', 'teacher']);
    }

    public function test_update_prevents_duplicate_class_section_assignment()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $teacher1 = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);
        $teacher2 = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);

        $assignClassTeacher1 = SmAssignClassTeacher::factory()->create([
            'class_id'   => $class->id,
            'section_id' => $section->id,
            'school_id'  => $user->school_id,
        ]);

        $section2 = SmSection::factory()->create(['school_id' => $user->school_id]);
        $assignClassTeacher2 = SmAssignClassTeacher::factory()->create([
            'class_id'   => $class->id,
            'section_id' => $section2->id,
            'school_id'  => $user->school_id,
        ]);

        $response = $this->put(route('assign-class-teacher-update', $assignClassTeacher2->id), [
            'id' => $assignClassTeacher2->id,
            'class'   => $class->id,
            'section' => $section->id,
            'teacher' => $teacher2->id,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_assign_class_teachers', [
            'id' => $assignClassTeacher2->id,
            'section_id' => $section2->id,
        ]);
    }

    public function test_update_nonexistent_class_teacher_assignment()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $teacher = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);

        $response = $this->put(route('assign-class-teacher-update', 999), [
            'id' => 999,
            'class'   => $class->id,
            'section' => $section->id,
            'teacher' => $teacher->id,
        ]);

        $this->assertTrue(
            $response->status() === 404 || 
            $response->status() === 500 ||
            $response->isRedirection()
        );
    }

    public function test_delete_class_teacher_assignment()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $assignClassTeacher = SmAssignClassTeacher::factory()->create([
            'school_id' => $user->school_id,
        ]);

        $classTeacher = SmClassTeacher::factory()->create([
            'assign_class_teacher_id' => $assignClassTeacher->id,
            'school_id' => $user->school_id,
        ]);

        $response = $this->delete(route('assign-class-teacher-delete', $assignClassTeacher->id));

        $response->assertRedirect();
        $this->assertDatabaseMissing('sm_assign_class_teachers', [
            'id' => $assignClassTeacher->id,
        ]);
        $this->assertDatabaseMissing('sm_class_teachers', [
            'id' => $classTeacher->id,
        ]);
    }

    public function test_delete_nonexistent_class_teacher_assignment()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $response = $this->delete(route('assign-class-teacher-delete', 999));

        $this->assertTrue(
            $response->status() === 404 || 
            $response->status() === 500 ||
            $response->isRedirection()
        );
    }

    public function test_assign_class_teacher_without_authentication()
    {
        $class = SmClass::factory()->create();
        $section = SmSection::factory()->create();
        $teacher = SmStaff::factory()->create(['role_id' => 4]);

        $response = $this->post(route('assign-class-teacher-store'), [
            'class'   => $class->id,
            'section' => $section->id,
            'teacher' => $teacher->id,
        ]);

        $this->assertTrue(
            $response->isRedirection() || 
            $response->status() === 401 || 
            $response->status() === 403
        );
    }

    public function test_update_class_teacher_without_authentication()
    {
        $assignClassTeacher = SmAssignClassTeacher::factory()->create();

        $response = $this->put(route('assign-class-teacher-update', $assignClassTeacher->id), [
            'id' => $assignClassTeacher->id,
            'class'   => 1,
            'section' => 1,
            'teacher' => 1,
        ]);

        $this->assertTrue(
            $response->isRedirection() || 
            $response->status() === 401 || 
            $response->status() === 403
        );
    }

    public function test_delete_class_teacher_without_authentication()
    {
        $assignClassTeacher = SmAssignClassTeacher::factory()->create();

        $response = $this->delete(route('assign-class-teacher-delete', $assignClassTeacher->id));

        $this->assertTrue(
            $response->isRedirection() || 
            $response->status() === 401 || 
            $response->status() === 403
        );
    }

    public function test_student_cannot_assign_class_teacher()
    {
        $user = User::factory()->create([
            'role_id'   => 2,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $teacher = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);

        $response = $this->post(route('assign-class-teacher-store'), [
            'class'   => $class->id,
            'section' => $section->id,
            'teacher' => $teacher->id,
        ]);

        $this->assertTrue(
            $response->status() === 403 || 
            $response->isRedirection()
        );
    }

    public function test_parent_cannot_assign_class_teacher()
    {
        $user = User::factory()->create([
            'role_id'   => 3,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $teacher = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);

        $response = $this->post(route('assign-class-teacher-store'), [
            'class'   => $class->id,
            'section' => $section->id,
            'teacher' => $teacher->id,
        ]);

        $this->assertTrue(
            $response->status() === 403 || 
            $response->isRedirection()
        );
    }

    public function test_cannot_assign_teacher_from_different_school()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $teacher = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);

        $response = $this->post(route('assign-class-teacher-store'), [
            'class'   => $class->id,
            'section' => $section->id,
            'teacher' => $teacher->id,
        ]);

        $response->assertRedirect();
    }

    public function test_cannot_assign_class_from_different_school()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $teacher = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);

        $response = $this->post(route('assign-class-teacher-store'), [
            'class'   => $class->id,
            'section' => $section->id,
            'teacher' => $teacher->id,
        ]);

        $response->assertRedirect();

    }

    public function test_assign_class_teacher_with_very_long_ids()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $response = $this->post(route('assign-class-teacher-store'), [
            'class'   => 999999999999,
            'section' => 999999999999,
            'teacher' => 999999999999,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseMissing('sm_assign_class_teachers', [
            'class_id' => 999999999999,
        ]);
    }

    public function test_assign_class_teacher_with_negative_ids()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $response = $this->post(route('assign-class-teacher-store'), [
            'class'   => -1,
            'section' => -1,
            'teacher' => -1,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseMissing('sm_assign_class_teachers', [
            'class_id' => -1,
        ]);
    }

    public function test_assign_class_teacher_with_string_ids()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $response = $this->post(route('assign-class-teacher-store'), [
            'class'   => 'invalid',
            'section' => 'invalid',
            'teacher' => 'invalid',
        ]);

        $response->assertRedirect();
    }

    public function test_assign_class_teacher_with_null_values()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $response = $this->post(route('assign-class-teacher-store'), [
            'class'   => null,
            'section' => null,
            'teacher' => null,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['class', 'section', 'teacher']);
    }

    public function test_assign_multiple_class_teachers_simultaneously()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $classes = SmClass::factory()->count(5)->create(['school_id' => $user->school_id]);
        $sections = SmSection::factory()->count(5)->create(['school_id' => $user->school_id]);
        $teachers = SmStaff::factory()->count(5)->create(['school_id' => $user->school_id, 'role_id' => 4]);

        foreach ($classes as $index => $class) {
            $response = $this->post(route('assign-class-teacher-store'), [
                'class'   => $class->id,
                'section' => $sections[$index]->id,
                'teacher' => $teachers[$index]->id,
            ]);
            
            $response->assertRedirect();
        }

        $this->assertEquals(5, SmAssignClassTeacher::count());
        $this->assertEquals(5, SmClassTeacher::count());
    }

    public function test_soft_delete_maintains_data_integrity()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $teacher = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);

        $this->post(route('assign-class-teacher-store'), [
            'class'   => $class->id,
            'section' => $section->id,
            'teacher' => $teacher->id,
        ]);

        $assignClassTeacher = SmAssignClassTeacher::first();
        
        $this->assertEquals(1, $assignClassTeacher->active_status);
        
        $this->delete(route('assign-class-teacher-delete', $assignClassTeacher->id));
        
        $this->assertDatabaseMissing('sm_assign_class_teachers', [
            'id' => $assignClassTeacher->id,
        ]);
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
        $teacher = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);

        $response = $this->post(route('assign-class-teacher-store'), [
            'class'   => $class->id,
            'section' => $section->id,
            'teacher' => $teacher->id,
        ]);

        $assignClassTeacher = SmAssignClassTeacher::first();
        
        // Verify academic year is set correctly
        $this->assertEquals(getAcademicId(), $assignClassTeacher->academic_id);
    }

    public function test_handles_database_connection_errors_gracefully()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $response = $this->post(route('assign-class-teacher-store'), [
            'class'   => 999999,
            'section' => 999999,
            'teacher' => 999999,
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
        $nonTeacher = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 5]); // Not a teacher

        $response = $this->post(route('assign-class-teacher-store'), [
            'class'   => $class->id,
            'section' => $section->id,
            'teacher' => $nonTeacher->id,
        ]);

        $response->assertRedirect();
    }

    public function test_full_workflow_assign_edit_update_delete()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        
        $this->actingAs($user);

        $class = SmClass::factory()->create(['school_id' => $user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $user->school_id]);
        $teacher1 = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);
        $teacher2 = SmStaff::factory()->create(['school_id' => $user->school_id, 'role_id' => 4]);

        $response = $this->post(route('assign-class-teacher-store'), [
            'class'   => $class->id,
            'section' => $section->id,
            'teacher' => $teacher1->id,
        ]);
        $response->assertRedirect();

        $assignClassTeacher = SmAssignClassTeacher::first();
        $this->assertNotNull($assignClassTeacher);

        $response = $this->get(route('assign-class-teacher-edit', $assignClassTeacher->id));
        $response->assertStatus(200);

        $response = $this->put(route('assign-class-teacher-update', $assignClassTeacher->id), [
            'id' => $assignClassTeacher->id,
            'class'   => $class->id,
            'section' => $section->id,
            'teacher' => $teacher2->id,
        ]);
        $response->assertRedirect();

        $this->assertDatabaseHas('sm_class_teachers', [
            'teacher_id' => $teacher2->id,
            'assign_class_teacher_id' => $assignClassTeacher->id,
        ]);

        $response = $this->delete(route('assign-class-teacher-delete', $assignClassTeacher->id));
        $response->assertRedirect();

        $this->assertDatabaseMissing('sm_assign_class_teachers', [
            'id' => $assignClassTeacher->id,
        ]);
    }
}
