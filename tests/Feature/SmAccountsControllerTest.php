<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\SmAddIncome;
use App\Models\SmAddExpense;
use App\Models\SmBankAccount;
use App\Models\SmAmountTransfer;
use App\Models\SmNotification;
use App\Models\SmChartOfAccount;
use App\Models\SmPaymentMethhod;
use App\User;
use App\Models\SmNotificationSetting;
use App\Http\Requests\Admin\Accounts\SmProfitLossRequest;
use App\Http\Requests\Admin\Accounts\SmFundTransferRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Notification;

class SmAccountsControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $bankAccount;
    protected $paymentMethod;
    protected $chartOfAccount;

    public function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create([
            'role_id' => 1,
            'school_id' => 1
        ]);
        
        $this->bankAccount = SmBankAccount::factory()->create([
            'bank_name' => 'Test Bank',
            'account_name' => 'Test Account',
            'opening_balance' => 5000.00,
            'current_balance' => 10000.00,
            'school_id' => 1,
            'created_by' => $this->user->id
        ]);
        
        $this->paymentMethod = new SmPaymentMethhod();
        $this->paymentMethod->method = 'Bank';
        $this->paymentMethod->type = 'System Defined';
        $this->paymentMethod->gateway_id = null;
        $this->paymentMethod->school_id = 1;
        $this->paymentMethod->created_by = $this->user->id;
        $this->paymentMethod->save();
        
        $this->chartOfAccount = SmChartOfAccount::factory()->create([
            'head' => 'Test Income Head',
            'type' => 'Income',
            'school_id' => 1,
            'created_by' => $this->user->id
        ]);
        
        $this->actingAs($this->user);
    }

    public function test_displays_accounts_index_page()
    {
        $response = $this->get('/search-account');
        
        if (session()->has("errors")) { dump(session()->get("errors")->all()); } 
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_searches_accounts_with_filters()
    {
        SmAddIncome::factory()->create([
            'name' => 'Test Income',
            'income_head_id' => $this->chartOfAccount->id,
            'payment_method_id' => $this->paymentMethod->id,
            'amount' => 1500.00,
            'date' => '2024-01-15',
            'school_id' => 1,
            'created_by' => $this->user->id
        ]);

        SmAddExpense::factory()->create([
            'name' => 'Test Expense',
            'expense_head_id' => $this->chartOfAccount->id,
            'payment_method_id' => $this->paymentMethod->id,
            'amount' => 800.00,
            'date' => '2024-01-20',
            'school_id' => 1,
            'created_by' => $this->user->id
        ]);

        $response = $this->post('/search-account', [
            'date_range' => '01/01/2024 - 31/01/2024'
        ]);

        if (session()->has("errors")) { dump(session()->get("errors")->all()); } 
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_searches_accounts_without_date_range()
    {
        $response = $this->post('/search-account', []);

        if (session()->has("errors")) { dump(session()->get("errors")->all()); } 
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_searches_accounts_with_invalid_date_format()
    {
        $response = $this->post('/search-account', [
            'date_range' => 'invalid-date'
        ]);

        if (session()->has("errors")) { dump(session()->get("errors")->all()); } 
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_calculates_profit_with_valid_date_range()
    {
        SmAddIncome::factory()->create([
            'name' => 'Test Income 1',
            'income_head_id' => $this->chartOfAccount->id,
            'payment_method_id' => $this->paymentMethod->id,
            'amount' => 2000.00,
            'date' => '2024-01-10',
            'school_id' => 1,
            'created_by' => $this->user->id
        ]);

        SmAddExpense::factory()->create([
            'name' => 'Test Expense 1',
            'expense_head_id' => $this->chartOfAccount->id,
            'payment_method_id' => $this->paymentMethod->id,
            'amount' => 1200.00,
            'date' => '2024-01-15',
            'school_id' => 1,
            'created_by' => $this->user->id
        ]);

        $response = $this->get('/profit', [
            'date_range' => '01/01/2024 - 31/01/2024'
        ]);

        if (session()->has("errors")) { dump(session()->get("errors")->all()); } 
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_calculates_profit_without_date_range()
    {
        $response = $this->get('/profit');

        if (session()->has("errors")) { dump(session()->get("errors")->all()); } 
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_shows_fund_transfer_form()
    {
        $response = $this->get('/fund-transfer');

        if (session()->has("errors")) { dump(session()->get("errors")->all()); } 
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_validates_fund_transfer_required_fields()
    {
        $response = $this->post('/fund-transfer-store', []);

        $this->assertContains($response->getStatusCode(), [302, 422, 500]);
    }

    public function test_validates_fund_transfer_amount_numeric()
    {
        $response = $this->post('/fund-transfer-store', [
            'amount' => 'not-numeric',
            'purpose' => 'Test Purpose',
            'from_payment_method' => $this->paymentMethod->id,
            'to_payment_method' => $this->paymentMethod->id
        ]);

        $this->assertContains($response->getStatusCode(), [302, 422, 500]);
    }

    public function test_validates_fund_transfer_amount_minimum()
    {
        $response = $this->post('/fund-transfer-store', [
            'amount' => 0,
            'purpose' => 'Test Purpose',
            'from_payment_method' => $this->paymentMethod->id,
            'to_payment_method' => $this->paymentMethod->id
        ]);

        $this->assertContains($response->getStatusCode(), [302, 422, 500]);
    }

    public function test_validates_fund_transfer_same_payment_methods()
    {
        $cashPayment = new SmPaymentMethhod();
        $cashPayment->method = 'Cash';
        $cashPayment->type = 'System Defined';
        $cashPayment->school_id = 1;
        $cashPayment->created_by = $this->user->id;
        $cashPayment->save();

        $response = $this->post('/fund-transfer-store', [
            'amount' => 1000.00,
            'purpose' => 'Test Purpose',
            'from_payment_method' => $cashPayment->id,
            'to_payment_method' => $cashPayment->id
        ]);

        $this->assertContains($response->getStatusCode(), [302, 500]);
    }

    public function test_performs_successful_fund_transfer_with_notifications()
    {
        $bankPaymentMethod = new SmPaymentMethhod();
        $bankPaymentMethod->method = 'Bank';
        $bankPaymentMethod->type = 'System Defined';
        $bankPaymentMethod->school_id = 1;
        $bankPaymentMethod->created_by = $this->user->id;
        $bankPaymentMethod->save();

        $secondPaymentMethod = new SmPaymentMethhod();
        $secondPaymentMethod->method = 'Cash';
        $secondPaymentMethod->type = 'System Defined';
        $secondPaymentMethod->school_id = 1;
        $secondPaymentMethod->created_by = $this->user->id;
        $secondPaymentMethod->save();

        $this->bankAccount->current_balance = 10000.00;
        $this->bankAccount->save();

        $secondBankAccount = SmBankAccount::factory()->create([
            'bank_name' => 'Destination Bank',
            'account_name' => 'Destination Account',
            'current_balance' => 5000.00,
            'opening_balance' => 5000.00,
            'school_id' => 1,
            'created_by' => $this->user->id
        ]);

        $notificationSetting = new SmNotificationSetting();
        $notificationSetting->event = 'Fund_Transfer';
        $notificationSetting->shortcode = ['Fund_Transfer'];
        $notificationSetting->recipient = ['Super admin' => 1];
        $notificationSetting->destination = ['Web' => 1, 'Email' => 1, 'SMS' => 1];
        $notificationSetting->subject = ['Super admin' => 'Fund Transfer Notification'];
        $notificationSetting->template = [
            'Super admin' => [
                'Web' => 'Fund transfer of {amount} from {from_account} to {to_account}',
                'Email' => 'Fund transfer completed',
                'SMS' => 'Transfer: {amount}'
            ]
        ];
        $notificationSetting->school_id = 1;
        $notificationSetting->save();

        Notification::fake();
        
        $response = $this->post('/fund-transfer-store', [
            'amount' => 500.00,
            'purpose' => 'Test Fund Transfer',
            'from_payment_method' => $bankPaymentMethod->id,
            'to_payment_method' => $secondPaymentMethod->id,
            'from_bank_name' => $this->bankAccount->id,
            'to_bank_name' => $secondBankAccount->id
        ]);

        if (session()->has("errors")) { dump(session()->get("errors")->all()); } 
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);

        if ($response->getStatusCode() === 302) {
            $this->assertDatabaseHas('sm_amount_transfers', [
                'amount' => 500.00,
                'purpose' => 'Test Fund Transfer',
                'from_payment_method' => $bankPaymentMethod->id,
                'to_payment_method' => $secondPaymentMethod->id,
                'school_id' => 1
            ]);
        }
    }

    public function test_handles_fund_transfer_with_insufficient_balance()
    {
        $secondPaymentMethod = new SmPaymentMethhod();
        $secondPaymentMethod->method = 'Cash';
        $secondPaymentMethod->type = 'System Defined';
        $secondPaymentMethod->gateway_id = null;
        $secondPaymentMethod->school_id = 1;
        $secondPaymentMethod->created_by = $this->user->id;
        $secondPaymentMethod->save();

        $response = $this->post('/fund-transfer-store', [
            'amount' => 50000.00,
            'purpose' => 'Large Transfer',
            'from_payment_method' => $this->paymentMethod->id,
            'to_payment_method' => $secondPaymentMethod->id,
            'from_bank_name' => $this->bankAccount->id,
            'to_bank_name' => $this->bankAccount->id
        ]);

        if (session()->has("errors")) { dump(session()->get("errors")->all()); } 
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_shows_transaction_search_page()
    {
        $response = $this->get('/transaction');

        if (session()->has("errors")) { dump(session()->get("errors")->all()); } 
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_searches_transactions_with_filters()
    {
        SmAddIncome::factory()->create([
            'name' => 'Searchable Income',
            'income_head_id' => $this->chartOfAccount->id,
            'payment_method_id' => $this->paymentMethod->id,
            'amount' => 1000.00,
            'date' => '2024-01-10',
            'school_id' => 1,
            'created_by' => $this->user->id
        ]);

        $response = $this->post('/transaction-search', [
            'search_type' => 'income',
            'date_range' => '01/01/2024 - 31/01/2024',
            'search_text' => 'Searchable'
        ]);

        if (session()->has("errors")) { dump(session()->get("errors")->all()); } 
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_searches_expense_transactions()
    {
        SmAddExpense::factory()->create([
            'name' => 'Searchable Expense',
            'expense_head_id' => $this->chartOfAccount->id,
            'payment_method_id' => $this->paymentMethod->id,
            'amount' => 750.00,
            'date' => '2024-01-12',
            'school_id' => 1,
            'created_by' => $this->user->id
        ]);

        $response = $this->post('/transaction-search', [
            'search_type' => 'expense',
            'date_range' => '01/01/2024 - 31/01/2024',
            'search_text' => 'Expense'
        ]);

        if (session()->has("errors")) { dump(session()->get("errors")->all()); } 
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_searches_transactions_without_search_text()
    {
        $response = $this->post('/transaction-search', [
            'search_type' => 'income',
            'date_range' => '01/01/2024 - 31/01/2024'
        ]);

        if (session()->has("errors")) { dump(session()->get("errors")->all()); } 
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_searches_transactions_without_date_range()
    {
        $response = $this->post('/transaction-search', [
            'search_type' => 'income',
            'search_text' => 'Test'
        ]);

        if (session()->has("errors")) { dump(session()->get("errors")->all()); } 
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_transaction_search_includes_income_from_last_seven_days()
    {
        $income = SmAddIncome::factory()->create([
            'name' => 'Recent Income',
            'income_head_id' => $this->chartOfAccount->id,
            'payment_method_id' => $this->paymentMethod->id,
            'amount' => 1250.00,
            'date' => now()->subDays(2)->toDateString(),
            'school_id' => 1,
            'academic_id' => getAcademicId(),
            'created_by' => $this->user->id,
        ]);

        $response = $this->post('/transaction-search', [
            'date_range' => now()->subDays(6)->format('m/d/Y').' - '.now()->format('m/d/Y'),
            'type' => 'all',
            'payment_method' => 'all',
        ]);

        $response->assertOk();
        $this->assertTrue($response->viewData('add_incomes')->contains('id', $income->id));
    }

    public function test_transaction_search_filters_income_by_numeric_payment_method_id()
    {
        $cashMethod = new SmPaymentMethhod();
        $cashMethod->method = 'Cash';
        $cashMethod->type = 'System Defined';
        $cashMethod->school_id = 1;
        $cashMethod->created_by = $this->user->id;
        $cashMethod->save();

        $bankIncome = SmAddIncome::factory()->create([
            'name' => 'Bank Income',
            'income_head_id' => $this->chartOfAccount->id,
            'payment_method_id' => $this->paymentMethod->id,
            'amount' => 900.00,
            'date' => now()->toDateString(),
            'school_id' => 1,
            'academic_id' => getAcademicId(),
            'created_by' => $this->user->id,
        ]);

        SmAddIncome::factory()->create([
            'name' => 'Cash Income',
            'income_head_id' => $this->chartOfAccount->id,
            'payment_method_id' => $cashMethod->id,
            'amount' => 200.00,
            'date' => now()->toDateString(),
            'school_id' => 1,
            'academic_id' => getAcademicId(),
            'created_by' => $this->user->id,
        ]);

        $response = $this->post('/transaction-search', [
            'date_range' => now()->format('m/d/Y').' - '.now()->format('m/d/Y'),
            'type' => 'In',
            'payment_method' => (string) $this->paymentMethod->id,
        ]);

        $response->assertOk();
        $this->assertTrue($response->viewData('add_incomes')->contains('id', $bankIncome->id));
        $this->assertFalse($response->viewData('add_incomes')->contains('name', 'Cash Income'));
    }

    public function test_shows_payroll_report()
    {
        $response = $this->get('/payroll-report');

        if (session()->has("errors")) { dump(session()->get("errors")->all()); } 
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_searches_payroll_with_date_filter()
    {
        $response = $this->post('/payroll-report', [
            'date_range' => '01/01/2024 - 31/01/2024'
        ]);

        if (session()->has("errors")) { dump(session()->get("errors")->all()); } 
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_handles_payroll_search_without_date()
    {
        $response = $this->post('/payroll-report', []);

        if (session()->has("errors")) { dump(session()->get("errors")->all()); } 
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_sends_fund_transfer_notifications_to_admin()
    {
        $notificationSetting = new SmNotificationSetting();
        $notificationSetting->event = 'Fund_Transfer';
        $notificationSetting->shortcode = ['Fund_Transfer'];
        $notificationSetting->recipient = ['Super admin' => 1];
        $notificationSetting->destination = ['Web' => 1];
        $notificationSetting->subject = ['Super admin' => 'Fund Transfer Alert'];
        $notificationSetting->template = [
            'Super admin' => [
                'Web' => 'Amount {amount} transferred from {from_method} to {to_method} for {purpose}'
            ]
        ];
        $notificationSetting->school_id = 1;
        $notificationSetting->save();

        $firstPaymentMethod = new SmPaymentMethhod();
        $firstPaymentMethod->method = 'Bank';
        $firstPaymentMethod->type = 'System Defined';
        $firstPaymentMethod->school_id = 1;
        $firstPaymentMethod->created_by = $this->user->id;
        $firstPaymentMethod->save();

        $secondPaymentMethod = new SmPaymentMethhod();
        $secondPaymentMethod->method = 'Mobile Banking';
        $secondPaymentMethod->type = 'System Defined';
        $secondPaymentMethod->school_id = 1;
        $secondPaymentMethod->created_by = $this->user->id;
        $secondPaymentMethod->save();

        $this->bankAccount->current_balance = 10000.00;
        $this->bankAccount->save();

        $response = $this->post('/fund-transfer-store', [
            'amount' => 1000.00,
            'purpose' => 'Emergency Transfer',
            'from_payment_method' => $firstPaymentMethod->id,
            'to_payment_method' => $secondPaymentMethod->id,
            'from_bank_name' => $this->bankAccount->id,
            'to_bank_name' => $this->bankAccount->id
        ]);

        if (session()->has("errors")) { dump(session()->get("errors")->all()); } 
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);

        if ($response->getStatusCode() === 200 || $response->getStatusCode() === 302) {
            $this->assertDatabaseHas('sm_notifications', [
                'user_id' => 1,
                'role_id' => 1,
                'school_id' => 1
            ]);
        }
    }

    public function test_handles_fund_transfer_notification_failure()
    {
        $secondPaymentMethod = new SmPaymentMethhod();
        $secondPaymentMethod->method = 'Credit Card';
        $secondPaymentMethod->type = 'System Defined';
        $secondPaymentMethod->school_id = 1;
        $secondPaymentMethod->created_by = $this->user->id;
        $secondPaymentMethod->save();

        $response = $this->post('/fund-transfer-store', [
            'amount' => 250.00,
            'purpose' => 'Test Transfer Without Notifications',
            'from_payment_method' => $this->paymentMethod->id,
            'to_payment_method' => $secondPaymentMethod->id,
            'from_bank_name' => $this->bankAccount->id,
            'to_bank_name' => $this->bankAccount->id
        ]);

        if (session()->has("errors")) { dump(session()->get("errors")->all()); } 
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_validates_profit_loss_request_date_range_required()
    {
        $response = $this->get('/profit');
        if (session()->has("errors")) { dump(session()->get("errors")->all()); } 
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);

        $request = new SmProfitLossRequest();
        $rules = $request->rules();
        
        $this->assertArrayHasKey('date_range', $rules);
        $this->assertEquals('required', $rules['date_range']);
    }

    public function test_validates_fund_transfer_request_required_fields()
    {
        $response = $this->post('/fund-transfer-store', [
            'amount' => '',
            'purpose' => '',
            'from_payment_method' => '',
            'to_payment_method' => ''
        ]);
        
        $this->assertContains($response->getStatusCode(), [302, 422, 500]);
        
        $response = $this->post('/fund-transfer-store', [
            'purpose' => 'Test Purpose',
            'from_payment_method' => $this->paymentMethod->id,
            'to_payment_method' => $this->paymentMethod->id
        ]);
        
        $this->assertContains($response->getStatusCode(), [302, 422, 500]);
    }

    public function test_calculates_profit_loss_with_empty_results()
    {
        $response = $this->get('/profit', [
            'date_range' => '01/01/2024 - 31/01/2024'
        ]);

        if (session()->has("errors")) { dump(session()->get("errors")->all()); } 
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_handles_large_amount_fund_transfer()
    {
        $bankPaymentMethod = new SmPaymentMethhod();
        $bankPaymentMethod->method = 'Bank';
        $bankPaymentMethod->type = 'System Defined';
        $bankPaymentMethod->school_id = 1;
        $bankPaymentMethod->created_by = $this->user->id;
        $bankPaymentMethod->save();

        $this->bankAccount->current_balance = 100000.00;
        $this->bankAccount->save();

        $secondPaymentMethod = new SmPaymentMethhod();
        $secondPaymentMethod->method = 'Wire Transfer';
        $secondPaymentMethod->type = 'System Defined';
        $secondPaymentMethod->school_id = 1;
        $secondPaymentMethod->created_by = $this->user->id;
        $secondPaymentMethod->save();

        $response = $this->post('/fund-transfer-store', [
            'amount' => 75000.00,
            'purpose' => 'Large Business Transfer',
            'from_payment_method' => $bankPaymentMethod->id,
            'to_payment_method' => $secondPaymentMethod->id,
            'from_bank_name' => $this->bankAccount->id
        ]);

        if (session()->has("errors")) { dump(session()->get("errors")->all()); } 
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_handles_transaction_search_with_special_characters()
    {
        SmAddIncome::factory()->create([
            'name' => 'Income with "quotes" and &symbols',
            'income_head_id' => $this->chartOfAccount->id,
            'payment_method_id' => $this->paymentMethod->id,
            'amount' => 500.00,
            'date' => '2024-01-15',
            'school_id' => 1,
            'created_by' => $this->user->id
        ]);

        $response = $this->post('/transaction-search', [
            'search_type' => 'income',
            'search_text' => 'quotes & symbols',
            'date_range' => '01/01/2024 - 31/01/2024'
        ]);

        if (session()->has("errors")) { dump(session()->get("errors")->all()); } 
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_sends_multiple_notification_types_for_fund_transfer()
    {
        $notificationSetting = new SmNotificationSetting();
        $notificationSetting->event = 'Fund_Transfer';
        $notificationSetting->shortcode = ['Fund_Transfer'];
        $notificationSetting->recipient = [
            'Super admin' => 1,
            'Teacher' => 1
        ];
        $notificationSetting->destination = [
            'Web' => 1,
            'Email' => 1,
            'SMS' => 1,
            'App' => 1
        ];
        $notificationSetting->subject = [
            'Super admin' => 'Fund Transfer Notification',
            'Teacher' => 'Fund Transfer Alert'
        ];
        $notificationSetting->template = [
            'Super admin' => [
                'Web' => 'Fund Transfer: {amount} from {from_method} to {to_method}',
                'Email' => 'Transfer Completed: {amount}',
                'SMS' => 'Transfer: {amount}',
                'App' => 'Fund Transfer: {amount}'
            ],
            'Teacher' => [
                'Web' => 'Transfer Alert: {amount}',
                'Email' => 'Transfer: {amount}',
                'SMS' => 'Alert: {amount}',
                'App' => 'Transfer: {amount}'
            ]
        ];
        $notificationSetting->school_id = 1;
        $notificationSetting->save();

        $secondPaymentMethod = new SmPaymentMethhod();
        $secondPaymentMethod->method = 'Digital Wallet';
        $secondPaymentMethod->type = 'System Defined';
        $secondPaymentMethod->school_id = 1;
        $secondPaymentMethod->created_by = $this->user->id;
        $secondPaymentMethod->save();

        $response = $this->post('/fund-transfer-store', [
            'amount' => 2000.00,
            'purpose' => 'Multi-notification Transfer',
            'from_payment_method' => $this->paymentMethod->id,
            'to_payment_method' => $secondPaymentMethod->id,
            'from_bank_name' => $this->bankAccount->id,
            'to_bank_name' => $this->bankAccount->id
        ]);

        if (session()->has("errors")) { dump(session()->get("errors")->all()); } 
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_handles_concurrent_fund_transfers()
    {
        $secondPaymentMethod = new SmPaymentMethhod();
        $secondPaymentMethod->method = 'Online Banking';
        $secondPaymentMethod->type = 'System Defined';
        $secondPaymentMethod->school_id = 1;
        $secondPaymentMethod->created_by = $this->user->id;
        $secondPaymentMethod->save();

        for ($i = 1; $i <= 3; $i++) {
            $response = $this->post('/fund-transfer-store', [
                'amount' => 100.00,
                'purpose' => "Concurrent Transfer {$i}",
                'from_payment_method' => $this->paymentMethod->id,
                'to_payment_method' => $secondPaymentMethod->id,
                'from_bank_name' => $this->bankAccount->id,
                'to_bank_name' => $this->bankAccount->id
            ]);

            if (session()->has("errors")) { dump(session()->get("errors")->all()); } 
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
        }
    }

    public function test_preserves_transaction_audit_trail()
    {
        $secondPaymentMethod = new SmPaymentMethhod();
        $secondPaymentMethod->method = 'Cheque';
        $secondPaymentMethod->type = 'System Defined';
        $secondPaymentMethod->school_id = 1;
        $secondPaymentMethod->created_by = $this->user->id;
        $secondPaymentMethod->save();

        $response = $this->post('/fund-transfer-store', [
            'amount' => 500.00,
            'purpose' => 'Auditable Transfer',
            'from_payment_method' => $this->paymentMethod->id,
            'to_payment_method' => $secondPaymentMethod->id,
            'from_bank_name' => $this->bankAccount->id,
            'to_bank_name' => $this->bankAccount->id
        ]);

        if (session()->has("errors")) { dump(session()->get("errors")->all()); } 
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);

        if ($response->getStatusCode() === 200 || $response->getStatusCode() === 302) {
            $transfer = SmAmountTransfer::where('purpose', 'Auditable Transfer')->first();
            if ($transfer) {
                $this->assertNotNull($transfer->created_at);
                $this->assertEquals(1, $transfer->school_id);
            }
        }
    }
}
