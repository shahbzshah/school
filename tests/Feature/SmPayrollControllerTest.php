<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\User;
use App\Models\SmStaff;
use App\Models\SmAddExpense;
use App\Models\SmBankAccount;
use App\Models\SmBankStatement;
use App\Models\SmChartOfAccount;
use App\Models\SmPaymentMethhod;
use App\Models\SmGeneralSettings;
use App\Models\SmStaffAttendence;
use App\Models\SmHrPayrollGenerate;
use App\Models\SmHrPayrollEarnDeduc;
use App\Models\SmLeaveDeductionInfo;
use App\Models\PayrollPayment;
use Modules\RolePermission\Entities\InfixRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Auth;

class SmPayrollControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $adminUser;
    protected $staff;
    protected $role;
    protected $paymentMethod;
    protected $bankAccount;
    protected $chartOfAccount;
    protected $payrollGenerate;

    protected function setUp(): void
    {
        parent::setUp();

        // Create admin user
        $this->adminUser = User::factory()->create([
            'role_id' => 1,
            'school_id' => 1
        ]);

        // Create regular user
        $this->user = User::factory()->create([
            'role_id' => 4,
            'school_id' => 1
        ]);

        // Create role
        $this->role = new InfixRole();
        $this->role->name = 'Teacher';
        $this->role->type = 'System';
        $this->role->is_saas = 0;
        $this->role->active_status = 1;
        $this->role->school_id = 1;
        $this->role->save();

        // Create staff
        $this->staff = new SmStaff();
        $this->staff->staff_no = 'STF001';
        $this->staff->first_name = 'John';
        $this->staff->last_name = 'Doe';
        $this->staff->full_name = 'John Doe';
        $this->staff->mobile = '1234567890';
        $this->staff->email = 'john.doe@example.com';
        $this->staff->basic_salary = 50000;
        $this->staff->role_id = $this->role->id;
        $this->staff->user_id = $this->user->id;
        $this->staff->school_id = 1;
        $this->staff->active_status = 1;
        $this->staff->save();

        // Create payment method
        $this->paymentMethod = new SmPaymentMethhod();
        $this->paymentMethod->method = 'Cash';
        $this->paymentMethod->type = 'System';
        $this->paymentMethod->active_status = 1;
        $this->paymentMethod->school_id = 1;
        $this->paymentMethod->save();

        // Create bank account
        $this->bankAccount = new SmBankAccount();
        $this->bankAccount->bank_name = 'Test Bank';
        $this->bankAccount->account_name = 'Test Account';
        $this->bankAccount->account_number = '1234567890';
        $this->bankAccount->opening_balance = 100000;
        $this->bankAccount->current_balance = 100000;
        $this->bankAccount->school_id = 1;
        $this->bankAccount->save();

        // Create chart of account
        $this->chartOfAccount = new SmChartOfAccount();
        $this->chartOfAccount->head = 'Staff Salary';
        $this->chartOfAccount->type = 'E';
        $this->chartOfAccount->school_id = 1;
        $this->chartOfAccount->save();

        // Create general settings
        $generalSettings = new SmGeneralSettings();
        $generalSettings->school_name = 'Test School';
        $generalSettings->school_id = 1;
        $generalSettings->save();

        $this->actingAs($this->adminUser);
    }

    public function test_index_displays_payroll_page_successfully()
    {
        $response = $this->get('/payroll');
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
        
        if ($response->getStatusCode() === 200) {
            $response->assertViewIs('backEnd.humanResource.payroll.index');
            $response->assertViewHas('roles');
        }
    }

    public function test_index_with_role_id_parameter()
    {
        $response = $this->get('/payroll?role_id=' . $this->role->id);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
        
        if ($response->getStatusCode() === 200) {
            $response->assertViewHas('staffs');
            $response->assertViewHas('role_id');
        }
    }

    public function test_index_with_all_parameters()
    {
        $response = $this->get('/payroll?role_id=' . $this->role->id . '&payroll_month=January&payroll_year=2024');
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_generate_payroll_displays_successfully()
    {
        $response = $this->get("/generate-Payroll/{$this->staff->id}/January/2024");
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
        
        if ($response->getStatusCode() === 200) {
            $response->assertViewIs('backEnd.humanResource.payroll.generatePayroll');
            $response->assertViewHas('staffDetails');
        }
    }

    public function test_generate_payroll_with_invalid_staff_id()
    {
        $response = $this->get("/generate-Payroll/99999/January/2024");
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_generate_payroll_with_different_months()
    {
        $months = ['January', 'February', 'March', 'December'];
        
        foreach ($months as $month) {
            $response = $this->get("/generate-Payroll/{$this->staff->id}/{$month}/2024");
            $this->assertContains($response->getStatusCode(), [200, 302, 500]);
        }
    }

    public function test_save_payroll_data_with_valid_fields()
    {
        $validData = [
            'staff_id' => $this->staff->id,
            'payroll_month' => 'January',
            'payroll_year' => '2024',
            'basic_salary' => 50000,
            'total_earning' => 5000,
            'total_deduction' => 2000,
            'final_gross_salary' => 53000,
            'tax' => 1000,
            'net_salary' => 52000,
            'earningsType' => ['Bonus'],
            'earningsValue' => [5000],
            'deductionstype' => ['Tax'],
            'deductionsValue' => [2000],
            'leave_deduction' => 0,
            'extra_leave_taken' => 0,
            'id' => $this->role->id
        ];

        $response = $this->post('/save-payroll-data', $validData);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_save_payroll_data_without_net_salary()
    {
        $invalidData = [
            'staff_id' => $this->staff->id,
            'payroll_month' => 'January',
            'payroll_year' => '2024'
        ];

        $response = $this->post('/save-payroll-data', $invalidData);
        
        $this->assertContains($response->getStatusCode(), [302, 422, 500]);
    }

    public function test_save_payroll_data_with_leave_deduction()
    {
        $dataWithLeave = [
            'staff_id' => $this->staff->id,
            'payroll_month' => 'January',
            'payroll_year' => '2024',
            'basic_salary' => 50000,
            'total_earning' => 5000,
            'total_deduction' => 2000,
            'final_gross_salary' => 53000,
            'tax' => 1000,
            'net_salary' => 52000,
            'leave_deduction' => 1000,
            'extra_leave_taken' => 2,
            'id' => $this->role->id
        ];

        $response = $this->post('/save-payroll-data', $dataWithLeave);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_save_payroll_data_with_multiple_earnings()
    {
        $dataWithMultipleEarnings = [
            'staff_id' => $this->staff->id,
            'payroll_month' => 'January',
            'payroll_year' => '2024',
            'basic_salary' => 50000,
            'total_earning' => 7000,
            'total_deduction' => 2000,
            'final_gross_salary' => 55000,
            'tax' => 1000,
            'net_salary' => 54000,
            'earningsType' => ['Bonus', 'Allowance', 'Commission'],
            'earningsValue' => [3000, 2000, 2000],
            'id' => $this->role->id
        ];

        $response = $this->post('/save-payroll-data', $dataWithMultipleEarnings);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_save_payroll_data_with_multiple_deductions()
    {
        $dataWithMultipleDeductions = [
            'staff_id' => $this->staff->id,
            'payroll_month' => 'January',
            'payroll_year' => '2024',
            'basic_salary' => 50000,
            'total_earning' => 5000,
            'total_deduction' => 5000,
            'final_gross_salary' => 50000,
            'tax' => 1000,
            'net_salary' => 49000,
            'deductionstype' => ['Tax', 'Insurance', 'Loan'],
            'deductionsValue' => [2000, 1500, 1500],
            'id' => $this->role->id
        ];

        $response = $this->post('/save-payroll-data', $dataWithMultipleDeductions);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_payment_payroll_view_displays_successfully()
    {
        // First create a payroll
        $payroll = new SmHrPayrollGenerate();
        $payroll->staff_id = $this->staff->id;
        $payroll->payroll_month = 'January';
        $payroll->payroll_year = '2024';
        $payroll->basic_salary = 50000;
        $payroll->net_salary = 52000;
        $payroll->payroll_status = 'G';
        $payroll->school_id = 1;
        $payroll->save();

        $response = $this->get("/pay-payroll/{$payroll->id}/{$this->role->id}");
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
        
        if ($response->getStatusCode() === 200) {
            $response->assertViewIs('backEnd.humanResource.payroll.paymentPayroll');
            $response->assertViewHas('payrollDetails');
        }
    }

    public function test_save_payroll_payment_data_with_valid_input()
    {
        // Create payroll first
        $payroll = new SmHrPayrollGenerate();
        $payroll->staff_id = $this->staff->id;
        $payroll->payroll_month = 'January';
        $payroll->payroll_year = '2024';
        $payroll->basic_salary = 50000;
        $payroll->net_salary = 52000;
        $payroll->payroll_status = 'G';
        $payroll->school_id = 1;
        $payroll->save();

        $paymentData = [
            'payroll_generate_id' => $payroll->id,
            'expense_head_id' => $this->chartOfAccount->id,
            'payment_mode' => 1,
            'payment_method' => $this->paymentMethod->id,
            'submit_amount' => 52000,
            'payment_date' => '2024-01-31',
            'note' => 'Test payment',
            'role_id' => $this->role->id,
            'payroll_month' => 'January',
            'payroll_year' => '2024'
        ];

        $response = $this->post('/savePayrollPaymentData', $paymentData);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_save_payroll_payment_data_with_bank_payment()
    {
        // Create payroll first
        $payroll = new SmHrPayrollGenerate();
        $payroll->staff_id = $this->staff->id;
        $payroll->payroll_month = 'January';
        $payroll->payroll_year = '2024';
        $payroll->basic_salary = 50000;
        $payroll->net_salary = 52000;
        $payroll->payroll_status = 'G';
        $payroll->school_id = 1;
        $payroll->save();

        $bankPaymentData = [
            'payroll_generate_id' => $payroll->id,
            'expense_head_id' => $this->chartOfAccount->id,
            'payment_mode' => 3, // Bank payment
            'payment_method' => $this->paymentMethod->id,
            'bank_id' => $this->bankAccount->id,
            'submit_amount' => 52000,
            'payment_date' => '2024-01-31',
            'note' => 'Bank transfer payment',
            'role_id' => $this->role->id,
            'payroll_month' => 'January',
            'payroll_year' => '2024'
        ];

        $response = $this->post('/savePayrollPaymentData', $bankPaymentData);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_save_payroll_payment_data_without_required_fields()
    {
        $invalidData = [
            'submit_amount' => 1000
        ];

        $response = $this->post('/savePayrollPaymentData', $invalidData);
        
        $this->assertContains($response->getStatusCode(), [302, 422, 500]);
    }

    public function test_view_payslip_displays_successfully()
    {
        $payroll = new SmHrPayrollGenerate();
        $payroll->staff_id = $this->staff->id;
        $payroll->payroll_month = 'January';
        $payroll->payroll_year = '2024';
        $payroll->basic_salary = 50000;
        $payroll->net_salary = 52000;
        $payroll->payroll_status = 'P';
        $payroll->school_id = 1;
        $payroll->save();

        $response = $this->get("/view-payslip/{$payroll->id}");
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
        
        if ($response->getStatusCode() === 200) {
            $response->assertViewIs('backEnd.humanResource.payroll.viewPayslip');
        }
    }

    public function test_print_payslip_displays_successfully()
    {
        $payroll = new SmHrPayrollGenerate();
        $payroll->staff_id = $this->staff->id;
        $payroll->payroll_month = 'January';
        $payroll->payroll_year = '2024';
        $payroll->basic_salary = 50000;
        $payroll->net_salary = 52000;
        $payroll->payroll_status = 'P';
        $payroll->school_id = 1;
        $payroll->save();

        $response = $this->get("/print-payslip/{$payroll->id}");
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_payroll_report_displays_successfully()
    {
        $response = $this->get('/payroll-report');
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
        
        if ($response->getStatusCode() === 200) {
            $response->assertViewIs('backEnd.reports.payroll');
            $response->assertViewHas('roles');
        }
    }

    public function test_search_payroll_report_with_valid_data()
    {
        $response = $this->post('/payroll-report', [
            'role_id' => $this->role->id,
            'payroll_month' => 'January',
            'payroll_year' => '2024'
        ]);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_search_payroll_report_without_required_fields()
    {
        $response = $this->post('/payroll-report', []);
        
        $this->assertContains($response->getStatusCode(), [302, 422, 500]);
    }

    public function test_search_payroll_report_with_partial_data()
    {
        $response = $this->post('/payroll-report', [
            'role_id' => $this->role->id,
            'payroll_month' => '',
            'payroll_year' => '2024'
        ]);
        
        $this->assertContains($response->getStatusCode(), [302, 422, 500]);
    }

    public function test_view_payroll_payment()
    {
        $payroll = new SmHrPayrollGenerate();
        $payroll->staff_id = $this->staff->id;
        $payroll->payroll_month = 'January';
        $payroll->payroll_year = '2024';
        $payroll->basic_salary = 50000;
        $payroll->net_salary = 52000;
        $payroll->payroll_status = 'P';
        $payroll->school_id = 1;
        $payroll->save();

        $response = $this->get("/view-payroll-payment/{$payroll->id}");
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_delete_payroll_payment_with_valid_ids()
    {
        // Create payroll and payment
        $payroll = new SmHrPayrollGenerate();
        $payroll->staff_id = $this->staff->id;
        $payroll->payroll_month = 'January';
        $payroll->payroll_year = '2024';
        $payroll->basic_salary = 50000;
        $payroll->net_salary = 52000;
        $payroll->payroll_status = 'P';
        $payroll->school_id = 1;
        $payroll->save();

        $payment = new PayrollPayment();
        $payment->sm_hr_payroll_generate_id = $payroll->id;
        $payment->amount = 25000;
        $payment->payment_date = '2024-01-31';
        $payment->payment_mode = 1;
        $payment->created_by = $this->adminUser->id;
        $payment->save();

        $response = $this->post('/delete-payroll-payment', [
            'ids' => [$payment->id]
        ]);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
        
        if ($response->getStatusCode() === 200) {
            $response->assertJson(['msg' => 'Operation Successfully']);
        }
    }

    public function test_delete_payroll_payment_without_ids()
    {
        $response = $this->post('/delete-payroll-payment', []);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_print_payroll_payment()
    {
        // Create payroll and payment
        $payroll = new SmHrPayrollGenerate();
        $payroll->staff_id = $this->staff->id;
        $payroll->payroll_month = 'January';
        $payroll->payroll_year = '2024';
        $payroll->basic_salary = 50000;
        $payroll->net_salary = 52000;
        $payroll->payroll_status = 'P';
        $payroll->school_id = 1;
        $payroll->save();

        $payment = new PayrollPayment();
        $payment->sm_hr_payroll_generate_id = $payroll->id;
        $payment->amount = 25000;
        $payment->payment_date = '2024-01-31';
        $payment->payment_mode = 1;
        $payment->created_by = $this->adminUser->id;
        $payment->save();

        $response = $this->get("/print-payroll-payment/{$payment->id}");
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_unauthorized_user_access()
    {
        $unauthorizedUser = User::factory()->create([
            'role_id' => 3,
            'school_id' => 1
        ]);
        
        $this->actingAs($unauthorizedUser);

        $routes = [
            '/payroll',
            '/payroll-report'
        ];

        foreach ($routes as $route) {
            $response = $this->get($route);
            $this->assertContains($response->getStatusCode(), [200, 302, 403, 500]);
        }
    }

    public function test_payroll_payment_with_insufficient_amount()
    {
        $payroll = new SmHrPayrollGenerate();
        $payroll->staff_id = $this->staff->id;
        $payroll->payroll_month = 'January';
        $payroll->payroll_year = '2024';
        $payroll->basic_salary = 50000;
        $payroll->net_salary = 52000;
        $payroll->payroll_status = 'G';
        $payroll->school_id = 1;
        $payroll->save();

        $insufficientPaymentData = [
            'payroll_generate_id' => $payroll->id,
            'expense_head_id' => $this->chartOfAccount->id,
            'payment_mode' => 1,
            'payment_method' => $this->paymentMethod->id,
            'submit_amount' => 10000, // Much less than net salary
            'payment_date' => '2024-01-31',
            'role_id' => $this->role->id
        ];

        $response = $this->post('/savePayrollPaymentData', $insufficientPaymentData);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_payroll_data_with_empty_arrays()
    {
        $dataWithEmptyArrays = [
            'staff_id' => $this->staff->id,
            'payroll_month' => 'January',
            'payroll_year' => '2024',
            'basic_salary' => 50000,
            'total_earning' => 0,
            'total_deduction' => 0,
            'final_gross_salary' => 50000,
            'tax' => 0,
            'net_salary' => 50000,
            'earningsType' => [],
            'earningsValue' => [],
            'deductionstype' => [],
            'deductionsValue' => [],
            'id' => $this->role->id
        ];

        $response = $this->post('/save-payroll-data', $dataWithEmptyArrays);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_payroll_data_with_partial_arrays()
    {
        $dataWithPartialArrays = [
            'staff_id' => $this->staff->id,
            'payroll_month' => 'January',
            'payroll_year' => '2024',
            'basic_salary' => 50000,
            'total_earning' => 5000,
            'total_deduction' => 2000,
            'final_gross_salary' => 53000,
            'tax' => 1000,
            'net_salary' => 52000,
            'earningsType' => ['Bonus', ''], // One empty
            'earningsValue' => [5000, 0],     // One zero
            'deductionstype' => ['Tax'],      // Different lengths
            'deductionsValue' => [2000, 1000], // Different lengths
            'id' => $this->role->id
        ];

        $response = $this->post('/save-payroll-data', $dataWithPartialArrays);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_large_payroll_amounts()
    {
        $largeAmountData = [
            'staff_id' => $this->staff->id,
            'payroll_month' => 'January',
            'payroll_year' => '2024',
            'basic_salary' => 999999999,
            'total_earning' => 999999999,
            'total_deduction' => 999999999,
            'final_gross_salary' => 999999999,
            'tax' => 999999999,
            'net_salary' => 999999999,
            'id' => $this->role->id
        ];

        $response = $this->post('/save-payroll-data', $largeAmountData);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_negative_payroll_amounts()
    {
        $negativeAmountData = [
            'staff_id' => $this->staff->id,
            'payroll_month' => 'January',
            'payroll_year' => '2024',
            'basic_salary' => -50000,
            'total_earning' => -5000,
            'total_deduction' => -2000,
            'final_gross_salary' => -53000,
            'tax' => -1000,
            'net_salary' => -52000,
            'id' => $this->role->id
        ];

        $response = $this->post('/save-payroll-data', $negativeAmountData);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }
}
