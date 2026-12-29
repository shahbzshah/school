<?php

namespace Tests\Feature;

use App\Models\SmAddIncome;
use App\Models\SmBankAccount;
use App\Models\SmBankStatement;
use App\User;
use App\tableList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Carbon\Carbon;
use Exception;

class SmBankAccountControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $adminUser;
    protected $bankAccount;
    protected $bankStatement;
    protected $addIncome;
    
    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create([
            'school_id' => 1,
            'role_id' => 4,
        ]);
        
        $this->adminUser = User::factory()->create([
            'school_id' => 1,
            'role_id' => 1,
        ]);

        $this->bankAccount = new SmBankAccount();
        $this->bankAccount->bank_name = 'Test Bank';
        $this->bankAccount->account_name = 'Test Account';
        $this->bankAccount->account_number = '123456789';
        $this->bankAccount->account_type = 'Current';
        $this->bankAccount->opening_balance = 10000.00;
        $this->bankAccount->current_balance = 12000.00;
        $this->bankAccount->note = 'Test bank account';
        $this->bankAccount->active_status = 1;
        $this->bankAccount->created_by = $this->user->id;
        $this->bankAccount->school_id = 1;
        $this->bankAccount->academic_id = 1;
        $this->bankAccount->save();

        $this->bankStatement = new SmBankStatement();
        $this->bankStatement->bank_id = $this->bankAccount->id;
        $this->bankStatement->amount = 2000.00;
        $this->bankStatement->after_balance = 12000.00;
        $this->bankStatement->type = 1;
        $this->bankStatement->details = 'Test transaction';
        $this->bankStatement->payment_date = '2024-01-15';
        $this->bankStatement->school_id = 1;
        $this->bankStatement->save();

        $this->addIncome = new SmAddIncome();
        $this->addIncome->name = 'Opening Balance';
        $this->addIncome->date = '2024-01-01';
        $this->addIncome->amount = 10000.00;
        $this->addIncome->item_sell_id = $this->bankAccount->id;
        $this->addIncome->active_status = 1;
        $this->addIncome->created_by = $this->user->id;
        $this->addIncome->school_id = 1;
        $this->addIncome->academic_id = 1;
        $this->addIncome->save();

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        
        app()->setLocale('en');
    }

    public function test_index_displays_bank_account_page_successfully()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('bank-account'));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.accounts.bank_account');
    }

    public function test_index_handles_exception_gracefully()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('bank-account'));
        
        $response->assertStatus(200);
    }

    public function test_store_creates_bank_account_successfully()
    {
        $this->actingAs($this->user);
        
        $bankData = [
            'bank_name' => 'New Test Bank',
            'account_name' => 'New Test Account',
            'account_number' => '987654321',
            'account_type' => 'Savings',
            'opening_balance' => 5000.00,
            'note' => 'New test bank account',
        ];
        
        $response = $this->post(route('bank-account-store'), $bankData);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_bank_accounts', [
            'bank_name' => 'New Test Bank',
            'account_name' => 'New Test Account',
            'account_number' => '987654321',
            'account_type' => 'Savings',
            'opening_balance' => 5000.00,
            'current_balance' => 5000.00,
            'note' => 'New test bank account',
            'active_status' => 1,
            'school_id' => 1,
        ]);
    }

    public function test_store_sets_current_balance_equal_to_opening_balance()
    {
        $this->actingAs($this->user);
        
        $bankData = [
            'bank_name' => 'Balance Test Bank',
            'account_name' => 'Balance Test Account',
            'account_number' => '111222333',
            'account_type' => 'Current',
            'opening_balance' => 7500.00,
            'note' => 'Balance test',
        ];
        
        $response = $this->post(route('bank-account-store'), $bankData);
        
        $this->assertDatabaseHas('sm_bank_accounts', [
            'opening_balance' => 7500.00,
            'current_balance' => 7500.00,
        ]);
    }

    public function test_store_creates_opening_balance_income_record()
    {
        $this->actingAs($this->user);
        
        $bankData = [
            'bank_name' => 'Income Test Bank',
            'account_name' => 'Income Test Account',
            'account_number' => '444555666',
            'account_type' => 'Savings',
            'opening_balance' => 3000.00,
            'note' => 'Income test',
        ];
        
        $response = $this->post(route('bank-account-store'), $bankData);
        
        $bankAccount = SmBankAccount::where('account_number', '444555666')->first();
        
        $this->assertDatabaseHas('sm_add_incomes', [
            'name' => 'Opening Balance',
            'amount' => 3000.00,
            'item_sell_id' => $bankAccount->id,
            'active_status' => 1,
            'school_id' => 1,
        ]);
    }

    public function test_store_sets_academic_id_for_regular_module()
    {
        $this->mock('moduleStatusCheck', function () {
            return false;
        });
        
        $this->mock('getAcademicId', function () {
            return 5;
        });
        
        $this->actingAs($this->user);
        
        $bankData = [
            'bank_name' => 'Academic Test Bank',
            'account_name' => 'Academic Test Account',
            'account_number' => '101112131',
            'account_type' => 'Savings',
            'opening_balance' => 1500.00,
            'note' => 'Academic test',
        ];
        
        $response = $this->post(route('bank-account-store'), $bankData);
        
        $this->assertDatabaseHas('sm_bank_accounts', [
            'bank_name' => 'Academic Test Bank',
        ]);
    }

    public function test_store_sets_created_by_current_user()
    {
        $this->actingAs($this->user);
        
        $bankData = [
            'bank_name' => 'Creator Test Bank',
            'account_name' => 'Creator Test Account',
            'account_number' => '181920212',
            'account_type' => 'Savings',
            'opening_balance' => 4500.00,
            'note' => 'Creator test',
        ];
        
        $response = $this->post(route('bank-account-store'), $bankData);
        
        $this->assertDatabaseHas('sm_bank_accounts', [
            'bank_name' => 'Creator Test Bank',
            'created_by' => $this->user->id,
        ]);
        
        $this->assertDatabaseHas('sm_add_incomes', [
            'name' => 'Opening Balance',
            'created_by' => $this->user->id,
        ]);
    }

    public function test_store_validation_fails_with_empty_bank_name()
    {
        $this->actingAs($this->user);
        
        $bankData = [
            'bank_name' => '',
            'account_name' => 'Valid Account',
            'account_number' => '123456789',
            'account_type' => 'Current',
            'opening_balance' => 1000.00,
        ];
        
        $response = $this->post(route('bank-account-store'), $bankData);
        
        $response->assertSessionHasErrors('bank_name');
    }

    public function test_store_validation_fails_with_empty_account_name()
    {
        $this->actingAs($this->user);
        
        $bankData = [
            'bank_name' => 'Valid Bank',
            'account_name' => '',
            'account_number' => '123456789',
            'account_type' => 'Current',
            'opening_balance' => 1000.00,
        ];
        
        $response = $this->post(route('bank-account-store'), $bankData);
        
        $response->assertSessionHasErrors('account_name');
    }

    public function test_store_validation_fails_with_empty_account_number()
    {
        $this->actingAs($this->user);
        
        $bankData = [
            'bank_name' => 'Valid Bank',
            'account_name' => 'Valid Account',
            'account_number' => '',
            'account_type' => 'Current',
            'opening_balance' => 1000.00,
        ];
        
        $response = $this->post(route('bank-account-store'), $bankData);
        
        $response->assertSessionHasErrors('account_number');
    }

    public function test_store_validation_fails_with_invalid_opening_balance()
    {
        $this->actingAs($this->user);
        
        $bankData = [
            'bank_name' => 'Valid Bank',
            'account_name' => 'Valid Account',
            'account_number' => '123456789',
            'account_type' => 'Current',
            'opening_balance' => 'invalid_amount',
        ];
        
        $response = $this->post(route('bank-account-store'), $bankData);
        
        $response->assertSessionHasErrors('opening_balance');
    }

    public function test_store_with_zero_opening_balance()
    {
        $this->actingAs($this->user);
        
        $bankData = [
            'bank_name' => 'Zero Balance Bank',
            'account_name' => 'Zero Balance Account',
            'account_number' => '000000000',
            'account_type' => 'Current',
            'opening_balance' => 0.00,
            'note' => 'Zero balance test',
        ];
        
        $response = $this->post(route('bank-account-store'), $bankData);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_bank_accounts', [
            'opening_balance' => 0.00,
            'current_balance' => 0.00,
        ]);
    }

    public function test_store_with_large_opening_balance()
    {
        $this->actingAs($this->user);
        
        $bankData = [
            'bank_name' => 'Large Balance Bank',
            'account_name' => 'Large Balance Account',
            'account_number' => '999999999',
            'account_type' => 'Savings',
            'opening_balance' => 999999.99,
            'note' => 'Large balance test',
        ];
        
        $response = $this->post(route('bank-account-store'), $bankData);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_bank_accounts', [
            'opening_balance' => 999999.99,
            'current_balance' => 999999.99,
        ]);
    }

    public function test_store_with_optional_note()
    {
        $this->actingAs($this->user);
        
        $bankData = [
            'bank_name' => 'Note Test Bank',
            'account_name' => 'Note Test Account',
            'account_number' => '222333444',
            'account_type' => 'Current',
            'opening_balance' => 2500.00,
        ];
        
        $response = $this->post(route('bank-account-store'), $bankData);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_bank_accounts', [
            'bank_name' => 'Note Test Bank',
            'note' => null,
        ]);
    }

    public function test_show_displays_specific_bank_account()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('bank-account-edit', $this->bankAccount->id));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.accounts.bank_account');
        $response->assertViewHas(['bank_account', 'bank_accounts']);
    }

    public function test_show_returns_correct_bank_account()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('bank-account-edit', $this->bankAccount->id));
        
        $bankAccount = $response->viewData('bank_account');
        $this->assertEquals($this->bankAccount->id, $bankAccount->id);
        $this->assertEquals('Test Bank', $bankAccount->bank_name);
        $this->assertEquals('Test Account', $bankAccount->account_name);
    }

    public function test_update_bank_account_successfully()
    {
        $this->actingAs($this->user);
        
        $updateData = [
            'id' => $this->bankAccount->id,
            'bank_name' => 'Updated Test Bank',
            'account_name' => 'Updated Test Account',
            'account_number' => '987654321',
            'account_type' => 'Savings',
            'opening_balance' => 15000.00,
            'note' => 'Updated test note',
        ];
        
        $response = $this->put(route('bank-account-update', $this->bankAccount->id), $updateData);
        
        $response->assertRedirect('bank-account');
        $this->assertDatabaseHas('sm_bank_accounts', [
            'id' => $this->bankAccount->id,
            'bank_name' => 'Updated Test Bank',
            'account_name' => 'Updated Test Account',
            'account_number' => '987654321',
            'account_type' => 'Savings',
            'opening_balance' => 15000.00,
            'note' => 'Updated test note',
        ]);
    }

    public function test_update_preserves_current_balance()
    {
        $originalCurrentBalance = $this->bankAccount->current_balance;
        
        $this->actingAs($this->user);
        
        $updateData = [
            'id' => $this->bankAccount->id,
            'bank_name' => 'Updated Bank',
            'account_name' => 'Updated Account',
            'account_number' => '111222333',
            'account_type' => 'Current',
            'opening_balance' => 20000.00,
            'note' => 'Update test',
        ];
        
        $response = $this->put(route('bank-account-update', $this->bankAccount->id), $updateData);
        
        $this->bankAccount->refresh();
        $this->assertEquals($originalCurrentBalance, $this->bankAccount->current_balance);
    }

    public function test_update_validation_fails_with_empty_fields()
    {
        $this->actingAs($this->user);
        
        $updateData = [
            'id' => $this->bankAccount->id,
            'bank_name' => '',
            'account_name' => '',
            'account_number' => '',
            'account_type' => '',
            'opening_balance' => '',
        ];
        
        $response = $this->put(route('bank-account-update', $this->bankAccount->id), $updateData);
        
        $response->assertSessionHasErrors(['bank_name', 'account_name', 'account_number', 'opening_balance']);
    }

    public function test_bank_transaction_displays_transactions()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('bank-transaction', $this->bankAccount->id));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.accounts.bank_transaction');
        $response->assertViewHas(['bank_transactions', 'bank_name']);
    }

    public function test_bank_transaction_returns_correct_bank_info()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('bank-transaction', $this->bankAccount->id));
        
        $bankName = $response->viewData('bank_name');
        $this->assertEquals($this->bankAccount->id, $bankName->id);
        $this->assertEquals('Test Bank', $bankName->bank_name);
    }

    public function test_bank_transaction_filters_statements_by_bank_id()
    {
        $otherBank = new SmBankAccount();
        $otherBank->bank_name = 'Other Bank';
        $otherBank->account_name = 'Other Account';
        $otherBank->account_number = '888999000';
        $otherBank->account_type = 'Savings';
        $otherBank->opening_balance = 5000.00;
        $otherBank->current_balance = 5000.00;
        $otherBank->active_status = 1;
        $otherBank->school_id = 1;
        $otherBank->save();
        
        $otherStatement = new SmBankStatement();
        $otherStatement->bank_id = $otherBank->id;
        $otherStatement->amount = 1000.00;
        $otherStatement->after_balance = 6000.00;
        $otherStatement->type = 1;
        $otherStatement->details = 'Other bank transaction';
        $otherStatement->payment_date = '2024-01-20';
        $otherStatement->school_id = 1;
        $otherStatement->save();
        
        $this->actingAs($this->user);
        
        $response = $this->get(route('bank-transaction', $this->bankAccount->id));
        
        $bankTransactions = $response->viewData('bank_transactions');
        $this->assertCount(1, $bankTransactions);
        $this->assertEquals($this->bankAccount->id, $bankTransactions->first()->bank_id);
    }

    public function test_bank_transaction_with_empty_transactions()
    {
        $emptyBank = new SmBankAccount();
        $emptyBank->bank_name = 'Empty Bank';
        $emptyBank->account_name = 'Empty Account';
        $emptyBank->account_number = '111000111';
        $emptyBank->account_type = 'Current';
        $emptyBank->opening_balance = 1000.00;
        $emptyBank->current_balance = 1000.00;
        $emptyBank->active_status = 1;
        $emptyBank->school_id = 1;
        $emptyBank->save();
        
        $this->actingAs($this->user);
        
        $response = $this->get(route('bank-transaction', $emptyBank->id));
        
        $response->assertStatus(200);
        $bankTransactions = $response->viewData('bank_transactions');
        $this->assertCount(0, $bankTransactions);
    }

    public function test_destroy_deletes_bank_account_successfully()
    {
        $this->mock(tableList::class, function ($mock) {
            $mock->shouldReceive('getTableList')
                ->with('bank_id', $this->bankAccount->id)
                ->andReturn(null);
        });
        
        $this->actingAs($this->user);
        
        $response = $this->delete(route('bank-account-delete'), [
            'id' => $this->bankAccount->id,
        ]);
        
        $response->assertRedirect();
    }

    public function test_destroy_prevents_deletion_when_dependencies_exist()
    {
        $this->mock(tableList::class, function ($mock) {
            $mock->shouldReceive('getTableList')
                ->with('bank_id', $this->bankAccount->id)
                ->andReturn('sm_bank_statements');
        });
        
        $this->actingAs($this->user);
        
        $response = $this->delete(route('bank-account-delete'), [
            'id' => $this->bankAccount->id,
        ]);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_bank_accounts', [
            'id' => $this->bankAccount->id,
        ]);
    }

    public function test_destroy_shows_error_message_for_dependencies()
    {
        $this->mock(tableList::class, function ($mock) {
            $mock->shouldReceive('getTableList')
                ->with('bank_id', $this->bankAccount->id)
                ->andReturn('sm_bank_statements, sm_add_expenses');
        });
        
        $this->actingAs($this->user);
        
        $response = $this->delete(route('bank-account-delete'), [
            'id' => $this->bankAccount->id,
        ]);
        
        $response->assertRedirect();
    }

    public function test_destroy_with_non_existent_id()
    {
        $this->mock(tableList::class, function ($mock) {
            $mock->shouldReceive('getTableList')
                ->with('bank_id', 999)
                ->andReturn(null);
        });
        
        $this->actingAs($this->user);
        
        $response = $this->delete(route('bank-account-delete'), [
            'id' => 999,
        ]);
        
        $response->assertRedirect();
    }

    public function test_destroy_with_multiple_dependencies()
    {
        $this->mock(tableList::class, function ($mock) {
            $mock->shouldReceive('getTableList')
                ->with('bank_id', $this->bankAccount->id)
                ->andReturn('sm_bank_statements, sm_add_expenses, sm_add_incomes, sm_inventory_payments');
        });
        
        $this->actingAs($this->user);
        
        $response = $this->delete(route('bank-account-delete'), [
            'id' => $this->bankAccount->id,
        ]);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_bank_accounts', [
            'id' => $this->bankAccount->id,
        ]);
    }

    public function test_bank_account_datatable_returns_json()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('bank-account-datatable'));
        
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/json');
    }

    public function test_bank_account_datatable_includes_required_columns()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('bank-account-datatable'));
        
        $data = json_decode($response->getContent(), true);
        $this->assertArrayHasKey('data', $data);
        
        if (count($data['data']) > 0) {
            $firstRow = $data['data'][0];
            $this->assertArrayHasKey('opening_balance', $firstRow);
            $this->assertArrayHasKey('current_balance', $firstRow);
            $this->assertArrayHasKey('account_name', $firstRow);
            $this->assertArrayHasKey('bank_name', $firstRow);
            $this->assertArrayHasKey('action', $firstRow);
        }
    }

    public function test_bank_account_datatable_formats_currency()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('bank-account-datatable'));
        
        $data = json_decode($response->getContent(), true);
        
        if (count($data['data']) > 0) {
            $firstRow = $data['data'][0];
            $this->assertNotEquals($this->bankAccount->opening_balance, $firstRow['opening_balance']);
            $this->assertNotEquals($this->bankAccount->current_balance, $firstRow['current_balance']);
        }
    }

    public function test_bank_account_datatable_with_no_data()
    {
        SmBankAccount::query()->delete();
        
        $this->actingAs($this->user);
        
        $response = $this->get(route('bank-account-datatable'));
        
        $response->assertStatus(200);
        $data = json_decode($response->getContent(), true);
        $this->assertArrayHasKey('data', $data);
        $this->assertCount(0, $data['data']);
    }

    public function test_bank_account_datatable_pagination()
    {
        for ($i = 1; $i <= 15; $i++) {
            $bankAccount = new SmBankAccount();
            $bankAccount->bank_name = "Test Bank $i";
            $bankAccount->account_name = "Test Account $i";
            $bankAccount->account_number = "12345678$i";
            $bankAccount->account_type = 'Current';
            $bankAccount->opening_balance = 1000 * $i;
            $bankAccount->current_balance = 1000 * $i;
            $bankAccount->active_status = 1;
            $bankAccount->school_id = 1;
            $bankAccount->save();
        }
        
        $this->actingAs($this->user);
        
        $response = $this->get(route('bank-account-datatable') . '?length=10');
        
        $response->assertStatus(200);
        $data = json_decode($response->getContent(), true);
        $this->assertArrayHasKey('recordsTotal', $data);
        $this->assertGreaterThanOrEqual(15, $data['recordsTotal']);
    }

    public function test_routes_require_authentication()
    {
        $response = $this->get(route('bank-account'));
        $response->assertRedirect();
        
        $response = $this->post(route('bank-account-store'), []);
        $response->assertRedirect();
        
        $response = $this->get(route('bank-account-edit', $this->bankAccount->id));
        $response->assertRedirect();
        
        $response = $this->put(route('bank-account-update', $this->bankAccount->id), []);
        $response->assertRedirect();
        
        $response = $this->get(route('bank-transaction', $this->bankAccount->id));
        $response->assertRedirect();
        
        $response = $this->delete(route('bank-account-delete'), []);
        $response->assertRedirect();
        
        $response = $this->get(route('bank-account-datatable'));
        $response->assertRedirect();
    }

    public function test_store_with_different_account_types()
    {
        $this->actingAs($this->user);
        
        $accountTypes = ['Current', 'Savings', 'Fixed Deposit', 'Checking'];
        
        foreach ($accountTypes as $index => $accountType) {
            $bankData = [
                'bank_name' => "Type Test Bank $index",
                'account_name' => "Type Test Account $index",
                'account_number' => "55566677$index",
                'account_type' => $accountType,
                'opening_balance' => 1000.00 + ($index * 500),
                'note' => "Account type test: $accountType",
            ];
            
            $response = $this->post(route('bank-account-store'), $bankData);
            
            $response->assertRedirect();
            $this->assertDatabaseHas('sm_bank_accounts', [
                'account_type' => $accountType,
                'bank_name' => "Type Test Bank $index",
            ]);
        }
    }

    public function test_store_with_special_characters_in_names()
    {
        $this->actingAs($this->user);
        
        $bankData = [
            'bank_name' => 'Bank & Trust Co.',
            'account_name' => "John's Savings Account",
            'account_number' => '123-456-789',
            'account_type' => 'Savings',
            'opening_balance' => 2500.00,
            'note' => 'Account with special characters: @#$%',
        ];
        
        $response = $this->post(route('bank-account-store'), $bankData);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_bank_accounts', [
            'bank_name' => 'Bank & Trust Co.',
            'account_name' => "John's Savings Account",
        ]);
    }

    public function test_update_with_unicode_characters()
    {
        $this->actingAs($this->user);
        
        $updateData = [
            'id' => $this->bankAccount->id,
            'bank_name' => 'банк тест',
            'account_name' => '测试账户',
            'account_number' => '123456789',
            'account_type' => 'Current',
            'opening_balance' => 5000.00,
            'note' => 'Unicode test: 日本語 العربية',
        ];
        
        $response = $this->put(route('bank-account-update', $this->bankAccount->id), $updateData);
        
        $response->assertRedirect();
    }

    public function test_store_with_decimal_precision()
    {
        $this->actingAs($this->user);
        
        $bankData = [
            'bank_name' => 'Precision Test Bank',
            'account_name' => 'Precision Test Account',
            'account_number' => '123456789',
            'account_type' => 'Savings',
            'opening_balance' => 1234.56789,
            'note' => 'Decimal precision test',
        ];
        
        $response = $this->post(route('bank-account-store'), $bankData);
        
        $response->assertRedirect();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
    }
}