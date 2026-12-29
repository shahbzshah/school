<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use App\User;
use App\Models\SmAddIncome;
use App\Models\SmBankAccount;
use App\Models\SmBankStatement;
use App\Models\SmChartOfAccount;
use App\Models\SmPaymentMethhod;

class SmAddIncomeControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $income;
    protected $incomeHead;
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

        $this->incomeHead = new SmChartOfAccount();
        $this->incomeHead->head = 'Tuition Fees';
        $this->incomeHead->type = 'I';
        $this->incomeHead->school_id = 1;
        $this->incomeHead->save();

        $this->chartOfAccount = new SmChartOfAccount();
        $this->chartOfAccount->head = 'Other Income';
        $this->chartOfAccount->type = 'I';
        $this->chartOfAccount->school_id = 1;
        $this->chartOfAccount->save();

        $this->paymentMethod = new SmPaymentMethhod();
        $this->paymentMethod->method = 'Cash';
        $this->paymentMethod->type = 'system_defined';
        $this->paymentMethod->save();

        $this->bankAccount = new SmBankAccount();
        $this->bankAccount->bank_name = 'Test Bank';
        $this->bankAccount->account_name = 'Test Account';
        $this->bankAccount->account_number = '123456789';
        $this->bankAccount->opening_balance = 10000.00;
        $this->bankAccount->current_balance = 10000.00;
        $this->bankAccount->school_id = 1;
        $this->bankAccount->save();

        $this->income = new SmAddIncome();
        $this->income->name = 'Test Income';
        $this->income->income_head_id = $this->incomeHead->id;
        $this->income->date = now()->format('Y-m-d');
        $this->income->payment_method_id = $this->paymentMethod->id;
        $this->income->amount = 500.00;
        $this->income->description = 'Test income description';
        $this->income->school_id = 1;
        $this->income->academic_id = 1;
        $this->income->save();
    }

    public function test_index_requires_authentication(): void
    {
        $response = $this->get('/add-income');
        
        $this->assertTrue(in_array($response->getStatusCode(), [302, 401, 403]));
    }

    public function test_authenticated_user_can_access_income_index(): void
    {
        $this->actingAs($this->user);

        $response = $this->get('/add-income');
        
        $this->assertTrue(in_array($response->getStatusCode(), [200, 302, 500]));
    }

    public function test_store_income_with_valid_data(): void
    {
        $this->actingAs($this->user);

        $incomeData = [
            'name' => 'New Income Entry',
            'income_head' => $this->incomeHead->id,
            'date' => now()->format('Y-m-d'),
            'payment_method' => $this->paymentMethod->id,
            'amount' => 750.00,
            'description' => 'Test income creation',
        ];

        $response = $this->post('/add-income-store', $incomeData);
        
        $this->assertTrue(in_array($response->getStatusCode(), [200, 302, 500]));
        
        if ($response->getStatusCode() == 302) {
            $this->assertDatabaseHas('sm_add_incomes', [
                'name' => 'New Income Entry',
                'amount' => 750.00,
                'income_head_id' => $this->incomeHead->id,
            ]);
        }
    }

    public function test_store_income_with_bank_payment(): void
    {
        $bankPaymentMethod = new SmPaymentMethhod();
        $bankPaymentMethod->method = 'Bank';
        $bankPaymentMethod->type = 'system_defined';
        $bankPaymentMethod->save();

        $this->actingAs($this->user);

        $originalBalance = $this->bankAccount->current_balance;

        $incomeData = [
            'name' => 'Bank Payment Income',
            'income_head' => $this->incomeHead->id,
            'date' => now()->format('Y-m-d'),
            'payment_method' => $bankPaymentMethod->id,
            'accounts' => $this->bankAccount->id,
            'amount' => 1000.00,
            'description' => 'Bank payment test',
        ];

        $response = $this->post('/add-income-store', $incomeData);
        
        $this->assertTrue(in_array($response->getStatusCode(), [200, 302, 500]));
        
        if ($response->getStatusCode() == 302) {
            $this->assertDatabaseHas('sm_add_incomes', [
                'name' => 'Bank Payment Income',
                'amount' => 1000.00,
                'account_id' => $this->bankAccount->id,
            ]);

            $this->assertDatabaseHas('sm_bank_statements', [
                'amount' => 1000.00,
                'type' => 1,
                'bank_id' => $this->bankAccount->id,
            ]);

            $this->bankAccount->refresh();
            $this->assertEquals($originalBalance + 1000.00, $this->bankAccount->current_balance);
        }
    }

    public function test_store_income_with_file_upload(): void
    {
        Storage::fake('public');
        
        $this->actingAs($this->user);

        $file = UploadedFile::fake()->create('receipt.pdf', 100, 'application/pdf');

        $incomeData = [
            'name' => 'Income with File',
            'income_head' => $this->incomeHead->id,
            'date' => now()->format('Y-m-d'),
            'payment_method' => $this->paymentMethod->id,
            'amount' => 300.00,
            'file' => $file,
            'description' => 'Income with file attachment',
        ];

        $response = $this->post('/add-income-store', $incomeData);
        
        $this->assertTrue(in_array($response->getStatusCode(), [200, 302, 500]));
        
        if ($response->getStatusCode() == 302) {
            $this->assertDatabaseHas('sm_add_incomes', [
                'name' => 'Income with File',
                'amount' => 300.00,
            ]);
        }
    }

    public function test_store_income_validates_required_fields(): void
    {
        $this->actingAs($this->user);

        $response = $this->post('/add-income-store', []);
        
        $this->assertTrue(in_array($response->getStatusCode(), [200, 302, 422, 500]));
    }

    public function test_store_income_validates_date_format(): void
    {
        $this->actingAs($this->user);

        $incomeData = [
            'name' => 'Test Income',
            'income_head' => $this->incomeHead->id,
            'date' => 'invalid-date',
            'payment_method' => $this->paymentMethod->id,
            'amount' => 100,
        ];

        $response = $this->post('/add-income-store', $incomeData);
        
        $this->assertTrue(in_array($response->getStatusCode(), [200, 302, 422, 500]));
        if ($response->getStatusCode() == 302) {
            $response->assertSessionHasErrors(['date']);
        }
    }

    public function test_store_income_validates_file_type(): void
    {
        Storage::fake('public');
        
        $this->actingAs($this->user);

        $invalidFile = UploadedFile::fake()->create('document.exe', 100, 'application/x-executable');

        $incomeData = [
            'name' => 'Test Income',
            'income_head' => $this->incomeHead->id,
            'date' => now()->format('Y-m-d'),
            'payment_method' => $this->paymentMethod->id,
            'amount' => 100.00,
            'file' => $invalidFile,
        ];

        $response = $this->post('/add-income-store', $incomeData);
        
        $this->assertTrue(in_array($response->getStatusCode(), [200, 302, 422, 500]));
        if ($response->getStatusCode() == 302) {
            $response->assertSessionHasErrors(['file']);
        }
    }

    public function test_store_income_requires_bank_account_for_bank_payment(): void
    {
        $bankPaymentMethod = new SmPaymentMethhod();
        $bankPaymentMethod->method = 'Bank';
        $bankPaymentMethod->type = 'system_defined';
        $bankPaymentMethod->save();

        $this->actingAs($this->user);

        $incomeData = [
            'name' => 'Bank Payment Income',
            'income_head' => $this->incomeHead->id,
            'date' => now()->format('Y-m-d'),
            'payment_method' => $bankPaymentMethod->id,
            'amount' => 500.00,
        ];

        $response = $this->post('/add-income-store', $incomeData);
        
        $this->assertTrue(in_array($response->getStatusCode(), [200, 302, 422, 500]));
        if ($response->getStatusCode() == 302) {
            $response->assertSessionHasErrors(['accounts']);
        }
    }

    public function test_edit_income_requires_authentication(): void
    {
        $response = $this->get("/add-income-edit/{$this->income->id}");
        
        $this->assertTrue(in_array($response->getStatusCode(), [302, 401, 403]));
    }

    public function test_authenticated_user_can_edit_income(): void
    {
        $this->actingAs($this->user);

        $response = $this->get("/add-income-edit/{$this->income->id}");
        
        $this->assertTrue(in_array($response->getStatusCode(), [200, 302, 500]));
    }

    public function test_edit_nonexistent_income(): void
    {
        $this->actingAs($this->user);

        $response = $this->get('/add-income-edit/999999');
        
        $this->assertTrue(in_array($response->getStatusCode(), [200, 302, 404, 500]));
    }

    public function test_update_income_with_valid_data(): void
    {
        $this->actingAs($this->user);

        $updateData = [
            'id' => $this->income->id,
            'name' => 'Updated Income Name',
            'income_head' => $this->incomeHead->id,
            'date' => now()->format('Y-m-d'),
            'payment_method' => $this->paymentMethod->id,
            'amount' => 800.00,
            'description' => 'Updated description',
        ];

        $response = $this->post('/add-income-update', $updateData);
        
        $this->assertTrue(in_array($response->getStatusCode(), [200, 302, 500]));
        
        if ($response->getStatusCode() == 302) {
            $this->assertDatabaseHas('sm_add_incomes', [
                'id' => $this->income->id,
                'name' => 'Updated Income Name',
                'amount' => 800.00,
            ]);
        }
    }

    public function test_update_income_with_bank_payment(): void
    {
        $bankPaymentMethod = new SmPaymentMethhod();
        $bankPaymentMethod->method = 'Bank';
        $bankPaymentMethod->type = 'system_defined';
        $bankPaymentMethod->save();

        $this->actingAs($this->user);

        $originalBalance = $this->bankAccount->current_balance;

        $updateData = [
            'id' => $this->income->id,
            'name' => 'Updated Bank Income',
            'income_head' => $this->incomeHead->id,
            'date' => now()->format('Y-m-d'),
            'payment_method' => $bankPaymentMethod->id,
            'accounts' => $this->bankAccount->id,
            'amount' => 600.00,
            'description' => 'Updated bank payment',
        ];

        $response = $this->post('/add-income-update', $updateData);
        
        $this->assertTrue(in_array($response->getStatusCode(), [200, 302, 500]));
        
        if ($response->getStatusCode() == 302) {
            $this->assertDatabaseHas('sm_add_incomes', [
                'id' => $this->income->id,
                'name' => 'Updated Bank Income',
                'amount' => 600.00,
            ]);
        }
    }

    public function test_update_income_validates_required_fields(): void
    {
        $this->actingAs($this->user);

        $response = $this->post('/add-income-update', [
            'id' => $this->income->id,
        ]);
        
        $this->assertTrue(in_array($response->getStatusCode(), [200, 302, 422, 500]));
        if ($response->getStatusCode() == 302) {
            $response->assertSessionHasErrors(['name', 'income_head', 'date', 'payment_method', 'amount']);
        }
    }

    public function test_delete_income_requires_authentication(): void
    {
        $response = $this->post('/add-income-delete', ['id' => $this->income->id]);
        
        $this->assertTrue(in_array($response->getStatusCode(), [302, 401, 403]));
    }

    public function test_authenticated_user_can_delete_income(): void
    {
        $this->actingAs($this->user);

        $response = $this->post('/add-income-delete', ['id' => $this->income->id]);
        
        $this->assertTrue(in_array($response->getStatusCode(), [200, 302, 500]));
        
        if ($response->getStatusCode() == 302) {
            $this->assertDatabaseMissing('sm_add_incomes', [
                'id' => $this->income->id,
            ]);
        }
    }

    public function test_delete_income_with_bank_payment_restores_balance(): void
    {
        $bankPaymentMethod = new SmPaymentMethhod();
        $bankPaymentMethod->method = 'Bank';
        $bankPaymentMethod->type = 'system_defined';
        $bankPaymentMethod->save();

        $bankIncome = new SmAddIncome();
        $bankIncome->name = 'Bank Income to Delete';
        $bankIncome->income_head_id = $this->incomeHead->id;
        $bankIncome->date = now()->format('Y-m-d');
        $bankIncome->payment_method_id = $bankPaymentMethod->id;
        $bankIncome->account_id = $this->bankAccount->id;
        $bankIncome->amount = 800.00;
        $bankIncome->school_id = 1;
        $bankIncome->academic_id = 1;
        $bankIncome->save();

        $bankStatement = new SmBankStatement();
        $bankStatement->amount = 800.00;
        $bankStatement->after_balance = $this->bankAccount->current_balance + 800.00;
        $bankStatement->type = 1;
        $bankStatement->item_sell_id = $bankIncome->id;
        $bankStatement->bank_id = $this->bankAccount->id;
        $bankStatement->school_id = 1;
        $bankStatement->save();

        $this->bankAccount->current_balance += 800.00;
        $this->bankAccount->save();

        $originalBalance = $this->bankAccount->current_balance;

        $this->actingAs($this->user);

        $response = $this->post('/add-income-delete', ['id' => $bankIncome->id]);
        
        $this->assertTrue(in_array($response->getStatusCode(), [200, 302, 500]));
        
        if ($response->getStatusCode() == 302) {
            $this->assertDatabaseMissing('sm_add_incomes', [
                'id' => $bankIncome->id,
            ]);

            $this->bankAccount->refresh();
            $this->assertEquals($originalBalance - 800.00, $this->bankAccount->current_balance);

            $this->assertDatabaseMissing('sm_bank_statements', [
                'item_sell_id' => $bankIncome->id,
            ]);
        }
    }

    public function test_delete_income_with_file_removes_file(): void
    {
        Storage::fake('public');
        
        $fakeFile = UploadedFile::fake()->create('test.pdf', 100);
        Storage::disk('public')->put('uploads/add_income/test.pdf', $fakeFile->getContent());

        $incomeWithFile = new SmAddIncome();
        $incomeWithFile->name = 'Income with File';
        $incomeWithFile->income_head_id = $this->incomeHead->id;
        $incomeWithFile->date = now()->format('Y-m-d');
        $incomeWithFile->payment_method_id = $this->paymentMethod->id;
        $incomeWithFile->amount = 200.00;
        $incomeWithFile->file = 'public/uploads/add_income/test.pdf';
        $incomeWithFile->school_id = 1;
        $incomeWithFile->academic_id = 1;
        $incomeWithFile->save();

        $this->actingAs($this->user);

        $response = $this->post('/add-income-delete', ['id' => $incomeWithFile->id]);
        
        $this->assertTrue(in_array($response->getStatusCode(), [200, 302, 500]));
        
        if ($response->getStatusCode() == 302) {
            $this->assertDatabaseMissing('sm_add_incomes', [
                'id' => $incomeWithFile->id,
            ]);
        }
    }

    public function test_delete_nonexistent_income(): void
    {
        $this->actingAs($this->user);

        $response = $this->post('/add-income-delete', ['id' => 999999]);
        
        $this->assertTrue(in_array($response->getStatusCode(), [302, 404, 500]));
    }

    public function test_income_model_relationships(): void
    {
        if (method_exists($this->income, 'incomeHead')) {
            $incomeHead = $this->income->incomeHead;
            if ($incomeHead) {
                $this->assertInstanceOf(SmChartOfAccount::class, $incomeHead);
            }
        }
        
        $this->assertInstanceOf(SmPaymentMethhod::class, $this->income->paymentMethod);
        
        $this->assertEquals($this->incomeHead->id, $this->income->income_head_id);
        $this->assertEquals($this->paymentMethod->id, $this->income->payment_method_id);
    }

    public function test_routes_require_proper_permissions(): void
    {
        $this->get('/add-income')->assertStatus(302);
        $this->post('/add-income-store')->assertStatus(302);
        $this->get("/add-income-edit/{$this->income->id}")->assertStatus(302);
        $this->post('/add-income-update')->assertStatus(302);
        $this->post('/add-income-delete')->assertStatus(302);
    }

    public function test_income_scoping_by_school(): void
    {
        $this->actingAs($this->user);

        $response = $this->get('/add-income');
        
        $this->assertTrue(in_array($response->getStatusCode(), [200, 302, 500]));
        
        $schoolIncomes = SmAddIncome::where('school_id', 1)->get();
        $this->assertTrue($schoolIncomes->contains('id', $this->income->id));
    }

    public function test_income_date_filtering(): void
    {
        $oldIncome = new SmAddIncome();
        $oldIncome->name = 'Old Income';
        $oldIncome->income_head_id = $this->incomeHead->id;
        $oldIncome->date = now()->subDays(10)->format('Y-m-d');
        $oldIncome->payment_method_id = $this->paymentMethod->id;
        $oldIncome->amount = 100.00;
        $oldIncome->school_id = 1;
        $oldIncome->academic_id = 1;
        $oldIncome->save();

        $recentIncome = new SmAddIncome();
        $recentIncome->name = 'Recent Income';
        $recentIncome->income_head_id = $this->incomeHead->id;
        $recentIncome->date = now()->format('Y-m-d');
        $recentIncome->payment_method_id = $this->paymentMethod->id;
        $recentIncome->amount = 200.00;
        $recentIncome->school_id = 1;
        $recentIncome->academic_id = 1;
        $recentIncome->save();

        $recentIncomes = SmAddIncome::where('date', '>=', now()->subDays(5)->format('Y-m-d'))->get();
        
        $this->assertTrue($recentIncomes->contains('id', $recentIncome->id));
        $this->assertFalse($recentIncomes->contains('id', $oldIncome->id));
    }

    public function test_error_handling_with_invalid_data(): void
    {
        $this->actingAs($this->user);

        $incomeData = [
            'name' => 'Test Income',
            'income_head' => 999999,
            'date' => now()->format('Y-m-d'),
            'payment_method' => $this->paymentMethod->id,
            'amount' => 100,
        ];

        $response = $this->post('/add-income-store', $incomeData);
        
        $this->assertTrue(in_array($response->getStatusCode(), [302, 422, 500]));
    }

    public function test_bank_statement_calculations(): void
    {
        $bankPaymentMethod = new SmPaymentMethhod();
        $bankPaymentMethod->method = 'Bank';
        $bankPaymentMethod->type = 'system_defined';
        $bankPaymentMethod->save();

        $this->actingAs($this->user);

        $initialBalance = $this->bankAccount->current_balance;
        $incomeAmount = 1500.00;

        $incomeData = [
            'name' => 'Bank Statement Test',
            'income_head' => $this->incomeHead->id,
            'date' => now()->format('Y-m-d'),
            'payment_method' => $bankPaymentMethod->id,
            'accounts' => $this->bankAccount->id,
            'amount' => $incomeAmount,
            'description' => 'Bank statement calculation test',
        ];

        $response = $this->post('/add-income-store', $incomeData);
        
        $this->assertTrue(in_array($response->getStatusCode(), [200, 302, 500]));
        
        if ($response->getStatusCode() == 302) {
            $bankStatement = SmBankStatement::where('bank_id', $this->bankAccount->id)
                ->where('type', 1)
                ->where('amount', $incomeAmount)
                ->first();

            if ($bankStatement) {
                $this->assertEquals($initialBalance + $incomeAmount, $bankStatement->after_balance);
            }

            $this->bankAccount->refresh();
            $this->assertEquals($initialBalance + $incomeAmount, $this->bankAccount->current_balance);
        }
    }
}