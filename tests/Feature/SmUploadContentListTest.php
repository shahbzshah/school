<?php

namespace Tests\Feature;

use App\Models\SmAcademicYear;
use App\Models\SmGeneralSettings;
use App\Models\SmSchool;
use App\Models\SmTeacherUploadContent;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SmUploadContentListTest extends TestCase
{
    use RefreshDatabase;

    protected $school;
    protected $academicYear;
    protected $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = new SmSchool();
        $this->school->school_name = 'Test School';
        $this->school->save();

        $this->academicYear = new SmAcademicYear();
        $this->academicYear->year = '2023';
        $this->academicYear->title = '2023-2024';
        $this->academicYear->starting_date = '2023-01-01';
        $this->academicYear->ending_date = '2023-12-31';
        $this->academicYear->school_id = $this->school->id;
        $this->academicYear->save();

        $generalSettings = SmGeneralSettings::first();
        if (!$generalSettings) {
            $generalSettings = new SmGeneralSettings();
            $generalSettings->school_name = 'Test School';
            $generalSettings->site_title = 'Test Site';
            $generalSettings->school_code = 'TS001';
            $generalSettings->address = '123 Test Street';
            $generalSettings->phone = '123456789';
            $generalSettings->email = 'test@school.com';
            $generalSettings->school_id = $this->school->id;
            $generalSettings->session_id = $this->academicYear->id;
            $generalSettings->academic_id = $this->academicYear->id;
            $generalSettings->file_size = 10240;
            $generalSettings->save();
        }
        
        session()->put('sessionId', $this->academicYear->id);

        $this->adminUser = new User();
        $this->adminUser->full_name = 'Admin User';
        $this->adminUser->email = 'admin@test.com';
        $this->adminUser->password = Hash::make('password');
        $this->adminUser->role_id = 1;
        $this->adminUser->school_id = $this->school->id;
        $this->adminUser->active_status = 1;
        $this->adminUser->save();
        $this->actingAs($this->adminUser);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');
    }

    protected function createContent(array $overrides = []): SmTeacherUploadContent
    {
        $content = new SmTeacherUploadContent();
        $content->content_title = $overrides['content_title'] ?? 'Test Content';
        $content->content_type = $overrides['content_type'] ?? 'st';
        $content->school_id = $overrides['school_id'] ?? $this->school->id;
        $content->academic_id = $overrides['academic_id'] ?? $this->academicYear->id;
        $content->upload_date = $overrides['upload_date'] ?? '2025-01-01';
        $content->available_for_admin = $overrides['available_for_admin'] ?? 1;
        $content->available_for_all_classes = $overrides['available_for_all_classes'] ?? 0;
        $content->description = $overrides['description'] ?? null;
        $content->source_url = $overrides['source_url'] ?? null;
        $content->upload_file = $overrides['upload_file'] ?? null;
        $content->created_by = $overrides['created_by'] ?? $this->adminUser->id;
        $content->active_status = 1;
        $content->save();
        return $content;
    }


    public function test_assignment_list_displays_assignments(): void
    {
        $assignment = $this->createContent([
            'content_type' => 'as',
            'content_title' => 'Math Assignment 1'
        ]);
        $studyMaterial = $this->createContent([
            'content_type' => 'st',
            'content_title' => 'Math Study Guide'
        ]);

        $response = $this->get(route('assignment-list'));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.teacher.assignmentList');
        $response->assertViewHas('uploadContents');
        
        $uploadContents = $response->viewData('uploadContents');
        $this->assertCount(1, $uploadContents);
        $this->assertEquals('as', $uploadContents->first()->content_type);
        $this->assertEquals('Math Assignment 1', $uploadContents->first()->content_title);
    }


    public function test_study_material_list_displays_materials(): void
    {
        $assignment = $this->createContent([
            'content_type' => 'as',
            'content_title' => 'Math Assignment'
        ]);
        $studyMaterial = $this->createContent([
            'content_type' => 'st',
            'content_title' => 'Physics Study Guide'
        ]);

        $response = $this->get(route('study-metarial-list'));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.teacher.studyMetarialList');
        $response->assertViewHas('uploadContents');
        
        $uploadContents = $response->viewData('uploadContents');
        $this->assertCount(1, $uploadContents);
        $this->assertEquals('st', $uploadContents->first()->content_type);
        $this->assertEquals('Physics Study Guide', $uploadContents->first()->content_title);
    }


    public function test_syllabus_list_displays_syllabus(): void
    {
        $assignment = $this->createContent([
            'content_type' => 'as',
            'content_title' => 'Math Assignment'
        ]);
        $syllabus = $this->createContent([
            'content_type' => 'sy',
            'content_title' => 'Chemistry Syllabus'
        ]);

        $response = $this->get(route('syllabus-list'));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.teacher.syllabusList');
        $response->assertViewHas('uploadContents');
        
        $uploadContents = $response->viewData('uploadContents');
        $this->assertCount(1, $uploadContents);
        $this->assertEquals('sy', $uploadContents->first()->content_type);
        $this->assertEquals('Chemistry Syllabus', $uploadContents->first()->content_title);
    }


    public function test_other_download_list_displays_downloads(): void
    {
        $assignment = $this->createContent([
            'content_type' => 'as',
            'content_title' => 'Math Assignment'
        ]);
        $download = $this->createContent([
            'content_type' => 'ot',
            'content_title' => 'Reference Material PDF'
        ]);

        $response = $this->get(route('other-download-list'));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.teacher.otherDownloadList');
        $response->assertViewHas('uploadContents');
        
        $uploadContents = $response->viewData('uploadContents');
        $this->assertCount(1, $uploadContents);
        $this->assertEquals('ot', $uploadContents->first()->content_type);
        $this->assertEquals('Reference Material PDF', $uploadContents->first()->content_title);
    }


    public function test_lists_are_filtered_by_school_and_academic_year(): void
    {
        $currentContent = $this->createContent([
            'content_type' => 'as',
            'content_title' => 'Current Assignment',
            'school_id' => $this->school->id,
            'academic_id' => $this->academicYear->id,
        ]);

        $otherSchool = new SmSchool();
        $otherSchool->school_name = 'Other School';
        $otherSchool->save();
        
        $otherContent = $this->createContent([
            'content_type' => 'as',
            'content_title' => 'Other School Assignment',
            'school_id' => $otherSchool->id,
            'academic_id' => $this->academicYear->id,
        ]);

        $response = $this->get(route('assignment-list'));
        
        $response->assertStatus(200);
        $uploadContents = $response->viewData('uploadContents');
        
        $this->assertCount(1, $uploadContents);
        $this->assertEquals('Current Assignment', $uploadContents->first()->content_title);
        $this->assertEquals($this->school->id, $uploadContents->first()->school_id);
    }


    public function test_lists_show_empty_when_no_content_exists(): void
    {
        $response = $this->get(route('assignment-list'));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.teacher.assignmentList');
        $response->assertViewHas('uploadContents');
        
        $uploadContents = $response->viewData('uploadContents');
        $this->assertCount(0, $uploadContents);
    }


    public function test_all_list_routes_are_accessible(): void
    {
        $this->get(route('assignment-list'))->assertStatus(200);
        $this->get(route('study-metarial-list'))->assertStatus(200);
        $this->get(route('syllabus-list'))->assertStatus(200);
        $this->get(route('other-download-list'))->assertStatus(200);
    }
}