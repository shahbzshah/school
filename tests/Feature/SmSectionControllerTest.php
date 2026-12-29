<?php

namespace Tests\Feature;

use App\Models\SmClass;
use App\Models\SmClassSection;
use App\Models\SmSchool;
use App\Models\SmSection;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmSectionControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_lists_only_active_sections_for_current_school(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = User::factory()->create([
            'role_id' => 1,
            'school_id' => 1,
        ]);
        $this->actingAs($user);

        $otherSchool = SmSchool::factory()->create(['id' => 2]);

        // Visible: active in same school
        $visible = SmSection::factory()->create([
            'section_name' => 'Visible A',
            'school_id' => $user->school_id,
            'academic_id' => 1,
            'active_status' => 1,
        ]);

        // Hidden: inactive
        $hiddenInactive = SmSection::factory()->create([
            'section_name' => 'Hidden Inactive',
            'school_id' => $user->school_id,
            'academic_id' => 1,
            'active_status' => 0,
        ]);

        // Hidden: other school
        $hiddenOtherSchool = SmSection::factory()->create([
            'section_name' => 'Hidden Other School',
            'school_id' => $otherSchool->id,
            'academic_id' => 1,
            'active_status' => 1,
        ]);

        $response = $this->get('/section');
        $response->assertStatus(200);
        $response->assertSee($visible->section_name);
        $response->assertDontSee($hiddenInactive->section_name);
        $response->assertDontSee($hiddenOtherSchool->section_name);
    }

    public function test_store_creates_section_and_redirects(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = User::factory()->create([
            'role_id' => 1,
            'school_id' => 1,
        ]);
        $this->actingAs($user);

        $response = $this->post('/section-store', [
            'name' => 'Arts',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_sections', [
            'section_name' => 'Arts',
            'school_id' => $user->school_id,
        ]);
    }

    public function test_edit_displays_section_for_valid_id_and_school(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = User::factory()->create([
            'role_id' => 1,
            'school_id' => 1,
        ]);
        $this->actingAs($user);

        $section = SmSection::factory()->create([
            'section_name' => 'History',
            'school_id' => $user->school_id,
            'academic_id' => 1,
        ]);

        $response = $this->get("/section-edit/{$section->id}");
        $response->assertStatus(200);
        $response->assertSee('History');
    }

    public function test_edit_redirects_back_when_section_not_found_or_wrong_school(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = User::factory()->create([
            'role_id' => 1,
            'school_id' => 1,
        ]);
        $this->actingAs($user);

        $otherSchool = SmSchool::factory()->create(['id' => 2]);

        $otherSchoolSection = SmSection::factory()->create([
            'section_name' => 'Others',
            'school_id' => $otherSchool->id,
            'academic_id' => 1,
        ]);

        $response = $this->get("/section-edit/{$otherSchoolSection->id}");
        $response->assertRedirect();
    }

    public function test_update_changes_section_name_and_redirects(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = User::factory()->create([
            'role_id' => 1,
            'school_id' => 1,
        ]);
        $this->actingAs($user);

        $section = SmSection::factory()->create([
            'section_name' => 'Math',
            'school_id' => $user->school_id,
            'academic_id' => 1,
        ]);

        $response = $this->post('/section-update', [
            'id' => $section->id,
            'name' => 'Mathematics',
        ]);

        $response->assertRedirect('/section');
        $this->assertDatabaseHas('sm_sections', [
            'id' => $section->id,
            'section_name' => 'Mathematics',
        ]);
    }

    public function test_delete_removes_section_when_not_assigned_to_class(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = User::factory()->create([
            'role_id' => 1,
            'school_id' => 1,
        ]);
        $this->actingAs($user);

        $section = SmSection::factory()->create([
            'section_name' => 'Chemistry',
            'school_id' => $user->school_id,
            'academic_id' => 1,
        ]);

        $response = $this->get("/section-delete/{$section->id}");
        $response->assertRedirect();
        $this->assertDatabaseMissing('sm_sections', [
            'id' => $section->id,
        ]);
    }

    public function test_delete_blocked_when_section_assigned_to_class(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = User::factory()->create([
            'role_id' => 1,
            'school_id' => 1,
        ]);
        $this->actingAs($user);

        $class = SmClass::factory()->create([
            'school_id' => $user->school_id,
        ]);
        $section = SmSection::factory()->create([
            'section_name' => 'Physics',
            'school_id' => $user->school_id,
            'academic_id' => 1,
        ]);

        $link = new SmClassSection();
        $link->class_id = $class->id;
        $link->section_id = $section->id;
        $link->school_id = $user->school_id;
        $link->academic_id = 1;
        $link->save();

        $response = $this->get("/section-delete/{$section->id}");
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_sections', [
            'id' => $section->id,
        ]);
    }
}
