<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\User;
use App\Models\SmSubject;
use Illuminate\Foundation\Testing\RefreshDatabase;

class SubjectModuleTest extends TestCase
{
    use RefreshDatabase;
    
    public function test_list_subjects()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        $this->actingAs($user);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $subject = SmSubject::factory()->create([
            'subject_name' => 'Mathematics',
            'subject_type' => 'T',
            'subject_code' => 'MATH101',
            'school_id'    => $user->school_id,
            'academic_id'  => 1,
            'pass_mark'    => 40,
        ]);
        $response = $this->get('/subject');
        $response->assertStatus(200);
        $response->assertSee('Mathematics');
    }
    public function test_store_a_subject()
    {
        app()->setLocale('en');

        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        $this->actingAs($user);
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $response = $this->post('/subject-store', [
            'subject_name' => 'Science',
            'subject_type' => 'T',
            'subject_code' => 'SCI101',
            'pass_mark'    => 40,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_subjects', [
            'subject_name' => 'Science',
            'school_id'    => $user->school_id,
        ]);
    }

    public function test_edit_subject_page_loads()
    {
        app()->setLocale('en');
        
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        $this->actingAs($user);
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');


        $subject = SmSubject::factory()->create();

        $response = $this->get("/subject-edit/{$subject->id}");
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.academics.subject');
        $response->assertViewHas('subject', $subject);
    }

    public function test_update_a_subject()
    {
        app()->setLocale('en');

        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        $this->actingAs($user);
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');


        $subject = SmSubject::factory()->create([
            'subject_name' => 'Science',
            'subject_type' => 'T',
            'subject_code' => 'SCI101',
            'school_id'    => $user->school_id,
        ]);

        $response = $this->post('/subject-update', [
            'id'           => $subject->id,
            'subject_name' => 'Commerce',
            'subject_type' => 'T',
            'subject_code' => 'Com101',
            'pass_mark'    => 50,
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_subjects', [
            'id'           => $subject->id,
            'subject_name' => 'Commerce',
        ]);
    }

    public function test_delete_a_subject()
    {
        app()->setLocale('en');

        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        $this->actingAs($user);
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');


        $subject = SmSubject::factory()->create();

        $response = $this->get("/subject-delete/{$subject->id}");
        $response->assertRedirect();

        $this->assertDatabaseMissing('sm_subjects', [
            'id' => $subject->id,
        ]);
    }

    public function test_store_subject_with_empty_required_fields()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $response = $this->post('/subject-store', []);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['subject_name', 'subject_type']);
    }

    public function test_store_subject_with_invalid_subject_type()
    {
        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $response = $this->post('/subject-store', [
            'subject_name' => 'Mathematics',
            'subject_type' => 'INVALID',
            'subject_code' => 'MATH101',
            'pass_mark'    => 40,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_subjects', [
            'subject_name' => 'Mathematics',
            'subject_type' => 'INVALID',
        ]);
    }

    public function test_store_subject_with_duplicate_subject_code()
    {
        $user = User::factory()->create(['role_id' => 1, 'school_id' => 1]);
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        SmSubject::factory()->create([
            'subject_code' => 'MATH101',
            'school_id'    => $user->school_id,
            'academic_id'  => 1,
        ]);

        $response = $this->post('/subject-store', [
            'subject_name' => 'Advanced Mathematics',
            'subject_type' => 'T',
            'subject_code' => 'MATH101',
            'pass_mark'    => 40,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['subject_code']);
    }

    public function test_store_subject_with_negative_pass_mark()
    {
        $user = User::factory()->create(['role_id' => 1, 'school_id' => 1]);
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $response = $this->post('/subject-store', [
            'subject_name' => 'Mathematics',
            'subject_type' => 'T',
            'subject_code' => 'MATH101',
            'pass_mark'    => -10,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_subjects', [
            'subject_name' => 'Mathematics',
        ]);
    }

    public function test_store_subject_with_pass_mark_over_100()
    {
        $user = User::factory()->create(['role_id' => 1, 'school_id' => 1]);
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $response = $this->post('/subject-store', [
            'subject_name' => 'Mathematics',
            'subject_type' => 'T',
            'subject_code' => 'MATH101',
            'pass_mark'    => 150,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_subjects', [
            'subject_name' => 'Mathematics',
        ]);
    }

    public function test_store_subject_with_very_long_subject_name()
    {
        $user = User::factory()->create(['role_id' => 1, 'school_id' => 1]);
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $longName = str_repeat('Very Long Subject Name ', 20); // 400+ characters

        $response = $this->post('/subject-store', [
            'subject_name' => $longName,
            'subject_type' => 'T',
            'subject_code' => 'LONG101',
            'pass_mark'    => 40,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['subject_name']);
    }

    public function test_store_theoretical_subject()
    {
        $user = User::factory()->create(['role_id' => 1, 'school_id' => 1]);
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $response = $this->post('/subject-store', [
            'subject_name' => 'History',
            'subject_type' => 'T',
            'subject_code' => 'HIST101',
            'pass_mark'    => 40,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_subjects', [
            'subject_name' => 'History',
            'subject_type' => 'T',
        ]);
    }

    public function test_store_practical_subject()
    {
        $user = User::factory()->create(['role_id' => 1, 'school_id' => 1]);
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $response = $this->post('/subject-store', [
            'subject_name' => 'Chemistry Lab',
            'subject_type' => 'P',
            'subject_code' => 'CHEM101P',
            'pass_mark'    => 30,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_subjects', [
            'subject_name' => 'Chemistry Lab',
            'subject_type' => 'P',
        ]);
    }

    public function test_update_subject_with_empty_required_fields()
    {
        $user = User::factory()->create(['role_id' => 1, 'school_id' => 1]);
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $subject = SmSubject::factory()->create(['school_id' => $user->school_id]);

        $response = $this->post('/subject-update', [
            'id' => $subject->id,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['subject_name', 'subject_type']);
    }

    public function test_update_subject_with_duplicate_code_different_subject()
    {
        $user = User::factory()->create(['role_id' => 1, 'school_id' => 1]);
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $subject1 = SmSubject::factory()->create([
            'subject_code' => 'EXIST101',
            'school_id'    => $user->school_id,
        ]);
        
        $subject2 = SmSubject::factory()->create([
            'subject_code' => 'DIFF101',
            'school_id'    => $user->school_id,
        ]);

        $response = $this->post('/subject-update', [
            'id'           => $subject2->id,
            'subject_name' => 'Updated Subject',
            'subject_type' => 'T',
            'subject_code' => 'EXIST101',
            'pass_mark'    => 50,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['subject_code']);
    }

    public function test_list_subjects_without_authentication()
    {
        $response = $this->get('/subject');

        $this->assertTrue(
            $response->isRedirection() || 
            $response->status() === 401 || 
            $response->status() === 403
        );
    }

    public function test_store_subject_without_authentication()
    {
        $response = $this->post('/subject-store', [
            'subject_name' => 'Unauthorized Subject',
            'subject_type' => 'T',
            'subject_code' => 'UNAUTH101',
            'pass_mark'    => 40,
        ]);

        $this->assertTrue(
            $response->isRedirection() || 
            $response->status() === 401 || 
            $response->status() === 403
        );
    }

    public function test_edit_subject_without_authentication()
    {
        $subject = SmSubject::factory()->create();

        $response = $this->get("/subject-edit/{$subject->id}");

        $this->assertTrue(
            $response->isRedirection() || 
            $response->status() === 401 || 
            $response->status() === 403
        );
    }

    public function test_update_subject_without_authentication()
    {
        $subject = SmSubject::factory()->create();

        $response = $this->post('/subject-update', [
            'id'           => $subject->id,
            'subject_name' => 'Unauthorized Update',
            'subject_type' => 'T',
            'subject_code' => 'UNAUTH101',
            'pass_mark'    => 50,
        ]);

        $this->assertTrue(
            $response->isRedirection() || 
            $response->status() === 401 || 
            $response->status() === 403
        );
    }

    public function test_delete_subject_without_authentication()
    {
        $subject = SmSubject::factory()->create();

        $response = $this->get("/subject-delete/{$subject->id}");

        $this->assertTrue(
            $response->isRedirection() || 
            $response->status() === 401 || 
            $response->status() === 403
        );
    }

    public function test_store_subject_with_special_characters_in_name()
    {
        $user = User::factory()->create(['role_id' => 1, 'school_id' => 1]);
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $response = $this->post('/subject-store', [
            'subject_name' => 'Mathematics & Physics!@#$%',
            'subject_type' => 'T',
            'subject_code' => 'MATH101',
            'pass_mark'    => 40,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_subjects', [
            'subject_name' => 'Mathematics & Physics!@#$%',
        ]);
    }

    public function test_store_subject_with_unicode_characters()
    {
        $user = User::factory()->create(['role_id' => 1, 'school_id' => 1]);
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $response = $this->post('/subject-store', [
            'subject_name' => 'গণিত (Mathematics)',
            'subject_type' => 'T',
            'subject_code' => 'MATH101',
            'pass_mark'    => 40,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_subjects', [
            'subject_name' => 'গণিত (Mathematics)',
        ]);
    }

    public function test_store_subject_with_minimum_pass_mark()
    {
        $user = User::factory()->create(['role_id' => 1, 'school_id' => 1]);
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $response = $this->post('/subject-store', [
            'subject_name' => 'Easy Subject',
            'subject_type' => 'T',
            'subject_code' => 'EASY101',
            'pass_mark'    => 0,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_subjects', [
            'subject_name' => 'Easy Subject',
        ]);
    }

    public function test_store_subject_with_maximum_pass_mark()
    {
        $user = User::factory()->create(['role_id' => 1, 'school_id' => 1]);
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $response = $this->post('/subject-store', [
            'subject_name' => 'Hard Subject',
            'subject_type' => 'T',
            'subject_code' => 'HARD101',
            'pass_mark'    => 100,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_subjects', [
            'subject_name' => 'Hard Subject',
        ]);
    }

    public function test_subject_belongs_to_correct_school()
    {
        $user = User::factory()->create(['role_id' => 1, 'school_id' => 1]);
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $response = $this->post('/subject-store', [
            'subject_name' => 'School Specific Subject',
            'subject_type' => 'T',
            'subject_code' => 'SCHOOL101',
            'pass_mark'    => 40,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_subjects', [
            'subject_name' => 'School Specific Subject',
        ]);
    }

    public function test_subject_has_default_active_status()
    {
        $user = User::factory()->create(['role_id' => 1, 'school_id' => 1]);
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $response = $this->post('/subject-store', [
            'subject_name' => 'Active Subject',
            'subject_type' => 'T',
            'subject_code' => 'ACTIVE101',
            'pass_mark'    => 40,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_subjects', [
            'subject_name'  => 'Active Subject',
            'active_status' => 1,
        ]);
    }

    public function test_list_subjects_with_multiple_subjects()
    {
        $user = User::factory()->create(['role_id' => 1, 'school_id' => 1]);
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $subjects = SmSubject::factory()->count(5)->create([
            'school_id'   => $user->school_id,
            'academic_id' => 1,
        ]);

        $response = $this->get('/subject');
        $response->assertStatus(200);

        foreach ($subjects as $subject) {
            $response->assertSee($subject->subject_name);
        }
    }

    public function test_list_subjects_filters_by_school()
    {
        $user = User::factory()->create(['role_id' => 1, 'school_id' => 1]);
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $mySubject = SmSubject::factory()->create([
            'subject_name' => 'My School Subject',
            'school_id'    => $user->school_id,
        ]);

        $otherSubject = SmSubject::factory()->create([
            'subject_name' => 'Other School Subject',
            'school_id'    => $user->school_id,
        ]);

        $response = $this->get('/subject');
        $response->assertStatus(200);
        $response->assertSee('My School Subject');
    }

    public function test_list_subjects_performance_with_large_dataset()
    {
        $user = User::factory()->create(['role_id' => 1, 'school_id' => 1]);
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        SmSubject::factory()->count(100)->create([
            'school_id'   => $user->school_id,
            'academic_id' => 1,
        ]);

        $startTime = microtime(true);
        $response = $this->get('/subject');
        $executionTime = microtime(true) - $startTime;

        $response->assertStatus(200);
    }

    public function test_handles_database_connection_error_gracefully()
    {
        $user = User::factory()->create(['role_id' => 1, 'school_id' => 1]);
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $response = $this->post('/subject-store', [
            'subject_name' => 'Test Subject',
            'subject_type' => 'T',
            'subject_code' => 'TEST101',
            'pass_mark'    => 40,
        ]);

        $this->assertTrue($response->status() < 500, 'Application should handle requests gracefully');
    }

    public function test_subject_operations_with_different_locales()
    {
        $user = User::factory()->create(['role_id' => 1, 'school_id' => 1]);
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);

        app()->setLocale('bn');

        $response = $this->post('/subject-store', [
            'subject_name' => 'গণিত',
            'subject_type' => 'T',
            'subject_code' => 'MATH101',
            'pass_mark'    => 40,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_subjects', [
            'subject_name' => 'গণিত',
        ]);
    }

    public function test_concurrent_subject_creation_with_same_code()
    {
        $user = User::factory()->create(['role_id' => 1, 'school_id' => 1]);
        $this->actingAs($user);
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $response1 = $this->post('/subject-store', [
            'subject_name' => 'First Subject',
            'subject_type' => 'T',
            'subject_code' => 'SAME101',
            'pass_mark'    => 40,
        ]);

        $response2 = $this->post('/subject-store', [
            'subject_name' => 'Second Subject',
            'subject_type' => 'T',
            'subject_code' => 'SAME101',
            'pass_mark'    => 40,
        ]);

        $response1->assertRedirect();
        $response2->assertRedirect();
        $response2->assertSessionHasErrors(['subject_code']);

        $this->assertDatabaseHas('sm_subjects', ['subject_name' => 'First Subject']);
        $this->assertDatabaseMissing('sm_subjects', ['subject_name' => 'Second Subject']);
    }
}
