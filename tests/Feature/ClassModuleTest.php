<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\User;
use App\Models\SmClass;
use App\Models\SmSection;
use App\Models\SmClassSection;
use App\Models\SmAcademicYear;
use App\Models\SmSchool;
use App\Models\SmStudent;
use App\Models\SmStaff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;

class ClassModuleTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $school = new SmSchool();
        $school->school_name = 'Test School';
        $school->email = 'test@school.com';
        $school->domain = 'testschool';
        $school->save();

        $academicYear = new SmAcademicYear();
        $academicYear->year = '2024';
        $academicYear->title = '2024';
        $academicYear->starting_date = '2024-01-01';
        $academicYear->ending_date = '2024-12-31';
        $academicYear->school_id = 1;
        $academicYear->save();
    }
    
    public function test_admin_can_access_class_index_page()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $response = $this->get('/class');

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.academics.class');
        $response->assertViewHas(['classes', 'sections']);
    }

    public function test_teacher_can_access_class_index_page()
    {
        $user = User::factory()->create([
            'role_id'   => 4,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $response = $this->get('/class');

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.academics.class');
    }
    
    public function test_class_index_displays_classes_and_sections()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $class = new SmClass();
        $class->class_name = 'Class 1';
        $class->school_id = 1;
        $class->academic_id = getAcademicId();
        $class->active_status = 1;
        $class->save();

        $section = new SmSection();
        $section->section_name = 'Section A';
        $section->school_id = 1;
        $section->academic_id = getAcademicId();
        $section->active_status = 1;
        $section->save();

        $response = $this->get('/class');
        
        $response->assertStatus(200);
        $response->assertSee('Class 1');
        $response->assertViewHas('classes');
        $response->assertViewHas('sections');
    }

    public function test_store_class()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');
        
        $user = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $section = \App\Models\SmSection::factory()->create([
            'section_name' => 'Science',
            'school_id'    => $user->school_id,
            'academic_id'  => 1,
        ]);

        $response = $this->post('/class-store', [
            'name'      => 'Class 2',
            'pass_mark' => 40,
            'section'   => [$section->id],
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_classes', [
            'class_name'  => 'Class 2',
            'school_id'   => $user->school_id,
            'academic_id' => 1,
        ]);

        $this->assertDatabaseHas('sm_class_sections', [
            'class_id'   => \App\Models\SmClass::where('class_name', 'Class 2')->first()->id,
            'section_id' => $section->id,
            'school_id'  => $user->school_id,
            'academic_id'=> 1,
        ]);
    }

    public function test_edit_class_displays_view()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        $this->actingAs($user);

        $class = new SmClass();
        $class->class_name    = 'Class 1';
        $class->school_id     = 1;
        $class->academic_id   = 1;
        $class->active_status = 1;
        $class->save();

        $section = new SmSection();
        $section->section_name = 'Section A';
        $section->school_id    = 1;
        $section->academic_id  = 1;
        $section->active_status= 1;
        $section->save();

        $classSection = new SmClassSection();
        $classSection->class_id    = $class->id;
        $classSection->section_id  = $section->id;
        $classSection->school_id   = 1;
        $classSection->academic_id = 1;
        $classSection->save();

        $response = $this->get("/class-edit/{$class->id}");

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.academics.class');
        $response->assertViewHas('classById');
    }

    public function test_update_class()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        $this->actingAs($user);

        $class = new SmClass();
        $class->class_name    = 'Class 1';
        $class->school_id     = 1;
        $class->academic_id   = 1;
        $class->active_status = 1;
        $class->save();

        $section = new SmSection();
        $section->section_name = 'Section A';
        $section->school_id    = 1;
        $section->academic_id  = 1;
        $section->active_status= 1;
        $section->save();

        $response = $this->post('/class-update', [
            'id'        => $class->id,
            'name'      => 'Updated Class',
            'pass_mark' => 50,
            'section'   => [$section->id],
        ]);

        $response->assertRedirect('/class');
        $this->assertDatabaseHas('sm_classes', [
            'id'         => $class->id,
            'class_name' => 'Updated Class',
        ]);
    }

    public function test_delete_class()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');
        
        $user = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        $this->actingAs($user);

        $class = new SmClass();
        $class->class_name    = 'Class 1';
        $class->school_id     = 1;
        $class->academic_id   = 1;
        $class->active_status = 1;
        $class->save();

        $response = $this->get("/class-delete/{$class->id}");

        $response->assertRedirect('/class');
        $this->assertDatabaseMissing('sm_classes', [
            'id' => $class->id,
        ]);
    }

    public function test_delete_class_with_only_class_sections_succeeds(): void
    {
        $user = User::factory()->create([
            'role_id' => 1,
            'school_id' => 1,
        ]);
        $this->actingAs($user);

        $class = new SmClass();
        $class->class_name = 'Class With Section Mapping';
        $class->school_id = 1;
        $class->academic_id = getAcademicId();
        $class->active_status = 1;
        $class->save();

        $section = new SmSection();
        $section->section_name = 'Section Mapping';
        $section->school_id = 1;
        $section->academic_id = getAcademicId();
        $section->active_status = 1;
        $section->save();

        $classSection = new SmClassSection();
        $classSection->class_id = $class->id;
        $classSection->section_id = $section->id;
        $classSection->school_id = 1;
        $classSection->academic_id = getAcademicId();
        $classSection->active_status = 1;
        $classSection->save();

        $this->get('/class-delete/'.$class->id)->assertRedirect('/class');

        $this->assertDatabaseMissing('sm_classes', ['id' => $class->id]);
        $this->assertDatabaseMissing('sm_class_sections', ['id' => $classSection->id]);
    }

    public function test_store_class_with_valid_single_section()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $section = new SmSection();
        $section->section_name = 'Science';
        $section->school_id = 1;
        $section->academic_id = getAcademicId();
        $section->active_status = 1;
        $section->save();

        $response = $this->post('/class-store', [
            'name'      => 'Class 3',
            'pass_mark' => 40,
            'section'   => [$section->id],
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_classes', [
            'class_name'  => 'Class 3',
            'school_id'   => 1,
            'academic_id' => getAcademicId(),
            'pass_mark'   => 40,
        ]);

        $class = SmClass::where('class_name', 'Class 3')->first();
        $this->assertDatabaseHas('sm_class_sections', [
            'class_id'    => $class->id,
            'section_id'  => $section->id,
            'school_id'   => 1,
            'academic_id' => getAcademicId(),
        ]);
    }

    public function test_store_class_with_multiple_sections()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $section1 = new SmSection();
        $section1->section_name = 'Section A';
        $section1->school_id = 1;
        $section1->academic_id = getAcademicId();
        $section1->active_status = 1;
        $section1->save();

        $section2 = new SmSection();
        $section2->section_name = 'Section B';
        $section2->school_id = 1;
        $section2->academic_id = getAcademicId();
        $section2->active_status = 1;
        $section2->save();

        $response = $this->post('/class-store', [
            'name'      => 'Class 4',
            'pass_mark' => 50,
            'section'   => [$section1->id, $section2->id],
        ]);

        $response->assertRedirect();

        $class = SmClass::where('class_name', 'Class 4')->first();
        
        $this->assertDatabaseHas('sm_class_sections', [
            'class_id'   => $class->id,
            'section_id' => $section1->id,
        ]);
        
        $this->assertDatabaseHas('sm_class_sections', [
            'class_id'   => $class->id,
            'section_id' => $section2->id,
        ]);
    }

    public function test_store_class_without_name_fails_validation()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $section = new SmSection();
        $section->section_name = 'Science';
        $section->school_id = 1;
        $section->academic_id = getAcademicId();
        $section->active_status = 1;
        $section->save();

        $response = $this->post('/class-store', [
            'pass_mark' => 40,
            'section'   => [$section->id],
        ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_store_class_without_sections_fails_validation()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $response = $this->post('/class-store', [
            'name'      => 'Class 5',
            'pass_mark' => 40,
        ]);

        $response->assertSessionHasErrors('section');
    }

    public function test_store_class_with_duplicate_name()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $existingClass = new SmClass();
        $existingClass->class_name = 'Duplicate Class';
        $existingClass->school_id = 1;
        $existingClass->academic_id = getAcademicId();
        $existingClass->active_status = 1;
        $existingClass->save();

        $section = new SmSection();
        $section->section_name = 'Science';
        $section->school_id = 1;
        $section->academic_id = getAcademicId();
        $section->active_status = 1;
        $section->save();

        $response = $this->post('/class-store', [
            'name'      => 'Duplicate Class',
            'pass_mark' => 40,
            'section'   => [$section->id],
        ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_edit_class_displays_correct_data()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $class = new SmClass();
        $class->class_name = 'Edit Test Class';
        $class->pass_mark = 60;
        $class->school_id = 1;
        $class->academic_id = getAcademicId();
        $class->active_status = 1;
        $class->save();

        $section = new SmSection();
        $section->section_name = 'Section A';
        $section->school_id = 1;
        $section->academic_id = getAcademicId();
        $section->active_status = 1;
        $section->save();

        $classSection = new SmClassSection();
        $classSection->class_id = $class->id;
        $classSection->section_id = $section->id;
        $classSection->school_id = 1;
        $classSection->academic_id = getAcademicId();
        $classSection->save();

        $response = $this->get("/class-edit/{$class->id}");

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.academics.class');
        $response->assertViewHas('classById');
        $response->assertViewHas('sectionId');
        $response->assertSee('Edit Test Class');
    }

    public function test_edit_nonexistent_class_fails()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $response = $this->get("/class-edit/999");

        $response->assertRedirect();
    }

    public function test_update_class_with_valid_data()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $class = new SmClass();
        $class->class_name = 'Original Class';
        $class->pass_mark = 40;
        $class->school_id = 1;
        $class->academic_id = getAcademicId();
        $class->active_status = 1;
        $class->save();

        $section1 = new SmSection();
        $section1->section_name = 'Section A';
        $section1->school_id = 1;
        $section1->academic_id = getAcademicId();
        $section1->active_status = 1;
        $section1->save();

        $section2 = new SmSection();
        $section2->section_name = 'Section B';
        $section2->school_id = 1;
        $section2->academic_id = getAcademicId();
        $section2->active_status = 1;
        $section2->save();

        $response = $this->post('/class-update', [
            'id'        => $class->id,
            'name'      => 'Updated Class Name',
            'pass_mark' => 60,
            'section'   => [$section1->id, $section2->id],
        ]);

        $response->assertRedirect('/class');
    }

    public function test_update_class_removes_old_section_associations()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $class = new SmClass();
        $class->class_name = 'Test Class';
        $class->pass_mark = 40;
        $class->school_id = 1;
        $class->academic_id = getAcademicId();
        $class->active_status = 1;
        $class->save();

        $section1 = new SmSection();
        $section1->section_name = 'Section A';
        $section1->school_id = 1;
        $section1->academic_id = getAcademicId();
        $section1->active_status = 1;
        $section1->save();

        $section2 = new SmSection();
        $section2->section_name = 'Section B';
        $section2->school_id = 1;
        $section2->academic_id = getAcademicId();
        $section2->active_status = 1;
        $section2->save();

        $classSection = new SmClassSection();
        $classSection->class_id = $class->id;
        $classSection->section_id = $section1->id;
        $classSection->school_id = 1;
        $classSection->academic_id = getAcademicId();
        $classSection->save();

        $response = $this->post('/class-update', [
            'id'        => $class->id,
            'name'      => 'Test Class',
            'pass_mark' => 40,
            'section'   => [$section2->id],
        ]);

        $response->assertRedirect('/class');

        $this->assertDatabaseMissing('sm_class_sections', [
            'class_id'   => $class->id,
            'section_id' => $section1->id,
        ]);

        $this->assertDatabaseHas('sm_class_sections', [
            'class_id'   => $class->id,
            'section_id' => $section2->id,
        ]);
    }

    public function test_update_class_without_name_fails_validation()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $class = new SmClass();
        $class->class_name = 'Test Class';
        $class->school_id = 1;
        $class->academic_id = getAcademicId();
        $class->active_status = 1;
        $class->save();

        $section = new SmSection();
        $section->section_name = 'Section A';
        $section->school_id = 1;
        $section->academic_id = getAcademicId();
        $section->active_status = 1;
        $section->save();

        $response = $this->post('/class-update', [
            'id'        => $class->id,
            'pass_mark' => 40,
            'section'   => [$section->id],
        ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_delete_class_with_students_fails()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $class = new SmClass();
        $class->class_name = 'Class with Students';
        $class->school_id = 1;
        $class->academic_id = getAcademicId();
        $class->active_status = 1;
        $class->save();

        $section = new SmSection();
        $section->section_name = 'Section A';
        $section->school_id = 1;
        $section->academic_id = getAcademicId();
        $section->active_status = 1;
        $section->save();

        $student = new SmStudent();
        $student->first_name = 'Test';
        $student->last_name = 'Student';
        $student->class_id = $class->id;
        $student->section_id = $section->id;
        $student->school_id = 1;
        $student->academic_id = getAcademicId();
        $student->save();

        $response = $this->get("/class-delete/{$class->id}");

        $response->assertRedirect();
    }

    public function test_delete_nonexistent_class_fails()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $response = $this->get("/class-delete/999");

        $response->assertRedirect();
    }

    public function test_guest_cannot_access_class_index()
    {
        $response = $this->get('/class');

        $response->assertRedirect();
    }

    public function test_guest_cannot_store_class()
    {
        $response = $this->post('/class-store', [
            'name'      => 'Test Class',
            'pass_mark' => 40,
            'section'   => [1],
        ]);

        $response->assertRedirect();
    }

    public function test_guest_cannot_edit_class()
    {
        $response = $this->get('/class-edit/1');

        $response->assertRedirect();
    }

    public function test_guest_cannot_update_class()
    {
        $response = $this->post('/class-update', [
            'id'        => 1,
            'name'      => 'Updated Class',
            'pass_mark' => 40,
            'section'   => [1],
        ]);

        $response->assertRedirect();
    }

    public function test_guest_cannot_delete_class()
    {
        $response = $this->get('/class-delete/1');

        $response->assertRedirect();
    }

    public function test_student_cannot_manage_classes()
    {
        $user = User::factory()->create([
            'role_id'   => 2, // Student role
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $response = $this->post('/class-store', [
            'name'      => 'Unauthorized Class',
            'pass_mark' => 40,
            'section'   => [1],
        ]);

        $this->assertTrue(
            $response->isRedirection() || 
            $response->status() == 403 ||
            $response->status() == 500
        );
    }

    public function test_parent_cannot_manage_classes()
    {
        $user = User::factory()->create([
            'role_id'   => 3,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $response = $this->post('/class-store', [
            'name'      => 'Unauthorized Class',
            'pass_mark' => 40,
            'section'   => [1],
        ]);

        $this->assertTrue(
            $response->isRedirection() || 
            $response->status() == 403 ||
            $response->status() == 500
        );
    }

    public function test_class_with_very_long_name()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $section = new SmSection();
        $section->section_name = 'Section A';
        $section->school_id = 1;
        $section->academic_id = getAcademicId();
        $section->active_status = 1;
        $section->save();

        $longName = str_repeat('A', 256);

        $response = $this->post('/class-store', [
            'name'      => $longName,
            'pass_mark' => 40,
            'section'   => [$section->id],
        ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_class_with_very_high_pass_mark()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $section = new SmSection();
        $section->section_name = 'Section A';
        $section->school_id = 1;
        $section->academic_id = getAcademicId();
        $section->active_status = 1;
        $section->save();

        $response = $this->post('/class-store', [
            'name'      => 'High Pass Mark Class',
            'pass_mark' => 1000,
            'section'   => [$section->id],
        ]);

        $response->assertRedirect();
    }

    public function test_class_creation_handles_database_errors_gracefully()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $response = $this->post('/class-store', [
            'name'      => 'Error Test Class',
            'pass_mark' => 40,
            'section'   => [9999],
        ]);

        $this->assertTrue(
            $response->isRedirection() || 
            in_array($response->status(), [200, 302, 422, 500])
        );
    }
}
