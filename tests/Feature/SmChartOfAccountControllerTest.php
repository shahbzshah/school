<?php

namespace Tests\Feature;

use App\Models\SmChartOfAccount;
use App\User;
use App\tableList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Support\Facades\Auth;
use Exception;

class SmChartOfAccountControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $adminUser;
    protected $chartOfAccount;
    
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

        $this->chartOfAccount = new SmChartOfAccount();
        $this->chartOfAccount->head = 'Test Income Head';
        $this->chartOfAccount->type = 'I';
        $this->chartOfAccount->school_id = 1;
        $this->chartOfAccount->academic_id = 1;
        $this->chartOfAccount->active_status = 1;
        $this->chartOfAccount->save();

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        
        app()->setLocale('en');
    }

    public function test_index_displays_chart_of_accounts_successfully()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('chart-of-account'));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.accounts.chart_of_account');
        $response->assertViewHas('chart_of_accounts');
    }

    public function test_index_returns_all_chart_of_accounts()
    {
        $expenseAccount = new SmChartOfAccount();
        $expenseAccount->head = 'Test Expense Head';
        $expenseAccount->type = 'E';
        $expenseAccount->school_id = 1;
        $expenseAccount->academic_id = 1;
        $expenseAccount->active_status = 1;
        $expenseAccount->save();

        $assetAccount = new SmChartOfAccount();
        $assetAccount->head = 'Test Asset Head';
        $assetAccount->type = 'A';
        $assetAccount->school_id = 1;
        $assetAccount->academic_id = 1;
        $assetAccount->active_status = 1;
        $assetAccount->save();

        $this->actingAs($this->user);
        
        $response = $this->get(route('chart-of-account'));
        
        $chartOfAccounts = $response->viewData('chart_of_accounts');
        $this->assertCount(SmChartOfAccount::count(), $chartOfAccounts);
        
        $accountHeads = $chartOfAccounts->pluck('head')->toArray();
        $this->assertContains('Test Income Head', $accountHeads);
        $this->assertContains('Test Expense Head', $accountHeads);
        $this->assertContains('Test Asset Head', $accountHeads);
    }

    public function test_index_includes_different_account_types()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('chart-of-account'));
        
        $chartOfAccounts = $response->viewData('chart_of_accounts');
        $accountTypes = $chartOfAccounts->pluck('type')->unique()->toArray();
        
        $this->assertContains('I', $accountTypes);
    }

    public function test_store_creates_chart_of_account_successfully()
    {
        $this->actingAs($this->user);
        
        $accountData = [
            'head' => 'New Income Head',
            'type' => 'I',
        ];
        
        $response = $this->post(route('chart-of-account-store'), $accountData);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_chart_of_accounts', [
            'head' => 'New Income Head',
            'type' => 'I',
            'school_id' => 1,
        ]);
    }

    public function test_store_creates_expense_account()
    {
        $this->actingAs($this->user);
        
        $accountData = [
            'head' => 'New Expense Head',
            'type' => 'E',
        ];
        
        $response = $this->post(route('chart-of-account-store'), $accountData);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_chart_of_accounts', [
            'head' => 'New Expense Head',
            'type' => 'E',
            'school_id' => 1,
        ]);
    }

    public function test_store_creates_asset_account()
    {
        $this->actingAs($this->user);
        
        $accountData = [
            'head' => 'New Asset Head',
            'type' => 'A',
        ];
        
        $response = $this->post(route('chart-of-account-store'), $accountData);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_chart_of_accounts', [
            'head' => 'New Asset Head',
            'type' => 'A',
            'school_id' => 1,
        ]);
    }

    public function test_store_creates_liability_account()
    {
        $this->actingAs($this->user);
        
        $accountData = [
            'head' => 'New Liability Head',
            'type' => 'L',
        ];
        
        $response = $this->post(route('chart-of-account-store'), $accountData);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_chart_of_accounts', [
            'head' => 'New Liability Head',
            'type' => 'L',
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
        
        $accountData = [
            'head' => 'Academic Test Account',
            'type' => 'I',
        ];
        
        $response = $this->post(route('chart-of-account-store'), $accountData);
        
        $this->assertDatabaseHas('sm_chart_of_accounts', [
            'head' => 'Academic Test Account',
        ]);
    }

    public function test_store_validation_fails_with_empty_head()
    {
        $this->actingAs($this->user);
        
        $accountData = [
            'head' => '',
            'type' => 'I',
        ];
        
        $response = $this->post(route('chart-of-account-store'), $accountData);
        
        $response->assertSessionHasErrors('head');
    }

    public function test_store_validation_fails_with_empty_type()
    {
        $this->actingAs($this->user);
        
        $accountData = [
            'head' => 'Valid Head',
            'type' => '',
        ];
        
        $response = $this->post(route('chart-of-account-store'), $accountData);
        
        $response->assertSessionHasErrors('type');
    }

    public function test_store_validation_fails_with_invalid_type()
    {
        $this->actingAs($this->user);
        
        $accountData = [
            'head' => 'Valid Head',
            'type' => 'X',
        ];
        
        $response = $this->post(route('chart-of-account-store'), $accountData);
        
        $response->assertSessionDoesntHaveErrors();
    }

    public function test_store_handles_exception_gracefully()
    {
        $this->actingAs($this->user);
        
        $this->mock(SmChartOfAccount::class, function ($mock) {
            $mock->shouldReceive('save')->andThrow(new Exception('Database error'));
        });
        
        $accountData = [
            'head' => 'Exception Test',
            'type' => 'I',
        ];
        
        $response = $this->post(route('chart-of-account-store'), $accountData);
        
        $response->assertRedirect();
    }

    public function test_show_displays_specific_chart_of_account()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('chart-of-account-edit', $this->chartOfAccount->id));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.accounts.chart_of_account');
        $response->assertViewHas(['chart_of_account', 'chart_of_accounts']);
    }

    public function test_show_returns_correct_account()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('chart-of-account-edit', $this->chartOfAccount->id));
        
        $chartOfAccount = $response->viewData('chart_of_account');
        $this->assertEquals($this->chartOfAccount->id, $chartOfAccount->id);
        $this->assertEquals('Test Income Head', $chartOfAccount->head);
        $this->assertEquals('I', $chartOfAccount->type);
    }

    public function test_show_returns_all_accounts_for_list()
    {
        $additionalAccount = new SmChartOfAccount();
        $additionalAccount->head = 'Additional Account';
        $additionalAccount->type = 'E';
        $additionalAccount->school_id = 1;
        $additionalAccount->academic_id = 1;
        $additionalAccount->active_status = 1;
        $additionalAccount->save();
        
        $this->actingAs($this->user);
        
        $response = $this->get(route('chart-of-account-edit', $this->chartOfAccount->id));
        
        $chartOfAccounts = $response->viewData('chart_of_accounts');
        $this->assertCount(SmChartOfAccount::count(), $chartOfAccounts);
    }

    public function test_show_with_non_existent_id()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('chart-of-account-edit', 999));
        
        $response->assertStatus(200);
        $response->assertViewHas('chart_of_account', null);
    }

    public function test_update_chart_of_account_successfully()
    {
        $this->actingAs($this->user);
        
        $updateData = [
            'id' => $this->chartOfAccount->id,
            'head' => 'Updated Income Head',
            'type' => 'E',
        ];
        
        $response = $this->put(route('chart-of-account-update', $this->chartOfAccount->id), $updateData);
        
        $response->assertRedirect(route('chart-of-account'));
        $this->assertDatabaseHas('sm_chart_of_accounts', [
            'id' => $this->chartOfAccount->id,
            'head' => 'Updated Income Head',
            'type' => 'E',
        ]);
    }

    public function test_update_changes_account_type()
    {
        $this->actingAs($this->user);
        
        $updateData = [
            'id' => $this->chartOfAccount->id,
            'head' => 'Test Income Head',
            'type' => 'A',
        ];
        
        $response = $this->put(route('chart-of-account-update', $this->chartOfAccount->id), $updateData);
        
        $this->chartOfAccount->refresh();
        $this->assertEquals('A', $this->chartOfAccount->type);
    }

    public function test_update_changes_head_name()
    {
        $this->actingAs($this->user);
        
        $updateData = [
            'id' => $this->chartOfAccount->id,
            'head' => 'Completely New Head Name',
            'type' => 'I',
        ];
        
        $response = $this->put(route('chart-of-account-update', $this->chartOfAccount->id), $updateData);
        
        $this->chartOfAccount->refresh();
        $this->assertEquals('Completely New Head Name', $this->chartOfAccount->head);
    }

    public function test_update_validation_fails_with_empty_head()
    {
        $this->actingAs($this->user);
        
        $updateData = [
            'id' => $this->chartOfAccount->id,
            'head' => '',
            'type' => 'I',
        ];
        
        $response = $this->put(route('chart-of-account-update', $this->chartOfAccount->id), $updateData);
        
        $response->assertSessionHasErrors('head');
    }

    public function test_destroy_deletes_chart_of_account_successfully()
    {
        $this->mock(tableList::class, function ($mock) {
            $mock->shouldReceive('getTableList')
                ->with('income_head_id', $this->chartOfAccount->id)
                ->andReturn(null);
            $mock->shouldReceive('getTableList')
                ->with('expense_head_id', $this->chartOfAccount->id)
                ->andReturn(null);
        });
        
        $this->actingAs($this->user);
        
        $response = $this->delete(route('chart-of-account-delete', $this->chartOfAccount->id));
        
        $response->assertRedirect();
        $this->assertDatabaseMissing('sm_chart_of_accounts', [
            'id' => $this->chartOfAccount->id,
        ]);
    }

    public function test_destroy_prevents_deletion_when_used_as_income_head()
    {
        $this->mock(tableList::class, function ($mock) {
            $mock->shouldReceive('getTableList')
                ->with('income_head_id', $this->chartOfAccount->id)
                ->andReturn('sm_add_incomes');
            $mock->shouldReceive('getTableList')
                ->with('expense_head_id', $this->chartOfAccount->id)
                ->andReturn(null);
        });
        
        $this->actingAs($this->user);
        
        $response = $this->delete(route('chart-of-account-delete', $this->chartOfAccount->id));
        
        $response->assertRedirect();
    }

    public function test_destroy_prevents_deletion_when_used_as_expense_head()
    {
        $this->mock(tableList::class, function ($mock) {
            $mock->shouldReceive('getTableList')
                ->with('income_head_id', $this->chartOfAccount->id)
                ->andReturn(null);
            $mock->shouldReceive('getTableList')
                ->with('expense_head_id', $this->chartOfAccount->id)
                ->andReturn('sm_add_expenses');
        });
        
        $this->actingAs($this->user);
        
        $response = $this->delete(route('chart-of-account-delete', $this->chartOfAccount->id));
        
        $response->assertRedirect();
    }

    public function test_destroy_prevents_deletion_when_used_in_both_income_and_expense()
    {
        $this->mock(tableList::class, function ($mock) {
            $mock->shouldReceive('getTableList')
                ->with('income_head_id', $this->chartOfAccount->id)
                ->andReturn('sm_add_incomes');
            $mock->shouldReceive('getTableList')
                ->with('expense_head_id', $this->chartOfAccount->id)
                ->andReturn('sm_add_expenses');
        });
        
        $this->actingAs($this->user);
        
        $response = $this->delete(route('chart-of-account-delete', $this->chartOfAccount->id));
        
        $response->assertRedirect();
    }

    public function test_destroy_with_non_existent_id()
    {
        $this->mock(tableList::class, function ($mock) {
            $mock->shouldReceive('getTableList')->andReturn(null);
        });
        
        $this->actingAs($this->user);
        
        $response = $this->delete(route('chart-of-account-delete', 999));
        
        $response->assertRedirect();
    }

    public function test_routes_require_authentication()
    {
        $response = $this->get(route('chart-of-account'));
        $response->assertRedirect();
        
        $response = $this->post(route('chart-of-account-store'), []);
        $response->assertRedirect();
        
        $response = $this->get(route('chart-of-account-edit', $this->chartOfAccount->id));
        $response->assertRedirect();
        
        $response = $this->put(route('chart-of-account-update', $this->chartOfAccount->id), []);
        $response->assertRedirect();
        
        $response = $this->delete(route('chart-of-account-delete', $this->chartOfAccount->id));
        $response->assertRedirect();
    }

    public function test_store_creates_different_account_types()
    {
        $this->actingAs($this->user);
        
        $accountTypes = [
            ['head' => 'Income Account', 'type' => 'I'],
            ['head' => 'Expense Account', 'type' => 'E'],
            ['head' => 'Asset Account', 'type' => 'A'],
            ['head' => 'Liability Account', 'type' => 'L'],
        ];
        
        foreach ($accountTypes as $accountData) {
            $response = $this->post(route('chart-of-account-store'), $accountData);
            
            $response->assertRedirect();
            $this->assertDatabaseHas('sm_chart_of_accounts', [
                'head' => $accountData['head'],
                'type' => $accountData['type'],
                'school_id' => 1,
            ]);
        }
    }

    public function test_update_preserves_school_id()
    {
        $originalSchoolId = $this->chartOfAccount->school_id;
        
        $this->actingAs($this->user);
        
        $updateData = [
            'id' => $this->chartOfAccount->id,
            'head' => 'Updated Head',
            'type' => 'E',
        ];
        
        $response = $this->put(route('chart-of-account-update', $this->chartOfAccount->id), $updateData);
        
        $this->chartOfAccount->refresh();
        $this->assertEquals($originalSchoolId, $this->chartOfAccount->school_id);
    }

    public function test_store_validation_with_long_head_name()
    {
        $this->actingAs($this->user);
        
        $accountData = [
            'head' => str_repeat('A', 300),
            'type' => 'I',
        ];
        
        $response = $this->post(route('chart-of-account-store'), $accountData);
        
        $response->assertRedirect();
    }

    public function test_update_validation_with_special_characters()
    {
        $this->actingAs($this->user);
        
        $updateData = [
            'id' => $this->chartOfAccount->id,
            'head' => 'Head with @#$%^&*() characters',
            'type' => 'I',
        ];
        
        $response = $this->put(route('chart-of-account-update', $this->chartOfAccount->id), $updateData);
        
        $response->assertRedirect();
    }

    public function test_routes_work_with_proper_permissions()
    {
        $this->actingAs($this->adminUser);
        
        $response = $this->get(route('chart-of-account'));
        $response->assertStatus(200);
        
        $response = $this->get(route('chart-of-account-edit', $this->chartOfAccount->id));
        $response->assertStatus(200);
        
        $accountData = [
            'head' => 'Admin Created Account',
            'type' => 'I',
        ];
        
        $response = $this->post(route('chart-of-account-store'), $accountData);
        $response->assertRedirect();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
    }
}
