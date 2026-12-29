<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\SmSection;
use App\Models\SmSchool;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class SectionModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_sections(): void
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

        $visible = SmSection::factory()->create([
            'section_name' => 'Visible A',
            'school_id' => $user->school_id,
            'academic_id' => 1,
            'active_status' => 1,
        ]);

        $hiddenInactive = SmSection::factory()->create([
            'section_name' => 'Hidden Inactive',
            'school_id' => $user->school_id,
            'academic_id' => 1,
            'active_status' => 0,
        ]);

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

    public function test_store_section()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');
        
        $user = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);
        $response = $this->post('/section-store', [
            'name' => 'Arts',
        ]);
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_sections', [
            'section_name' => 'Arts',
            'school_id'    => $user->school_id,
        ]);
    }

    public function test_edit_section()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $section = SmSection::factory()->create([
            'section_name' => 'History',
            'school_id'    => $user->school_id,
            'academic_id'  => 1,
        ]);

        $response = $this->get("/section-edit/{$section->id}");

        $response->assertStatus(200);
        $response->assertSee('History');
    }

    public function test_update_section()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $user = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $section = SmSection::factory()->create([
            'section_name' => 'Math',
            'school_id'    => $user->school_id,
            'academic_id'  => 1,
        ]);

        $response = $this->post('/section-update', [
            'id'   => $section->id,
            'name' => 'Mathematics',
        ]);

        $response->assertRedirect('/section');
        $this->assertDatabaseHas('sm_sections', [
            'id'           => $section->id,
            'section_name' => 'Mathematics',
        ]);
    }

    public function test_delete_section()
    {
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');
        
        $user = \App\User::factory()->create([
            'role_id'   => 1,
            'school_id' => 1,
        ]);

        $this->actingAs($user);

        $section = SmSection::factory()->create([
            'section_name' => 'Chemistry',
            'school_id'    => $user->school_id,
            'academic_id'  => 1,
        ]);

        $response = $this->get("/section-delete/{$section->id}");

        $response->assertRedirect();
        $this->assertDatabaseMissing('sm_sections', [
            'id' => $section->id,
        ]);
    }
}
