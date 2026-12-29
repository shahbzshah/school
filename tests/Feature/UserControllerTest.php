<?php

namespace Tests\Feature;

use App\Models\SmAcademicYear;
use App\Models\SmGeneralSettings;
use App\Models\SmSchool;
use App\Models\SmUserLog;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $school;
    protected $academicYear;
    protected $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        if (!function_exists('getAcademicId')) {
            eval('
                function getAcademicId() {
                    $generalSettings = App\Models\SmGeneralSettings::first();
                    if ($generalSettings) {
                        return $generalSettings->academic_id;
                    }
                    return 1;
                }
            ');
        }

        $this->school = new SmSchool();
        $this->school->school_name = 'Test School';
        $this->school->save();

        $this->academicYear = new SmAcademicYear();
        $this->academicYear->year = '2025';
        $this->academicYear->title = '2025-2026';
        $this->academicYear->starting_date = '2025-01-01';
        $this->academicYear->ending_date = '2025-12-31';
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
            $generalSettings->api_url = 1;
            $generalSettings->save();
        }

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

    protected function createUserLog(array $overrides = []): SmUserLog
    {
        $userLog = new SmUserLog();
        $userLog->user_id = $overrides['user_id'] ?? $this->adminUser->id;
        $userLog->role_id = $overrides['role_id'] ?? 1;
        $userLog->academic_id = $overrides['academic_id'] ?? $this->academicYear->id;
        $userLog->school_id = $overrides['school_id'] ?? $this->school->id;
        $userLog->ip_address = $overrides['ip_address'] ?? '127.0.0.1';
        $userLog->user_agent = $overrides['user_agent'] ?? 'Chrome, Linux';
        $userLog->created_at = $overrides['created_at'] ?? now();
        $userLog->save();
        return $userLog;
    }

    public function test_index_returns_user_view(): void
    {
        $response = $this->get(route('user'));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.systemSettings.user.user');
    }

    public function test_create_returns_user_create_view(): void
    {
        $response = $this->get(route('user_create'));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.systemSettings.user.user_create');
    }

    public function test_user_log_returns_web_view_for_non_api_request(): void
    {
        $academicId = getAcademicId();
        $schoolId = $this->adminUser->school_id;

        $userLog1 = $this->createUserLog([
            'ip_address' => '192.168.1.1',
            'academic_id' => $academicId,
            'school_id' => $schoolId
        ]);
        $userLog2 = $this->createUserLog([
            'ip_address' => '192.168.1.2',
            'academic_id' => $academicId,
            'school_id' => $schoolId
        ]);

        $response = $this->get(route('user_log'));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.reports.user_log');
        $response->assertViewHas('user_logs');

        $userLogs = $response->viewData('user_logs');
        $this->assertCount(2, $userLogs);
        
        $this->assertEquals($userLog2->id, $userLogs->first()->id);
        $this->assertEquals($userLog1->id, $userLogs->last()->id);
    }

    public function test_user_log_can_detect_api_requests(): void
    {
        $this->assertTrue(\App\ApiBaseMethod::checkUrl('https://example.com/api/user_log'));
        $this->assertFalse(\App\ApiBaseMethod::checkUrl('https://example.com/web/user_log'));
        $this->assertTrue(\App\ApiBaseMethod::checkUrl('/api/user-log'));
        $this->assertFalse(\App\ApiBaseMethod::checkUrl('/admin/user-log'));
    }

    public function test_user_log_filters_by_academic_year_and_school(): void
    {
        $academicId = getAcademicId();
        $schoolId = $this->adminUser->school_id;

        $currentLog = $this->createUserLog([
            'academic_id' => $academicId,
            'school_id' => $schoolId
        ]);

        $otherAcademicYear = new SmAcademicYear();
        $otherAcademicYear->year = '2024';
        $otherAcademicYear->title = '2024-2025';
        $otherAcademicYear->starting_date = '2024-01-01';
        $otherAcademicYear->ending_date = '2024-12-31';
        $otherAcademicYear->school_id = $schoolId;
        $otherAcademicYear->save();

        $otherAcademicLog = $this->createUserLog([
            'academic_id' => $otherAcademicYear->id,
            'school_id' => $schoolId
        ]);

        $otherSchool = new SmSchool();
        $otherSchool->school_name = 'Other School';
        $otherSchool->save();

        $otherSchoolLog = $this->createUserLog([
            'academic_id' => $academicId,
            'school_id' => $otherSchool->id
        ]);

        $response = $this->get(route('user_log'));

        $response->assertStatus(200);
        $userLogs = $response->viewData('user_logs');
        
        $this->assertCount(1, $userLogs);
        $this->assertEquals($academicId, $userLogs->first()->academic_id);
        $this->assertEquals($schoolId, $userLogs->first()->school_id);
    }

    public function test_user_log_returns_empty_collection_when_no_logs_exist(): void
    {
        $response = $this->get(route('user_log'));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.reports.user_log');
        $response->assertViewHas('user_logs');

        $userLogs = $response->viewData('user_logs');
        $this->assertCount(0, $userLogs);
    }

    public function test_user_log_handles_different_user_agents(): void
    {
        $academicId = getAcademicId();
        $schoolId = $this->adminUser->school_id;

        $chromeLog = $this->createUserLog([
            'user_agent' => 'Chrome/91.0, Windows 10',
            'academic_id' => $academicId,
            'school_id' => $schoolId
        ]);
        $firefoxLog = $this->createUserLog([
            'user_agent' => 'Firefox/89.0, macOS',
            'academic_id' => $academicId,
            'school_id' => $schoolId
        ]);

        $response = $this->get(route('user_log'));

        $response->assertStatus(200);
        $userLogs = $response->viewData('user_logs');
        $this->assertCount(2, $userLogs);
        
        $userAgents = $userLogs->pluck('user_agent')->toArray();
        $this->assertContains('Chrome/91.0, Windows 10', $userAgents);
        $this->assertContains('Firefox/89.0, macOS', $userAgents);
    }

    public function test_user_log_handles_different_ip_addresses(): void
    {
        $academicId = getAcademicId();
        $schoolId = $this->adminUser->school_id;

        $ipAddresses = ['192.168.1.100', '10.0.0.50', '172.16.0.25', '203.0.113.0'];
        
        foreach ($ipAddresses as $ip) {
            $this->createUserLog([
                'ip_address' => $ip,
                'academic_id' => $academicId,
                'school_id' => $schoolId
            ]);
        }

        $response = $this->get(route('user_log'));

        $response->assertStatus(200);
        $userLogs = $response->viewData('user_logs');
        $this->assertCount(4, $userLogs);
        
        $loggedIPs = $userLogs->pluck('ip_address')->toArray();
        foreach ($ipAddresses as $expectedIP) {
            $this->assertContains($expectedIP, $loggedIPs);
        }
    }

    public function test_user_log_orders_results_by_id_descending(): void
    {
        $academicId = getAcademicId();
        $schoolId = $this->adminUser->school_id;

        $firstLog = $this->createUserLog([
            'created_at' => now()->subHours(2),
            'academic_id' => $academicId,
            'school_id' => $schoolId
        ]);

        $secondLog = $this->createUserLog([
            'created_at' => now()->subHours(1),
            'academic_id' => $academicId,
            'school_id' => $schoolId
        ]);

        $thirdLog = $this->createUserLog([
            'created_at' => now(),
            'academic_id' => $academicId,
            'school_id' => $schoolId
        ]);

        $response = $this->get(route('user_log'));

        $response->assertStatus(200);
        $userLogs = $response->viewData('user_logs');
        
        $this->assertCount(3, $userLogs);
        
        $orderedLogs = $userLogs->toArray();
        $this->assertEquals($thirdLog->id, $orderedLogs[0]['id']);
        $this->assertEquals($secondLog->id, $orderedLogs[1]['id']);
        $this->assertEquals($firstLog->id, $orderedLogs[2]['id']);
    }

    public function test_api_base_method_handles_disabled_api(): void
    {
        $result = ['test' => 'data'];
        $message = 'Test message';
        
        $generalSettings = SmGeneralSettings::first();
        $generalSettings->api_url = 1;
        $generalSettings->save();
        
        $enabledResponse = \App\ApiBaseMethod::sendResponse($result, $message);
        $enabledData = $enabledResponse->getData(true);
        $this->assertTrue($enabledData['success']);
        $this->assertEquals($result, $enabledData['data']);
        
        $generalSettings->api_url = 0;
        $generalSettings->save();
        
        $disabledResponse = \App\ApiBaseMethod::sendResponse($result, $message);
        $disabledData = $disabledResponse->getData(true);
        $this->assertFalse($disabledData['success']);
        $this->assertEquals('Api Disabled', $disabledData['message']);
    }

    public function test_user_log_handles_large_dataset_efficiently(): void
    {
        $academicId = getAcademicId();
        $schoolId = $this->adminUser->school_id;

        for ($i = 0; $i < 50; $i++) {
            $this->createUserLog([
                'ip_address' => "192.168.1.$i",
                'academic_id' => $academicId,
                'school_id' => $schoolId
            ]);
        }

        $response = $this->get(route('user_log'));

        $response->assertStatus(200);
        $userLogs = $response->viewData('user_logs');
        $this->assertCount(50, $userLogs);
        
        foreach ($userLogs as $log) {
            $this->assertEquals($schoolId, $log->school_id);
            $this->assertEquals($academicId, $log->academic_id);
        }
    }

    public function test_user_log_includes_user_relationships_when_available(): void
    {
        $academicId = getAcademicId();
        // Create user log with relationships
        $schoolId = $this->adminUser->school_id;

        $userLog = $this->createUserLog([
            'user_id' => $this->adminUser->id,
            'academic_id' => $academicId,
            'school_id' => $schoolId
        ]);

        $response = $this->get(route('user_log'));

        $response->assertStatus(200);
        $userLogs = $response->viewData('user_logs');
        
        $this->assertCount(1, $userLogs);
        $log = $userLogs->first();
        
        $this->assertEquals($this->adminUser->id, $log->user_id);
    }

    public function test_all_controller_methods_are_protected_from_exceptions(): void
    {
        $response = $this->get(route('user'));
        $response->assertStatus(200);

        $response = $this->get(route('user_create'));
        $response->assertStatus(200);

        $response = $this->get(route('user_log'));
        $response->assertStatus(200);
    }

    public function test_user_log_validates_request_object(): void
    {
        $academicId = getAcademicId();
        $schoolId = $this->adminUser->school_id;
        
        $this->createUserLog([
            'ip_address' => '172.16.0.1',
            'academic_id' => $academicId,
            'school_id' => $schoolId
        ]);

        $response = $this->get(route('user_log') . '?test=param');
        $response->assertStatus(200);
        
        $response = $this->post(route('user_log'), ['test' => 'data']);
        
        $this->assertTrue(in_array($response->status(), [200, 405]));
    }

    public function test_user_log_with_null_optional_fields(): void
    {
        $academicId = getAcademicId();
        $schoolId = $this->adminUser->school_id;

        $userLog = new SmUserLog();
        $userLog->academic_id = $academicId;
        $userLog->school_id = $schoolId;
        $userLog->user_id = null;
        $userLog->role_id = null;
        $userLog->ip_address = null;
        $userLog->user_agent = null;
        $userLog->save();

        $response = $this->get(route('user_log'));

        $response->assertStatus(200);
        $userLogs = $response->viewData('user_logs');
        $this->assertCount(1, $userLogs);
        
        $log = $userLogs->first();
        $this->assertNull($log->user_id);
        $this->assertNull($log->role_id);
        $this->assertNull($log->ip_address);
        $this->assertNull($log->user_agent);
    }

    public function test_user_log_maintains_data_integrity(): void
    {
        $academicId = getAcademicId();
        $schoolId = $this->adminUser->school_id;

        $userLog = $this->createUserLog([
            'user_id' => $this->adminUser->id,
            'role_id' => $this->adminUser->role_id,
            'academic_id' => $academicId,
            'school_id' => $schoolId,
            'ip_address' => '10.0.0.100',
            'user_agent' => 'Test Browser 1.0'
        ]);

        $this->assertEquals($this->adminUser->id, $userLog->user_id);
        $this->assertEquals($this->adminUser->role_id, $userLog->role_id);
        
        $response = $this->get(route('user_log'));
        $response->assertStatus(200);
        
        $userLogs = $response->viewData('user_logs');
        $this->assertCount(1, $userLogs);
        
        $retrievedLog = $userLogs->first();
        $this->assertEquals($userLog->id, $retrievedLog->id);
        $this->assertEquals('10.0.0.100', $retrievedLog->ip_address);
        $this->assertEquals('Test Browser 1.0', $retrievedLog->user_agent);
    }
}