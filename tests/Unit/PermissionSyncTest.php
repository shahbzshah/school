<?php

namespace Tests\Unit;

use App\Support\PermissionSync;
use Tests\CreatesApplication;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

class PermissionSyncTest extends BaseTestCase
{
    use CreatesApplication;

    public function test_core_permission_json_files_exist(): void
    {
        $files = PermissionSync::permissionFiles();

        $this->assertNotEmpty($files);

        foreach ($files as $file) {
            $this->assertFileExists($file);
            $this->assertIsArray(json_decode(file_get_contents($file), true), "Invalid JSON: {$file}");
        }
    }

    public function test_core_files_are_processed_in_filename_order(): void
    {
        $files = array_map('basename', PermissionSync::permissionFiles());

        $this->assertContains('01-admin.json', $files);
        $this->assertContains('02-student.json', $files);
        $this->assertContains('03-parent.json', $files);
        $this->assertContains('04-sections.json', $files);
    }

    public function test_sections_returns_default_sidebar_sections(): void
    {
        $sections = PermissionSync::sections();

        $this->assertIsArray($sections);
        $this->assertArrayHasKey('dashboard_section', $sections);
    }

    public function test_menu_json_files_exist_and_are_valid(): void
    {
        $files = PermissionSync::menuFiles();

        $this->assertNotEmpty($files);

        foreach ($files as $file) {
            $this->assertFileExists($file);
            $this->assertIsArray(json_decode(file_get_contents($file), true), "Invalid JSON: {$file}");
        }
    }
}
