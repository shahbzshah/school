<?php

namespace Tests\Feature\Modules\ParentRegistration;

use App\Models\SmClass;
use App\Models\SmSection;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Feature coverage for the ParentRegistration module.
 *
 * Module: ParentRegistration
 * Routes: Modules/ParentRegistration/Routes/tenant.php (prefix: parentregistration)
 * Controller: Modules\ParentRegistration\Http\Controllers\ParentRegistrationController
 */
class ParentRegistrationStudentListTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private SmClass $class;
    private SmSection $section;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role_id' => 1,
            'school_id' => 1,
        ]);

        app()->setLocale('en');

        $this->class = new SmClass();
        $this->class->class_name = 'Module Test Class';
        $this->class->school_id = 1;
        $this->class->academic_id = getAcademicId();
        $this->class->active_status = 1;
        $this->class->save();

        $this->section = new SmSection();
        $this->section->section_name = 'Module Test Section';
        $this->section->school_id = 1;
        $this->section->academic_id = getAcademicId();
        $this->section->active_status = 1;
        $this->section->save();
    }

    private function asAdmin(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        $this->actingAs($this->admin);
    }

    private function createRegistration(array $overrides = []): int
    {
        DB::table('sm_student_registrations')->insert(array_merge([
            'first_name' => 'New',
            'last_name' => 'Applicant',
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'academic_id' => getAcademicId(),
            'school_id' => 1,
            'student_email' => 'applicant@example.com',
            'student_mobile' => '01700000000',
            'guardian_name' => 'Guardian',
            'guardian_email' => 'guardian@example.com',
            'guardian_mobile' => '01700000001',
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));

        return (int) DB::table('sm_student_registrations')->max('id');
    }

    public function test_guest_cannot_view_registration_student_list(): void
    {
        $response = $this->get('parentregistration/student-list');

        $response->assertRedirect();
        $this->assertGuest();
    }

    public function test_admin_can_view_registration_student_list(): void
    {
        $this->asAdmin();

        $response = $this->get('parentregistration/student-list');

        $response->assertOk();
        $response->assertViewIs('parentregistration::student_list');
        $response->assertViewHas('students');
        $response->assertViewHas('classes');
        $response->assertViewHas('academic_years');
    }

    public function test_student_list_displays_registered_applicant(): void
    {
        $this->asAdmin();
        $this->createRegistration();

        $response = $this->get('parentregistration/student-list');

        $response->assertOk();
        $response->assertSee('New');
        $response->assertSee('Applicant');

        $students = $response->viewData('students');
        $this->assertCount(1, $students);
        $this->assertSame('New', $students->first()->first_name);
    }

    public function test_admin_can_open_registration_edit_form(): void
    {
        $this->asAdmin();
        $id = $this->createRegistration();

        $response = $this->get("parentregistration/student-edit/{$id}");

        $response->assertOk();
        $response->assertViewIs('parentregistration::student_approve');
        $response->assertViewHas('edit_mode', true);
    }

    public function test_admin_can_update_pending_registration(): void
    {
        $this->asAdmin();
        $id = $this->createRegistration();

        $response = $this->post('parentregistration/student-update', [
            'parent_registration_student_id' => $id,
            'session' => getAcademicId(),
            'class' => $this->class->id,
            'section' => $this->section->id,
            'first_name' => 'Updated',
            'last_name' => 'Applicant',
            'date_of_birth' => '01/01/2010',
            'phone_number' => '01700000002',
            'guardians_name' => 'Updated Guardian',
            'guardians_email' => 'updated.guardian@example.com',
            'guardians_phone' => '01700000003',
            'relationButton' => 'F',
        ]);

        $response->assertRedirect('parentregistration/student-list');
        $this->assertDatabaseHas('sm_student_registrations', [
            'id' => $id,
            'first_name' => 'Updated',
            'student_mobile' => '01700000002',
        ]);
    }

    public function test_search_filters_applications_by_class(): void
    {
        $this->asAdmin();

        $otherClass = new SmClass();
        $otherClass->class_name = 'Other Class';
        $otherClass->school_id = 1;
        $otherClass->academic_id = getAcademicId();
        $otherClass->active_status = 1;
        $otherClass->save();

        $this->createRegistration(['first_name' => 'Match']);
        $this->createRegistration([
            'first_name' => 'NoMatch',
            'class_id' => $otherClass->id,
        ]);

        $response = $this->post('parentregistration/student-list', [
            'class' => $this->class->id,
            'academic_year' => getAcademicId(),
        ]);

        $response->assertOk();
        $response->assertViewIs('parentregistration::student_list');

        $students = $response->viewData('students');
        $this->assertCount(1, $students);
        $this->assertSame('Match', $students->first()->first_name);
    }

    public function test_search_filters_applications_by_section(): void
    {
        $this->asAdmin();

        $otherSection = new SmSection();
        $otherSection->section_name = 'Other Section';
        $otherSection->school_id = 1;
        $otherSection->academic_id = getAcademicId();
        $otherSection->active_status = 1;
        $otherSection->save();

        $this->createRegistration(['first_name' => 'InSection']);
        $this->createRegistration([
            'first_name' => 'OutSection',
            'section_id' => $otherSection->id,
        ]);

        $response = $this->post('parentregistration/student-list', [
            'section' => $this->section->id,
        ]);

        $response->assertOk();
        $students = $response->viewData('students');
        $this->assertCount(1, $students);
        $this->assertSame('InSection', $students->first()->first_name);
    }

    public function test_admin_can_delete_temporary_registration(): void
    {
        $this->asAdmin();
        $id = $this->createRegistration();

        $response = $this->post('parentregistration/student-delete', ['id' => $id]);

        $response->assertRedirect();
        $this->assertDatabaseMissing('sm_student_registrations', ['id' => $id]);
    }

    public function test_approve_without_section_does_not_create_student(): void
    {
        $this->asAdmin();
        $id = $this->createRegistration(['section_id' => null]);

        $studentsBefore = DB::table('sm_students')->count();

        $response = $this->from('parentregistration/student-list')
            ->post('parentregistration/student-approve', ['id' => $id]);

        $response->assertRedirect('parentregistration/student-list');
        $this->assertSame($studentsBefore, DB::table('sm_students')->count());
        $this->assertDatabaseHas('sm_student_registrations', ['id' => $id]);
    }

    public function test_approve_with_unknown_registration_is_handled_gracefully(): void
    {
        $this->asAdmin();

        $studentsBefore = DB::table('sm_students')->count();

        $response = $this->from('parentregistration/student-list')
            ->post('parentregistration/student-approve', ['id' => 987654]);

        $response->assertRedirect('parentregistration/student-list');
        $this->assertSame($studentsBefore, DB::table('sm_students')->count());
    }

    public function test_guest_cannot_approve_registration(): void
    {
        $id = $this->createRegistration();

        $response = $this->post('parentregistration/student-approve', ['id' => $id]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_student_registrations', ['id' => $id]);
    }
}
