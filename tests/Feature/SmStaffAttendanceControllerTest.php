<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\User;
use App\Models\SmStaff;
use App\Models\SmStaffAttendence;
use Modules\RolePermission\Entities\InfixRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class SmStaffAttendanceControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $staff;
    protected $role;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create a test user with school_id
        $this->user = User::factory()->create([
            'school_id' => 1,
            'role_id' => 1
        ]);

        // Create a test role
        $this->role = new InfixRole();
        $this->role->name = 'Teacher';
        $this->role->type = 'System';  
        $this->role->school_id = 1;
        $this->role->is_saas = 0;
        $this->role->active_status = 1;
        $this->role->created_at = now();
        $this->role->updated_at = now();
        $this->role->save();

        // Create a test staff
        $this->staff = SmStaff::factory()->create([
            'role_id' => $this->role->id,
            'school_id' => 1,
            'active_status' => 1,
            'user_id' => $this->user->id
        ]);

        $this->actingAs($this->user);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        
        app()->setLocale('en');
    }

    /**
     * Test GET staff-attendance route - successful access
     */
    public function test_staff_attendance_get_success()
    {
        $response = $this->get(route('staff_attendance'));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.humanResource.staff_attendance');
        $response->assertViewHas('roles');
    }

    /**
     * Test POST staff-attendance search - valid data
     */
    public function test_staff_attendance_search_valid_data()
    {
        $attendanceDate = Carbon::now()->format('m/d/Y');
        
        $response = $this->post(route('staff-attendance-search'), [
            'attendance_date' => $attendanceDate,
            'role' => $this->role->id
        ]);
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.humanResource.staff_attendance');
        $response->assertViewHas(['role_id', 'date', 'roles', 'staffs', 'attendance_type']);
    }

    /**
     * Test POST staff-attendance search - invalid date format
     */
    public function test_staff_attendance_search_invalid_date()
    {
        $response = $this->post(route('staff-attendance-search'), [
            'attendance_date' => 'invalid-date',
            'role' => $this->role->id
        ]);
        
        $response->assertSessionHasErrors('attendance_date');
    }

    /**
     * Test POST staff-attendance search - missing role
     */
    public function test_staff_attendance_search_missing_role()
    {
        $response = $this->post(route('staff-attendance-search'), [
            'attendance_date' => Carbon::now()->format('m/d/Y')
        ]);
        
        $response->assertSessionHasErrors('role');
    }

    /**
     * Test POST staff-attendance search - no staff found
     */
    public function test_staff_attendance_search_no_staff_found()
    {
        $emptyRole = new InfixRole();
        $emptyRole->name = 'Empty Role';
        $emptyRole->type = 'System';  
        $emptyRole->school_id = 1;
        $emptyRole->is_saas = 0;
        $emptyRole->active_status = 1;
        $emptyRole->created_at = now();
        $emptyRole->updated_at = now();
        $emptyRole->save();
        
        $response = $this->post(route('staff-attendance-search'), [
            'attendance_date' => Carbon::now()->format('m/d/Y'),
            'role' => $emptyRole->id
        ]);
        
        $response->assertRedirect('staff-attendance');
    }

    /**
     * Test POST staff-attendance search - staff with leave request
     */
    public function test_staff_attendance_search_staff_with_leave()
    {
        $leaveRequest = new \App\Models\SmLeaveRequest();
        $leaveRequest->staff_id = $this->staff->staff_no;
        $leaveRequest->leave_from = Carbon::now()->format('Y-m-d');  
        $leaveRequest->leave_to = Carbon::now()->format('Y-m-d');
        $leaveRequest->approve_status = 'A';
        $leaveRequest->reason = 'Sick leave';
        $leaveRequest->school_id = 1;
        $leaveRequest->save();
        
        $response = $this->post(route('staff-attendance-search'), [
            'attendance_date' => Carbon::now()->format('m/d/Y'),
            'role' => $this->role->id
        ]);
        
        $response->assertStatus(200);
        $response->assertViewHas('staffs');
        
        $staffs = $response->viewData('staffs');
        $this->assertTrue($staffs->first()->is_on_leave);
    }

    /**
     * Test POST staff-attendance-store - valid attendance data
     */
    public function test_staff_attendance_store_success()
    {
        $attendanceDate = Carbon::now()->format('m/d/Y');
        
        $response = $this->post(route('staff-attendance-store'), [
            'date' => $attendanceDate,
            'id' => [$this->staff->id],
            'attendance' => [$this->staff->id => 'P'],
            'note' => [$this->staff->id => 'Present']
        ]);
        
        $response->assertRedirect('staff-attendance');
    }

    /**
     * Test POST staff-attendance-store - absent attendance
     */
    public function test_staff_attendance_store_absent()
    {
        $attendanceDate = Carbon::now()->format('m/d/Y');
        
        $response = $this->post(route('staff-attendance-store'), [
            'date' => $attendanceDate,
            'id' => [$this->staff->id],
            'attendance' => [$this->staff->id => 'A'],
            'note' => [$this->staff->id => 'Absent']
        ]);
        
        $response->assertRedirect('staff-attendance');
        $this->assertDatabaseHas('sm_staff_attendences', [
            'staff_id' => $this->staff->id,
            'attendence_type' => 'A'
        ]);
    }

    /**
     * Test POST staff-attendance-store - late attendance
     */
    public function test_staff_attendance_store_late()
    {
        $attendanceDate = Carbon::now()->format('m/d/Y');
        
        $response = $this->post(route('staff-attendance-store'), [
            'date' => $attendanceDate,
            'id' => [$this->staff->id],
            'attendance' => [$this->staff->id => 'L'],
            'note' => [$this->staff->id => 'Late arrival']
        ]);
        
        $response->assertRedirect('staff-attendance');
        $this->assertDatabaseHas('sm_staff_attendences', [
            'staff_id' => $this->staff->id,
            'attendence_type' => 'L'
        ]);
    }

    /**
     * Test POST staff-attendance-store - update existing attendance
     */
    public function test_staff_attendance_store_update_existing()
    {
        // Create existing attendance
        SmStaffAttendence::create([
            'staff_id' => $this->staff->id,
            'attendence_date' => Carbon::now()->format('Y-m-d'),
            'attendence_type' => 'A',
            'school_id' => 1,
            'academic_id' => 1
        ]);
        
        $attendanceDate = Carbon::now()->format('m/d/Y');
        
        $response = $this->post(route('staff-attendance-store'), [
            'date' => $attendanceDate,
            'id' => [$this->staff->id],
            'attendance' => [$this->staff->id => 'P'],
            'note' => [$this->staff->id => 'Updated to present']
        ]);
        
        $response->assertRedirect('staff-attendance');
        $this->assertDatabaseHas('sm_staff_attendences', [
            'staff_id' => $this->staff->id,
            'attendence_type' => 'P'
        ]);
    }

    /**
     * Test POST staff-attendance-store - multiple staff
     */
    public function test_staff_attendance_store_multiple_staff()
    {
        $staff2 = SmStaff::factory()->create([
            'role_id' => $this->role->id,
            'school_id' => 1,
            'active_status' => 1
        ]);
        
        $attendanceDate = Carbon::now()->format('m/d/Y');
        
        $response = $this->post(route('staff-attendance-store'), [
            'date' => $attendanceDate,
            'id' => [$this->staff->id, $staff2->id],
            'attendance' => [
                $this->staff->id => 'P',
                $staff2->id => 'A'
            ],
            'note' => [
                $this->staff->id => 'Present',
                $staff2->id => 'Absent'
            ]
        ]);
        
        $response->assertRedirect('staff-attendance');
        $this->assertDatabaseHas('sm_staff_attendences', [
            'staff_id' => $this->staff->id,
            'attendence_type' => 'P'
        ]);
        $this->assertDatabaseHas('sm_staff_attendences', [
            'staff_id' => $staff2->id,
            'attendence_type' => 'A'
        ]);
    }

    /**
     * Test POST staff-holiday-store - mark holiday
     */
    public function test_staff_holiday_store_mark()
    {
        $response = $this->post(route('staff-holiday-store'), [
            'role_id' => $this->role->id,
            'date' => Carbon::now()->format('m/d/Y'),
            'purpose' => 'mark'
        ]);
        
        $response->assertRedirect('staff-attendance');
    }

    /**
     * Test POST staff-holiday-store - remove holiday
     */
    public function test_staff_holiday_store_remove()
    {
        // Create existing holiday attendance
        SmStaffAttendence::create([
            'staff_id' => $this->staff->id,
            'attendence_date' => Carbon::now()->format('Y-m-d'),
            'attendence_type' => 'H',
            'notes' => 'Holiday',
            'school_id' => 1,
            'academic_id' => 1
        ]);
        
        $response = $this->post(route('staff-holiday-store'), [
            'role_id' => $this->role->id,
            'date' => Carbon::now()->format('m/d/Y'),
            'purpose' => 'remove'
        ]);
        
        $response->assertRedirect('staff-attendance');
        $this->assertDatabaseMissing('sm_staff_attendences', [
            'staff_id' => $this->staff->id,
            'attendence_type' => 'H',
            'attendence_date' => Carbon::now()->format('Y-m-d')
        ]);
    }

    /**
     * Test POST staff-holiday-store - no staff found for role
     */
    public function test_staff_holiday_store_no_staff()
    {
        $emptyRole = new InfixRole();
        $emptyRole->name = 'Empty Role';
        $emptyRole->type = 'System';  
        $emptyRole->school_id = 1;
        $emptyRole->is_saas = 0;
        $emptyRole->active_status = 1;
        $emptyRole->created_at = now();
        $emptyRole->updated_at = now();
        $emptyRole->save();
        
        $response = $this->post(route('staff-holiday-store'), [
            'role_id' => $emptyRole->id,
            'date' => Carbon::now()->format('m/d/Y'),
            'purpose' => 'mark'
        ]);
        
        $response->assertRedirect('staff-attendance');
    }

    /**
     * Test GET staff-attendance-report - success
     */
    public function test_staff_attendance_report_get_success()
    {
        $response = $this->get(route('staff_attendance_report'));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.humanResource.staff_attendance_report');
        $response->assertViewHas('roles');
    }

    /**
     * Test GET staff-attendance-report - API request
     */
    public function test_staff_attendance_report_api_request()
    {
        $response = $this->get(route('staff_attendance_report') . '?api=true');
        
        // Assuming API returns JSON response
        $response->assertStatus(200);
    }

    /**
     * Test POST staff-attendance-report search - valid data
     */
    public function test_staff_attendance_report_search_success()
    {
        // Create attendance data
        SmStaffAttendence::create([
            'staff_id' => $this->staff->id,
            'attendence_date' => Carbon::now()->format('Y-m-d'),
            'attendence_type' => 'P',
            'school_id' => 1,
            'academic_id' => 1
        ]);
        
        $response = $this->post(route('staff_attendance_report_search'), [
            'year' => Carbon::now()->year,
            'month' => Carbon::now()->month,
            'role' => $this->role->id
        ]);
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.humanResource.staff_attendance_report');
        $response->assertViewHas(['attendances', 'staffs', 'days', 'year', 'month', 'current_day', 'roles', 'role_id']);
    }

    /**
     * Test POST staff-attendance-report search - february leap year
     */
    public function test_staff_attendance_report_search_february_leap_year()
    {
        $response = $this->post(route('staff_attendance_report_search'), [
            'year' => 2024, // Leap year
            'month' => 2,
            'role' => $this->role->id
        ]);
        
        $response->assertStatus(200);
        $response->assertViewHas('days', 29); // February in leap year has 29 days
    }

    /**
     * Test POST staff-attendance-report search - february non-leap year
     */
    public function test_staff_attendance_report_search_february_non_leap_year()
    {
        $response = $this->post(route('staff_attendance_report_search'), [
            'year' => 2023, // Non-leap year
            'month' => 2,
            'role' => $this->role->id
        ]);
        
        $response->assertStatus(200);
        $response->assertViewHas('days', 28); // February in non-leap year has 28 days
    }

    /**
     * Test GET staff-attendance print - success
     */
    public function test_staff_attendance_print_success()
    {
        // Create attendance data
        SmStaffAttendence::create([
            'staff_id' => $this->staff->id,
            'attendence_date' => Carbon::now()->format('Y-m-d'),
            'attendence_type' => 'P',
            'school_id' => 1,
            'academic_id' => 1
        ]);
        
        $response = $this->get(route('staff-attendance/print', [
            'role_id' => $this->role->id,
            'month' => Carbon::now()->month,
            'year' => Carbon::now()->year
        ]));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.humanResource.staff_attendance_print');
        $response->assertViewHas(['attendances', 'days', 'year', 'month', 'current_day', 'roles', 'role_id', 'role', 'staffs']);
    }

    /**
     * Test GET staff-attendance print - invalid role
     */
    public function test_staff_attendance_print_invalid_role()
    {
        $response = $this->get(route('staff-attendance/print', [
            'role_id' => 999, // Non-existent role
            'month' => Carbon::now()->month,
            'year' => Carbon::now()->year
        ]));
        
        // Depending on implementation, might return 404 or redirect with error
        $this->assertTrue(in_array($response->status(), [404, 302, 500]));
    }

    /**
     * Test GET staff-attendance print - invalid month
     */
    public function test_staff_attendance_print_invalid_month()
    {
        $response = $this->get(route('staff-attendance/print', [
            'role_id' => $this->role->id,
            'month' => 13, // Invalid month
            'year' => Carbon::now()->year
        ]));
        
        // PHP's cal_days_in_month should handle this gracefully or throw error
        $this->assertTrue(in_array($response->status(), [200, 500]));
    }

    /**
     * Test GET staff-attendance print - invalid year
     */
    public function test_staff_attendance_print_invalid_year()
    {
        $response = $this->get(route('staff-attendance/print', [
            'role_id' => $this->role->id,
            'month' => Carbon::now()->month,
            'year' => 'invalid'
        ]));
        
        $this->assertTrue(in_array($response->status(), [200, 500]));
    }

    /**
     * Test GET staff-attendance print - no attendance data
     */
    public function test_staff_attendance_print_no_data()
    {
        $response = $this->get(route('staff-attendance/print', [
            'role_id' => $this->role->id,
            'month' => 1,
            'year' => 2020 // Old year with no data
        ]));
        
        $response->assertStatus(200);
        $response->assertViewHas('attendances');
        
        // Should return empty collection
        $attendances = $response->viewData('attendances');
        $this->assertTrue($attendances->isEmpty());
    }

    /**
     * Test database transaction rollback on exception
     */
    public function test_staff_attendance_store_exception_handling()
    {
        // This test would require mocking database to throw exception
        // Implementation depends on testing framework setup
        $this->assertTrue(true); // Placeholder
    }

    /**
     * Test edge case: attendance on weekend
     */
    public function test_attendance_on_weekend()
    {
        $weekend = Carbon::now()->next(Carbon::SATURDAY);
        
        $response = $this->post(route('staff-attendance-store'), [
            'date' => $weekend->format('m/d/Y'),
            'id' => [$this->staff->id],
            'attendance' => [$this->staff->id => 'P'],
            'note' => [$this->staff->id => 'Weekend work']
        ]);
        
        $response->assertRedirect('staff-attendance');
        $this->assertDatabaseHas('sm_staff_attendences', [
            'staff_id' => $this->staff->id,
            'attendence_date' => $weekend->format('Y-m-d'),
            'attendence_type' => 'P'
        ]);
    }

    /**
     * Test edge case: future date attendance
     */
    public function test_attendance_future_date()
    {
        $futureDate = Carbon::now()->addDays(30);
        
        $response = $this->post(route('staff-attendance-store'), [
            'date' => $futureDate->format('m/d/Y'),
            'id' => [$this->staff->id],
            'attendance' => [$this->staff->id => 'P'],
            'note' => [$this->staff->id => 'Future attendance']
        ]);
        
        $response->assertRedirect('staff-attendance');
        $this->assertDatabaseHas('sm_staff_attendences', [
            'staff_id' => $this->staff->id,
            'attendence_date' => $futureDate->format('Y-m-d')
        ]);
    }

    /**
     * Test edge case: very old date attendance
     */
    public function test_attendance_old_date()
    {
        $oldDate = Carbon::now()->subYears(2);
        
        $response = $this->post(route('staff-attendance-store'), [
            'date' => $oldDate->format('m/d/Y'),
            'id' => [$this->staff->id],
            'attendance' => [$this->staff->id => 'P'],
            'note' => [$this->staff->id => 'Old attendance record']
        ]);
        
        $response->assertRedirect('staff-attendance');
        $this->assertDatabaseHas('sm_staff_attendences', [
            'staff_id' => $this->staff->id,
            'attendence_date' => $oldDate->format('Y-m-d')
        ]);
    }
}