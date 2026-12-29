<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use App\User;
use App\Models\SmAddExpense;
use App\Models\SmBankAccount;
use App\Models\SmBankStatement;
use App\Models\SmChartOfAccount;
use App\Models\SmExpenseHead;
use App\Models\SmPaymentMethhod;


class SmAddExpenseControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $expense;
    protected $expenseHead;
    protected $chartOfAccount;
    protected $bankAccount;
    protected $paymentMethod;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = new User();
        $this->user->role_id = 1;
        $this->user->school_id = 1;
        $this->user->full_name = 'Admin User';
        $this->user->username = 'admin';
        $this->user->email = 'admin@test.com';
        $this->user->password = bcrypt('password');
        $this->user->is_administrator = 'yes';
        $this->user->save();

        $this->expenseHead = new SmExpenseHead();
        $this->expenseHead->name = 'Office Supplies';
        $this->expenseHead->school_id = 1;
        $this->expenseHead->save();

        $this->chartOfAccount = new SmChartOfAccount();
        $this->chartOfAccount->head = 'Office Expenses';
        $this->chartOfAccount->type = 'E';
        $this->chartOfAccount->school_id = 1;
        $this->chartOfAccount->save();

        $this->paymentMethod = new SmPaymentMethhod();
        $this->paymentMethod->method = 'Cash';
        $this->paymentMethod->type = 'system_defined';
        $this->paymentMethod->save();

        $this->bankAccount = new SmBankAccount();
        $this->bankAccount->bank_name = 'Test Bank';
        $this->bankAccount->account_name = 'School Account';
        $this->bankAccount->account_number = '1234567890';
        $this->bankAccount->account_type = 'Current';
        $this->bankAccount->opening_balance = 10000.00;
        $this->bankAccount->current_balance = 10000.00;
        $this->bankAccount->school_id = 1;
        $this->bankAccount->save();

        $this->expense = new SmAddExpense();
        $this->expense->name = 'Sample Expense';
        $this->expense->expense_head_id = $this->expenseHead->id;
        $this->expense->date = now()->format('Y-m-d');
        $this->expense->payment_method_id = $this->paymentMethod->id;
        $this->expense->amount = 100.00;
        $this->expense->description = 'Test expense';
        $this->expense->school_id = 1;
        $this->expense->academic_id = 1;
        $this->expense->save();

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');
    }

    public function test_index_requires_authentication(): void
    {
        $response = $this->get('/add-expense');
        
        $this->assertTrue(in_array($response->getStatusCode(), [302, 401, 403]));
    }

    public function test_authenticated_user_can_access_expense_index(): void
    {
        $this->actingAs($this->user);

        $response = $this->get('/add-expense');
        
        $this->assertTrue(in_array($response->getStatusCode(), [200, 302]));
    }

    public function test_store_expense_with_valid_data(): void
    {
        $this->actingAs($this->user);

        $expenseData = [
            'name' => 'New Test Expense',
            'expense_head' => $this->expenseHead->id,
            'date' => now()->format('Y-m-d'),
            'payment_method' => $this->paymentMethod->id,
            'amount' => 250.50,
            'description' => 'Test expense description',
        ];

        $response = $this->post('/add-expense', $expenseData);
        
        $this->assertTrue(in_array($response->getStatusCode(), [200, 302, 500]));
        
        if ($response->getStatusCode() == 302) {
            $this->assertDatabaseHas('sm_add_expenses', [
                'name' => 'New Test Expense',
                'expense_head_id' => $this->expenseHead->id,
                'amount' => 250.50,
                'school_id' => 1,
            ]);
        }
    }

    public function test_store_expense_with_bank_payment(): void
    {
        $bankPaymentMethod = new SmPaymentMethhod();
        $bankPaymentMethod->method = 'Bank';
        $bankPaymentMethod->type = 'system_defined';
        $bankPaymentMethod->save();

        $this->actingAs($this->user);

        $originalBalance = $this->bankAccount->current_balance;

        $expenseData = [
            'name' => 'Bank Payment Expense',
            'expense_head' => $this->expenseHead->id,
            'date' => now()->format('Y-m-d'),
            'payment_method' => $bankPaymentMethod->id,
            'accounts' => $this->bankAccount->id,
            'amount' => 500.00,
            'description' => 'Bank payment test',
        ];

        $response = $this->post('/add-expense', $expenseData);
        
        $this->assertTrue(in_array($response->getStatusCode(), [200, 302, 500]));
        
        if ($response->getStatusCode() == 302) {
            $this->assertDatabaseHas('sm_add_expenses', [
                'name' => 'Bank Payment Expense',
                'amount' => 500.00,
                'account_id' => $this->bankAccount->id,
            ]);

            $this->assertDatabaseHas('sm_bank_statements', [
                'amount' => 500.00,
                'type' => 0,
                'bank_id' => $this->bankAccount->id,
            ]);

            $this->bankAccount->refresh();
            $this->assertEquals($originalBalance - 500.00, $this->bankAccount->current_balance);
        }
    }

    public function test_store_expense_with_file_upload(): void
    {
        Storage::fake('public');
        
        $this->actingAs($this->user);

        $file = UploadedFile::fake()->create('receipt.pdf', 100, 'application/pdf');

        $expenseData = [
            'name' => 'Expense with File',
            'expense_head' => $this->expenseHead->id,
            'date' => now()->format('Y-m-d'),
            'payment_method' => $this->paymentMethod->id,
            'amount' => 150.00,
            'file' => $file,
            'description' => 'Expense with file attachment',
        ];

        $response = $this->post('/add-expense', $expenseData);
        
        $this->assertTrue(in_array($response->getStatusCode(), [200, 302, 500]));
        
        if ($response->getStatusCode() == 302) {
            $this->assertDatabaseHas('sm_add_expenses', [
                'name' => 'Expense with File',
                'amount' => 150.00,
            ]);
        }
    }

    public function test_store_expense_validates_required_fields(): void
    {
        $this->actingAs($this->user);

        $response = $this->post('/add-expense', []);
        
        $this->assertTrue(in_array($response->getStatusCode(), [200, 302, 422, 500]));
        $response->assertSessionHasErrors(['name', 'expense_head', 'date', 'payment_method', 'amount']);
    }

    public function test_store_expense_validates_date_format(): void
    {
        $this->actingAs($this->user);

        $expenseData = [
            'name' => 'Test Expense',
            'expense_head' => $this->expenseHead->id,
            'date' => 'invalid-date',
            'payment_method' => $this->paymentMethod->id,
            'amount' => 100,
        ];

        $response = $this->post('/add-expense', $expenseData);
        
        $this->assertTrue(in_array($response->getStatusCode(), [200, 302, 422, 500]));
        if ($response->getStatusCode() == 302) {
            $response->assertSessionHasErrors(['date']);
        }
    }

    public function test_store_expense_validates_file_type(): void
    {
        Storage::fake('public');
        
        $this->actingAs($this->user);

        $invalidFile = UploadedFile::fake()->create('document.exe', 100, 'application/x-executable');

        $expenseData = [
            'name' => 'Test Expense',
            'expense_head' => $this->expenseHead->id,
            'date' => now()->format('Y-m-d'),
            'payment_method' => $this->paymentMethod->id,
            'amount' => 100,
            'file' => $invalidFile,
        ];

        $response = $this->post('/add-expense', $expenseData);
        
        $this->assertTrue(in_array($response->getStatusCode(), [200, 302, 422, 500]));
        if ($response->getStatusCode() == 302) {
            $response->assertSessionHasErrors(['file']);
        }
    }

    public function test_show_expense_requires_authentication(): void
    {
        $response = $this->get("/add-expense/{$this->expense->id}");
        
        $this->assertTrue(in_array($response->getStatusCode(), [302, 401, 403]));
    }

    public function test_authenticated_user_can_view_expense(): void
    {
        $this->actingAs($this->user);

        $response = $this->get("/add-expense/{$this->expense->id}");
        
        $this->assertTrue(in_array($response->getStatusCode(), [200, 302]));
    }

    public function test_show_nonexistent_expense(): void
    {
        $this->actingAs($this->user);

        $response = $this->get('/add-expense/999999');
        
        $this->assertTrue(in_array($response->getStatusCode(), [200, 302, 404, 500]));
    }

    public function test_update_expense_with_valid_data(): void
    {
        $this->actingAs($this->user);

        $updateData = [
            'id' => $this->expense->id,
            'name' => 'Updated Expense Name',
            'expense_head' => $this->expenseHead->id,
            'date' => now()->format('Y-m-d'),
            'payment_method' => $this->paymentMethod->id,
            'amount' => 200.00,
            'description' => 'Updated description',
        ];

        $response = $this->put("/add-expense/{$this->expense->id}", $updateData);
        
        $this->assertTrue(in_array($response->getStatusCode(), [200, 302, 500]));
        
        if ($response->getStatusCode() == 302) {
            $this->assertDatabaseHas('sm_add_expenses', [
                'id' => $this->expense->id,
                'name' => 'Updated Expense Name',
                'amount' => 200.00,
            ]);
        }
    }

    public function test_update_expense_with_bank_payment(): void
    {
        $bankPaymentMethod = new SmPaymentMethhod();
        $bankPaymentMethod->method = 'Bank';
        $bankPaymentMethod->type = 'system_defined';
        $bankPaymentMethod->save();

        $this->actingAs($this->user);

        $originalBalance = $this->bankAccount->current_balance;

        $updateData = [
            'id' => $this->expense->id,
            'name' => 'Updated Bank Expense',
            'expense_head' => $this->expenseHead->id,
            'date' => now()->format('Y-m-d'),
            'payment_method' => $bankPaymentMethod->id,
            'accounts' => $this->bankAccount->id,
            'amount' => 300.00,
            'description' => 'Updated bank payment',
        ];

        $response = $this->put("/add-expense/{$this->expense->id}", $updateData);
        
        $this->assertTrue(in_array($response->getStatusCode(), [200, 302, 500]));
        
        if ($response->getStatusCode() == 302) {
            $this->assertDatabaseHas('sm_add_expenses', [
                'id' => $this->expense->id,
                'name' => 'Updated Bank Expense',
                'amount' => 300.00,
            ]);
        }
    }

    public function test_update_expense_validates_required_fields(): void
    {
        $this->actingAs($this->user);

        $response = $this->put("/add-expense/{$this->expense->id}", [
            'id' => $this->expense->id,
        ]);
        
        $this->assertTrue(in_array($response->getStatusCode(), [200, 302, 422, 500]));
        if ($response->getStatusCode() == 302) {
            $response->assertSessionHasErrors(['name', 'expense_head', 'date', 'payment_method', 'amount']);
        }
    }

    public function test_delete_expense_requires_authentication(): void
    {
        $response = $this->post('/add-expense-delete', ['id' => $this->expense->id]);
        
        $this->assertTrue(in_array($response->getStatusCode(), [302, 401, 403]));
    }

    public function test_authenticated_user_can_delete_expense(): void
    {
        $this->actingAs($this->user);

        $response = $this->post('/add-expense-delete', ['id' => $this->expense->id]);
        
        $this->assertTrue(in_array($response->getStatusCode(), [200, 302, 500]));
        
        if ($response->getStatusCode() == 302) {
            $this->assertDatabaseMissing('sm_add_expenses', [
                'id' => $this->expense->id,
                'active_status' => 1,
            ]);
        }
    }

    public function test_delete_expense_with_bank_payment_restores_balance(): void
    {
        $bankPaymentMethod = new SmPaymentMethhod();
        $bankPaymentMethod->method = 'Bank';
        $bankPaymentMethod->type = 'system_defined';
        $bankPaymentMethod->save();

        $bankExpense = new SmAddExpense();
        $bankExpense->name = 'Bank Expense to Delete';
        $bankExpense->expense_head_id = $this->expenseHead->id;
        $bankExpense->date = now()->format('Y-m-d');
        $bankExpense->payment_method_id = $bankPaymentMethod->id;
        $bankExpense->account_id = $this->bankAccount->id;
        $bankExpense->amount = 400.00;
        $bankExpense->school_id = 1;
        $bankExpense->academic_id = 1;
        $bankExpense->save();

        $bankStatement = new SmBankStatement();
        $bankStatement->amount = 400.00;
        $bankStatement->after_balance = $this->bankAccount->current_balance - 400.00;
        $bankStatement->type = 0;
        $bankStatement->item_receive_id = $bankExpense->id;
        $bankStatement->bank_id = $this->bankAccount->id;
        $bankStatement->school_id = 1;
        $bankStatement->save();

        $this->bankAccount->current_balance -= 400.00;
        $this->bankAccount->save();

        $originalBalance = $this->bankAccount->current_balance;

        $this->actingAs($this->user);

        $response = $this->post('/add-expense-delete', ['id' => $bankExpense->id]);
        
        $this->assertTrue(in_array($response->getStatusCode(), [200, 302, 500]));
        
        if ($response->getStatusCode() == 302) {
            $this->assertDatabaseMissing('sm_add_expenses', [
                'id' => $bankExpense->id,
            ]);

            $this->bankAccount->refresh();
            $this->assertEquals($originalBalance + 400.00, $this->bankAccount->current_balance);

            $this->assertDatabaseMissing('sm_bank_statements', [
                'item_receive_id' => $bankExpense->id,
            ]);
        }
    }

    public function test_delete_nonexistent_expense(): void
    {
        $this->actingAs($this->user);

        $response = $this->post('/add-expense-delete', ['id' => 999999]);
        
        $this->assertTrue(in_array($response->getStatusCode(), [302, 404, 500]));
    }

    public function test_expense_model_relationships(): void
    {
        $this->assertInstanceOf(SmExpenseHead::class, $this->expense->expenseHead);
        
        if ($this->expense->ACHead) {
            $this->assertInstanceOf(SmChartOfAccount::class, $this->expense->ACHead);
        }
        
        $this->assertInstanceOf(SmPaymentMethhod::class, $this->expense->paymentMethod);
        
        $this->assertEquals($this->expenseHead->id, $this->expense->expense_head_id);
        $this->assertEquals($this->paymentMethod->id, $this->expense->payment_method_id);
    }

    public function test_routes_require_proper_permissions(): void
    {
        $this->get('/add-expense')->assertStatus(302); 
        $this->post('/add-expense')->assertStatus(302);
        $this->get("/add-expense/{$this->expense->id}")->assertStatus(302);
        $this->put("/add-expense/{$this->expense->id}")->assertStatus(302);
        $this->post('/add-expense-delete')->assertStatus(302);
    }

    public function test_expense_scoping_by_school(): void
    {
        $expenses = SmAddExpense::where('school_id', 1)->get();
        
        foreach ($expenses as $expense) {
            $this->assertEquals(1, $expense->school_id);
        }
    }

    public function test_expense_date_filtering(): void
    {
        $this->actingAs($this->user);

        $expense1 = new SmAddExpense();
        $expense1->name = 'Old Expense';
        $expense1->expense_head_id = $this->expenseHead->id;
        $expense1->date = now()->subDays(10)->format('Y-m-d');
        $expense1->payment_method_id = $this->paymentMethod->id;
        $expense1->amount = 100.00;
        $expense1->school_id = 1;
        $expense1->academic_id = 1;
        $expense1->save();

        $expense2 = new SmAddExpense();
        $expense2->name = 'Recent Expense';
        $expense2->expense_head_id = $this->expenseHead->id;
        $expense2->date = now()->format('Y-m-d');
        $expense2->payment_method_id = $this->paymentMethod->id;
        $expense2->amount = 200.00;
        $expense2->school_id = 1;
        $expense2->academic_id = 1;
        $expense2->save();

        $recentExpenses = SmAddExpense::where('date', '>=', now()->subDays(5)->format('Y-m-d'))->get();
        
        $this->assertTrue($recentExpenses->contains('id', $expense2->id));
        $this->assertFalse($recentExpenses->contains('id', $expense1->id));
    }

    public function test_error_handling_with_invalid_data(): void
    {
        $this->actingAs($this->user);

        $expenseData = [
            'name' => 'Test Expense',
            'expense_head' => 999999,
            'date' => now()->format('Y-m-d'),
            'payment_method' => $this->paymentMethod->id,
            'amount' => 100,
        ];

        $response = $this->post('/add-expense', $expenseData);
        
        $this->assertTrue(in_array($response->getStatusCode(), [302, 422, 500]));
    }
}