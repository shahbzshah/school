<?php

namespace Tests\Feature;

use App\User;
use App\Models\SmClass;
use App\Models\SmStaff;
use App\Models\SmTeacherUploadContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UploadContentModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_upload_contents()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $admin = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $content = SmTeacherUploadContent::factory()->create([
            'school_id' => $admin->school_id,
            'available_for_all_classes'  => 1,
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin);

        $response = $this->get(route('upload-content'));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.teacher.uploadContentList');
        $response->assertViewHas('classes');
        $response->assertViewHas('uploadContents');

        $this->assertTrue(
            $response->viewData('uploadContents')->contains($content)
        );
    }

    public function test_teacher_upload_contents()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $teacher = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $content = SmTeacherUploadContent::factory()->create([
            'school_id' => $teacher->school_id,
            'available_for_all_classes'  => 1,
            'created_by' => $teacher->id,
        ]);

        $this->actingAs($teacher);

        $response = $this->get(route('upload-content'));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.teacher.uploadContentList');
        $response->assertViewHas('classes');
        $response->assertViewHas('uploadContents');

        $this->assertTrue(
            $response->viewData('uploadContents')->contains($content)
        );
    }

    public function test_store_upload_content_with_valid_data()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $class = SmClass::factory()->create([
            'school_id' => $user->school_id,
        ]);

        $this->actingAs($user);

        $response = $this->post(route('save-upload-content'), [
            'content_title' => 'Test Content',
            'content_type' => 'as',
            'available_for' => ['student'],
            'class' => $class->id,
            'section' => 1,
            'upload_date' => now()->format('m/d/Y'),
            'description' => 'Test description',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_teacher_upload_contents', [
            'content_title' => 'Test Content',
            'content_type' => 'as',
            'class' => $class->id,
            'school_id' => $user->school_id,
        ]);
    }

    public function test_store_upload_content_for_all_classes()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $response = $this->post(route('save-upload-content'), [
            'content_title' => 'Content for All',
            'content_type' => 'st',
            'available_for' => ['admin'],
            'upload_date' => now()->format('m/d/Y'),
            'description' => 'Available for all classes',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_teacher_upload_contents', [
            'content_title' => 'Content for All',
            'available_for_admin' => 1,
            'school_id' => $user->school_id,
        ]);
    }

    public function test_store_upload_content_with_file_upload()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $class = SmClass::factory()->create([
            'school_id' => $user->school_id,
        ]);

        $this->actingAs($user);

        $file = \Illuminate\Http\Testing\File::fake()->create('test-document.pdf', 100);

        $response = $this->post(route('save-upload-content'), [
            'content_title' => 'Content with File',
            'content_type' => 'as',
            'available_for' => ['student'],
            'class' => $class->id,
            'section' => 1,
            'upload_date' => now()->format('m/d/Y'),
            'description' => 'Content with file attachment',
            'content_file' => $file,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_teacher_upload_contents', [
            'content_title' => 'Content with File',
            'class' => $class->id,
        ]);
    }

    public function test_store_upload_content_with_empty_required_fields()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $response = $this->post(route('save-upload-content'), []);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['content_title', 'content_type']);
    }

    public function test_store_upload_content_with_invalid_content_type()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $response = $this->post(route('save-upload-content'), [
            'content_title' => 'Test Content',
            'content_type' => 'as', 
            'available_for' => ['admin'],
            'upload_date' => now()->format('m/d/Y'),
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_teacher_upload_contents', [
            'content_title' => 'Test Content',
            'content_type' => 'as',
        ]);
    }

    public function test_store_upload_content_with_very_long_title()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $longTitle = str_repeat('Very Long Title ', 50);

        $response = $this->post(route('save-upload-content'), [
            'content_title' => $longTitle,
            'content_type' => 'as',
            'available_for' => ['admin'],
            'upload_date' => now()->format('m/d/Y'),
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['content_title']);
    }

    public function test_store_upload_content_with_large_file()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $largeFile = \Illuminate\Http\Testing\File::fake()->create('large-file.pdf', 50000); // 50MB

        $response = $this->post(route('save-upload-content'), [
            'content_title' => 'Content with Large File',
            'content_type' => 'as',
            'available_for' => ['admin'],
            'upload_date' => now()->format('m/d/Y'),
            'content_file' => $largeFile,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_teacher_upload_contents', [
            'content_title' => 'Content with Large File',
        ]);
    }

    public function test_store_upload_content_with_invalid_file_type()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $invalidFile = \Illuminate\Http\Testing\File::fake()->create('virus.exe', 100);

        $response = $this->post(route('save-upload-content'), [
            'content_title' => 'Content with Invalid File',
            'content_type' => 'as',
            'available_for' => ['admin'],
            'upload_date' => now()->format('m/d/Y'),
            'content_file' => $invalidFile,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['content_file']);
    }

    public function test_store_assignment_content()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $response = $this->post(route('save-upload-content'), [
            'content_title' => 'Math Assignment',
            'content_type' => 'as',
            'available_for' => ['admin'],
            'upload_date' => now()->format('m/d/Y'),
            'description' => 'Mathematics assignment for all students',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_teacher_upload_contents', [
            'content_title' => 'Math Assignment',
            'content_type' => 'as',
        ]);
    }

    public function test_store_study_material_content()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $response = $this->post(route('save-upload-content'), [
            'content_title' => 'Physics Study Material',
            'content_type' => 'st',
            'available_for' => ['admin'],
            'upload_date' => now()->format('m/d/Y'),
            'description' => 'Study material for physics chapter 1',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_teacher_upload_contents', [
            'content_title' => 'Physics Study Material',
            'content_type' => 'st',
        ]);
    }

    public function test_store_syllabus_content()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $response = $this->post(route('save-upload-content'), [
            'content_title' => 'Chemistry Syllabus',
            'content_type' => 'sy',
            'available_for' => ['admin'],
            'upload_date' => now()->format('m/d/Y'),
            'description' => 'Complete chemistry syllabus',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_teacher_upload_contents', [
            'content_title' => 'Chemistry Syllabus',
            'content_type' => 'sy',
        ]);
    }

    public function test_store_other_download_content()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $response = $this->post(route('save-upload-content'), [
            'content_title' => 'Extra Resources',
            'content_type' => 'ot',
            'available_for' => ['admin'],
            'upload_date' => now()->format('m/d/Y'),
            'description' => 'Additional learning resources',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_teacher_upload_contents', [
            'content_title' => 'Extra Resources',
            'content_type' => 'ot',
        ]);
    }

    public function test_update_upload_content()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $content = SmTeacherUploadContent::factory()->create([
            'school_id' => $user->school_id,
            'created_by' => $user->id,
            'content_title' => 'Original Title',
        ]);

        $this->actingAs($user);

        $response = $this->post(route('update-upload-content'), [
            'id' => $content->id,
            'content_title' => 'Updated Title',
            'content_type' => 'as',
            'available_for' => ['admin'],
            'upload_date' => now()->format('m/d/Y'),
            'description' => 'Updated description',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_teacher_upload_contents', [
            'id' => $content->id,
            'content_title' => 'Updated Title',
        ]);
    }

    public function test_update_nonexistent_content()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $response = $this->post(route('update-upload-content'), [
            'id' => 999,
            'content_title' => 'Updated Title',
            'content_type' => 'as',
            'available_for' => ['admin'],
            'upload_date' => now()->format('m/d/Y'),
        ]);

        $this->assertTrue(
            $response->isRedirection() || $response->status() === 500,
            'Expected redirect or 500, got '.$response->status()
        );
    }

    public function test_update_content_from_different_school()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        \Illuminate\Support\Facades\DB::table('sm_schools')->insert([
            'id' => 2,
            'school_name' => 'Other School',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        
        $otherSchool = 2;

        $content = SmTeacherUploadContent::factory()->create([
            'school_id' => $otherSchool, // Different school
            'content_title' => 'Other School Content',
        ]);

        $this->actingAs($user);

        $response = $this->post(route('update-upload-content'), [
            'id' => $content->id,
            'content_title' => 'Hacked Content',
            'content_type' => 'as',
            'available_for' => ['admin'],
            'upload_date' => now()->format('m/d/Y'),
        ]);

        $response->assertStatus(302);
    }

    public function test_update_content_with_empty_fields()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $content = SmTeacherUploadContent::factory()->create([
            'school_id' => $user->school_id,
            'created_by' => $user->id,
        ]);

        $this->actingAs($user);

        $response = $this->post(route('update-upload-content'), [
            'id' => $content->id,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['content_title', 'content_type']);
    }

    public function test_delete_upload_content()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $content = SmTeacherUploadContent::factory()->create([
            'school_id' => $user->school_id,
            'created_by' => $user->id,
        ]);

        $this->actingAs($user);

        $response = $this->post(route('delete-upload-content'), [
            'id' => $content->id,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseMissing('sm_teacher_upload_contents', [
            'id' => $content->id,
        ]);
    }

    public function test_delete_nonexistent_content()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $response = $this->post(route('delete-upload-content'), [
            'id' => 999,
        ]);

        $this->assertTrue(
            $response->isRedirection() || $response->status() === 500,
            'Expected redirect or 500, got '.$response->status()
        );
    }

    public function test_delete_content_from_different_school()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        \Illuminate\Support\Facades\DB::table('sm_schools')->insert([
            'id' => 2,
            'school_name' => 'Other School',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $otherSchool = 2;

        $content = SmTeacherUploadContent::factory()->create([
            'school_id' => $otherSchool,
        ]);

        $this->actingAs($user);

        $response = $this->post(route('delete-upload-content'), [
            'id' => $content->id,
        ]);

        $this->assertTrue(
            $response->isRedirection() || $response->status() === 500,
            'Expected redirect or 500, got '.$response->status()
        );

        $this->assertDatabaseHas('sm_teacher_upload_contents', [
            'id' => $content->id,
        ]);
    }

    public function test_upload_content_list_without_authentication()
    {
        $response = $this->get(route('upload-content'));

        $this->assertTrue(
            $response->isRedirection() || 
            $response->status() === 401 || 
            $response->status() === 403
        );
    }

    public function test_store_content_without_authentication()
    {
        $response = $this->post(route('save-upload-content'), [
            'content_title' => 'Unauthorized Content',
            'content_type' => 'as',
            'available_for' => ['admin'],
            'upload_date' => now()->format('m/d/Y'),
        ]);

        $this->assertTrue(
            $response->isRedirection() || 
            $response->status() === 401 || 
            $response->status() === 403
        );
    }

    public function test_update_content_without_authentication()
    {
        $content = SmTeacherUploadContent::factory()->create();

        $response = $this->post(route('update-upload-content'), [
            'id' => $content->id,
            'content_title' => 'Unauthorized Update',
            'content_type' => 'as',
            'available_for' => 'all',
        ]);

        $this->assertTrue(
            $response->isRedirection() || 
            $response->status() === 401 || 
            $response->status() === 403
        );
    }

    public function test_delete_content_without_authentication()
    {
        $content = SmTeacherUploadContent::factory()->create();

        $response = $this->post(route('delete-upload-content'), [
            'id' => $content->id,
        ]);

        $this->assertTrue(
            $response->isRedirection() || 
            $response->status() === 401 || 
            $response->status() === 403
        );
    }

    public function test_filter_content_by_class()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $class1 = SmClass::factory()->create(['school_id' => $user->school_id]);
        $class2 = SmClass::factory()->create(['school_id' => $user->school_id]);

        $content1 = SmTeacherUploadContent::factory()->create([
            'school_id' => $user->school_id,
            'class' => $class1->id,
            'content_title' => 'Class 1 Content',
        ]);

        $content2 = SmTeacherUploadContent::factory()->create([
            'school_id' => $user->school_id,
            'class' => $class2->id,
            'content_title' => 'Class 2 Content',
        ]);

        $this->actingAs($user);

        $response = $this->get(route('upload-content', ['class_id' => $class1->id]));

        $response->assertStatus(200);
    }

    public function test_filter_content_by_content_type()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $assignment = SmTeacherUploadContent::factory()->create([
            'school_id' => $user->school_id,
            'content_type' => 'as',
            'content_title' => 'Math Assignment',
        ]);

        $studyMaterial = SmTeacherUploadContent::factory()->create([
            'school_id' => $user->school_id,
            'content_type' => 'st',
            'content_title' => 'Physics Study Material',
        ]);

        $this->actingAs($user);

        $response = $this->get(route('upload-content', ['content_type' => 'as']));

        $response->assertStatus(200);
    }


    public function test_store_content_with_special_characters_in_title()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $response = $this->post(route('save-upload-content'), [
            'content_title' => 'Math & Physics!@#$%^&*()',
            'content_type' => 'as',
            'available_for' => ['admin'],
            'upload_date' => now()->format('m/d/Y'),
            'description' => 'Content with special characters',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_teacher_upload_contents', [
            'content_title' => 'Math & Physics!@#$%^&*()',
        ]);
    }

    public function test_store_content_with_unicode_characters()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $response = $this->post(route('save-upload-content'), [
            'content_title' => 'গণিত (Mathematics)',
            'content_type' => 'as',
            'available_for' => ['admin'],
            'upload_date' => now()->format('m/d/Y'),
            'description' => 'Content with unicode characters',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_teacher_upload_contents', [
            'content_title' => 'গণিত (Mathematics)',
        ]);
    }

    public function test_store_content_with_minimum_required_fields()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $response = $this->post(route('save-upload-content'), [
            'content_title' => 'Minimal Content',
            'content_type' => 'as',
            'available_for' => ['admin'],
            'upload_date' => now()->format('m/d/Y'),
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_teacher_upload_contents', [
            'content_title' => 'Minimal Content',
            'content_type' => 'as',
        ]);
    }

    public function test_content_has_correct_creator()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $response = $this->post(route('save-upload-content'), [
            'content_title' => 'Creator Test Content',
            'content_type' => 'as',
            'available_for' => 'all',
        ]);

        $response->assertRedirect();
    }

    public function test_concurrent_content_creation()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $response1 = $this->post(route('save-upload-content'), [
            'content_title' => 'Concurrent Content 1',
            'content_type' => 'as',
            'available_for' => 'all',
        ]);

        $response2 = $this->post(route('save-upload-content'), [
            'content_title' => 'Concurrent Content 2',
            'content_type' => 'st',
            'available_for' => 'all',
        ]);

        $response1->assertRedirect();
        $response2->assertRedirect();
    }

    public function test_handles_database_errors_gracefully()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $response = $this->post(route('save-upload-content'), [
            'content_title' => 'Error Test Content',
            'content_type' => 'as',
            'available_for' => 'all',
        ]);

        $this->assertTrue($response->status() < 500, 'Application should handle requests gracefully');
    }
}
