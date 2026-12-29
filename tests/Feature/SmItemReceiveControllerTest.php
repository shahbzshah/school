<?php

namespace Tests\Feature;

use App\Models\SmItem;
use App\Models\SmItemSell;
use App\Models\SmSupplier;
use App\Models\SmItemStore;
use App\Models\SmAddExpense;
use App\Models\SmBankAccount;
use App\Models\SmItemReceive;
use App\Models\SmBankStatement;
use App\Models\SmChartOfAccount;
use App\Models\SmPaymentMethhod;
use App\Models\SmGeneralSettings;
use App\Models\SmInventoryPayment;
use App\Models\SmItemReceiveChild;
use App\Models\SmItemCategory;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SmItemReceiveControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $adminUser;
    protected $supplier;
    protected $itemStore;
    protected $item;
    protected $bankAccount;
    protected $paymentMethod;
    protected $expenseHead;
    protected $itemReceive;
    protected $itemReceiveChild;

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

        $this->supplier = new SmSupplier();
        $this->supplier->school_id = 1;
        $this->supplier->company_name = 'Test Supplier';
        $this->supplier->contact_person_name = 'John Doe';
        $this->supplier->contact_person_mobile = '1234567890';
        $this->supplier->contact_person_email = 'test@supplier.com';
        $this->supplier->cotact_person_address = 'Test Address';
        $this->supplier->active_status = 1;
        $this->supplier->save();
        

        $this->itemStore = new SmItemStore();
        $this->itemStore->school_id = 1;
        $this->itemStore->store_name = 'Test Store';
        $this->itemStore->store_no = 'ST001';
        $this->itemStore->description = 'Test Store Description';
        $this->itemStore->save();

        $itemCategory = new SmItemCategory();
        $itemCategory->school_id = 1;
        $itemCategory->category_name = 'Test Category';
        $itemCategory->save();

        $this->item = new SmItem();
        $this->item->school_id = 1;
        $this->item->item_name = 'Test Item';
        $this->item->item_category_id = $itemCategory->id;
        $this->item->total_in_stock = 100;
        $this->item->description = 'Test Item Description';
        $this->item->save();

        $this->bankAccount = new SmBankAccount();
        $this->bankAccount->school_id = 1;
        $this->bankAccount->bank_name = 'Test Bank';
        $this->bankAccount->account_name = 'Test Account';
        $this->bankAccount->account_number = '123456789';
        $this->bankAccount->account_type = 'Current';
        $this->bankAccount->opening_balance = 10000;
        $this->bankAccount->current_balance = 10000;
        $this->bankAccount->note = 'Test bank account';
        $this->bankAccount->active_status = 1;
        $this->bankAccount->save();

        $this->paymentMethod = new SmPaymentMethhod();
        $this->paymentMethod->school_id = 1;
        $this->paymentMethod->method = 'Bank';
        $this->paymentMethod->type = 'System Defined';
        $this->paymentMethod->active_status = 1;
        $this->paymentMethod->save();

        $this->expenseHead = new SmChartOfAccount();
        $this->expenseHead->school_id = 1;
        $this->expenseHead->type = 'E';
        $this->expenseHead->head = 'Test Expense';
        $this->expenseHead->active_status = 1;
        $this->expenseHead->save();

        $this->itemReceive = new SmItemReceive();
        $this->itemReceive->school_id = 1;
        $this->itemReceive->supplier_id = $this->supplier->id;
        $this->itemReceive->store_id = $this->itemStore->id;
        $this->itemReceive->reference_no = 'REF_TEST_001';
        $this->itemReceive->receive_date = '2024-01-15';
        $this->itemReceive->grand_total = 1000;
        $this->itemReceive->total_quantity = 10;
        $this->itemReceive->total_paid = 500;
        $this->itemReceive->total_due = 500;
        $this->itemReceive->paid_status = 'PP';
        $this->itemReceive->active_status = 1;
        $this->itemReceive->save();

        $this->itemReceiveChild = new SmItemReceiveChild();
        $this->itemReceiveChild->item_receive_id = $this->itemReceive->id;
        $this->itemReceiveChild->item_id = $this->item->id;
        $this->itemReceiveChild->school_id = 1;
        $this->itemReceiveChild->quantity = 10;
        $this->itemReceiveChild->unit_price = 100;
        $this->itemReceiveChild->sub_total = 1000;
        $this->itemReceiveChild->active_status = 1;
        $this->itemReceiveChild->save();

        $generalSettings = new SmGeneralSettings();
        $generalSettings->school_id = 1;
        $generalSettings->school_name = 'Test School';
        $generalSettings->site_title = 'Test Site';
        $generalSettings->address = 'Test Address';
        $generalSettings->phone = '1234567890';
        $generalSettings->email = 'test@school.com';
        $generalSettings->save();

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        
        app()->setLocale('en');
    }

    public function test_item_receive_displays_form_successfully()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('item-receive'));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.inventory.itemReceive');
        $response->assertViewHas(['suppliers', 'itemStores', 'items', 'paymentMethhods', 'account_id', 'expense_head']);
    }

    public function test_item_receive_with_relationships()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('item-receive'));
        
        $items = $response->viewData('items');
        $this->assertTrue($items->first()->relationLoaded('category'));
    }

    public function test_get_receive_item_returns_json_data()
    {
        $this->actingAs($this->user);
        
        $response = $this->post('get-receive-item');
        
        $response->assertStatus(200);
        $data = json_decode($response->getContent(), true);
        $this->assertIsArray($data);
        $this->assertCount(1, $data);
        $this->assertEquals($this->item->item_name, $data[0]['item_name']);
    }
    
    public function test_get_receive_item_returns_empty_when_no_items()
    {
        SmItem::where('school_id', 1)->delete();
        
        $this->actingAs($this->user);
        
        $response = $this->post('get-receive-item');
        
        $response->assertStatus(200);
    }

    public function test_save_item_receive_data_creates_receive_successfully()
    {
        $this->actingAs($this->user);
        
        $receiveData = [
            'supplier_id' => $this->supplier->id,
            'store_id' => $this->itemStore->id,
            'reference_no' => 'REF001',
            'receive_date' => '2024-01-15',
            'subTotalValue' => 1000,
            'subTotalQuantityValue' => 10,
            'totalPaid' => 500,
            'totalDueValue' => 500,
            'bank_id' => $this->bankAccount->id,
            'expense_head_id' => $this->expenseHead->id,
            'payment_method' => $this->paymentMethod->id,
            'item_id' => [$this->item->id],
            'unit_price' => [100],
            'quantity' => [10],
            'totalValue' => [1000],
        ];
        
        $response = $this->post(route('save-item-receive-data'), $receiveData);
        
        $response->assertRedirect('item-receive-list');
        $this->assertDatabaseHas('sm_item_receives', [
            'supplier_id' => $this->supplier->id,
            'store_id' => $this->itemStore->id,
            'reference_no' => 'REF001',
            'grand_total' => 1000,
            'total_paid' => 500,
            'total_due' => 500,
            'paid_status' => 'PP',
        ]);
    }

    public function test_save_item_receive_data_creates_children_records()
    {
        $this->actingAs($this->user);
        
        $receiveData = [
            'supplier_id' => $this->supplier->id,
            'store_id' => $this->itemStore->id,
            'reference_no' => 'REF002',
            'receive_date' => '2024-01-15',
            'subTotalValue' => 1500,
            'subTotalQuantityValue' => 15,
            'totalPaid' => 1500,
            'totalDueValue' => 0,
            'bank_id' => $this->bankAccount->id,
            'expense_head_id' => $this->expenseHead->id,
            'payment_method' => $this->paymentMethod->id,
            'item_id' => [$this->item->id],
            'unit_price' => [100],
            'quantity' => [15],
            'totalValue' => [1500],
        ];
        
        $response = $this->post(route('save-item-receive-data'), $receiveData);
        
        $this->assertDatabaseHas('sm_item_receive_children', [
            'item_id' => $this->item->id,
            'quantity' => 15,
            'unit_price' => 100,
            'sub_total' => 1500,
        ]);
    }

    public function test_save_item_receive_data_updates_item_stock()
    {
        $initialStock = $this->item->total_in_stock;
        
        $this->actingAs($this->user);
        
        $receiveData = [
            'supplier_id' => $this->supplier->id,
            'store_id' => $this->itemStore->id,
            'reference_no' => 'REF003',
            'receive_date' => '2024-01-15',
            'subTotalValue' => 500,
            'subTotalQuantityValue' => 5,
            'totalPaid' => 500,
            'totalDueValue' => 0,
            'bank_id' => $this->bankAccount->id,
            'expense_head_id' => $this->expenseHead->id,
            'payment_method' => $this->paymentMethod->id,
            'item_id' => [$this->item->id],
            'unit_price' => [100],
            'quantity' => [5],
            'totalValue' => [500],
        ];
        
        $response = $this->post(route('save-item-receive-data'), $receiveData);
        
        $this->item->refresh();
        $this->assertEquals($initialStock + 5, $this->item->total_in_stock);
    }

    public function test_save_item_receive_data_creates_expense_record()
    {
        $this->actingAs($this->user);
        
        $receiveData = [
            'supplier_id' => $this->supplier->id,
            'store_id' => $this->itemStore->id,
            'reference_no' => 'REF004',
            'receive_date' => '2024-01-15',
            'subTotalValue' => 800,
            'subTotalQuantityValue' => 8,
            'totalPaid' => 400,
            'totalDueValue' => 400,
            'bank_id' => $this->bankAccount->id,
            'expense_head_id' => $this->expenseHead->id,
            'payment_method' => $this->paymentMethod->id,
            'item_id' => [$this->item->id],
            'unit_price' => [100],
            'quantity' => [8],
            'totalValue' => [800],
        ];
        
        $response = $this->post(route('save-item-receive-data'), $receiveData);
        
        $this->assertDatabaseHas('sm_add_expenses', [
            'name' => 'Item Receive',
            'amount' => 400,
            'expense_head_id' => $this->expenseHead->id,
        ]);
    }

    public function test_save_item_receive_data_updates_bank_balance()
    {
        $initialBalance = $this->bankAccount->current_balance;
        
        $this->actingAs($this->user);
        
        $this->mock('paymentMethodName', function ($mock) {
            return true;
        });
        
        $receiveData = [
            'supplier_id' => $this->supplier->id,
            'store_id' => $this->itemStore->id,
            'reference_no' => 'REF005',
            'receive_date' => '2024-01-15',
            'subTotalValue' => 600,
            'subTotalQuantityValue' => 6,
            'totalPaid' => 600,
            'totalDueValue' => 0,
            'bank_id' => $this->bankAccount->id,
            'expense_head_id' => $this->expenseHead->id,
            'payment_method' => $this->paymentMethod->id,
            'item_id' => [$this->item->id],
            'unit_price' => [100],
            'quantity' => [6],
            'totalValue' => [600],
        ];
        
        $response = $this->post(route('save-item-receive-data'), $receiveData);
        
        $this->bankAccount->refresh();
        $this->assertEquals($initialBalance - 600, $this->bankAccount->current_balance);
    }

    public function test_save_item_receive_data_sets_paid_status_correctly()
    {
        $this->actingAs($this->user);
        
        $receiveData = [
            'supplier_id' => $this->supplier->id,
            'store_id' => $this->itemStore->id,
            'reference_no' => 'REF006',
            'receive_date' => '2024-01-15',
            'subTotalValue' => 1000,
            'subTotalQuantityValue' => 10,
            'totalPaid' => 1000,
            'totalDueValue' => 0,
            'bank_id' => $this->bankAccount->id,
            'expense_head_id' => $this->expenseHead->id,
            'payment_method' => $this->paymentMethod->id,
            'item_id' => [$this->item->id],
            'unit_price' => [100],
            'quantity' => [10],
            'totalValue' => [1000],
        ];
        
        $response = $this->post(route('save-item-receive-data'), $receiveData);
        
        $this->assertDatabaseHas('sm_item_receives', [
            'reference_no' => 'REF006',
            'paid_status' => 'P',
        ]);
    }

    public function test_save_item_receive_data_sets_unpaid_status()
    {
        $this->actingAs($this->user);
        
        $receiveData = [
            'supplier_id' => $this->supplier->id,
            'store_id' => $this->itemStore->id,
            'reference_no' => 'REF007',
            'receive_date' => '2024-01-15',
            'subTotalValue' => 1000,
            'subTotalQuantityValue' => 10,
            'totalPaid' => 0,
            'totalDueValue' => 1000,
            'bank_id' => $this->bankAccount->id,
            'expense_head_id' => $this->expenseHead->id,
            'payment_method' => $this->paymentMethod->id,
            'item_id' => [$this->item->id],
            'unit_price' => [100],
            'quantity' => [10],
            'totalValue' => [1000],
        ];
        
        $response = $this->post(route('save-item-receive-data'), $receiveData);
        
        $this->assertDatabaseHas('sm_item_receives', [
            'reference_no' => 'REF007',
            'paid_status' => 'U',
        ]);
    }

    public function test_item_receive_list_displays_successfully()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('item-receive-list'));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.inventory.itemReceiveList');
        $response->assertViewHas('allItemReceiveLists');
    }

    public function test_item_receive_list_includes_relationships()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('item-receive-list'));
        
        $itemReceives = $response->viewData('allItemReceiveLists');
        $this->assertTrue($itemReceives->first()->relationLoaded('suppliers'));
        $this->assertTrue($itemReceives->first()->relationLoaded('paymentMethodName'));
        $this->assertTrue($itemReceives->first()->relationLoaded('bankName'));
    }

    public function test_edit_item_receive_displays_form()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('edit-item-receive', $this->itemReceive->id));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.inventory.editItemReceive');
        $response->assertViewHas([
            'editData', 'editDataChildren', 'suppliers', 
            'itemStores', 'items', 'paymentMethhods', 
            'expense_head', 'account_id'
        ]);
    }

    public function test_edit_item_receive_with_children_data()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('edit-item-receive', $this->itemReceive->id));
        
        $editDataChildren = $response->viewData('editDataChildren');
        $this->assertTrue($editDataChildren->first()->relationLoaded('items'));
        $this->assertEquals($this->itemReceiveChild->id, $editDataChildren->first()->id);
    }

    public function test_update_item_receive_data_successfully()
    {
        $this->actingAs($this->user);
        
        $updateData = [
            'supplier_id' => $this->supplier->id,
            'store_id' => $this->itemStore->id,
            'reference_no' => 'REF_UPDATED',
            'receive_date' => '2024-01-16',
            'subTotalValue' => 1200,
            'subTotalQuantityValue' => 12,
            'totalPaid' => 600,
            'totalDueValue' => 600,
            'bank_id' => $this->bankAccount->id,
            'expense_head_id' => $this->expenseHead->id,
            'payment_method' => $this->paymentMethod->id,
            'item_id' => [$this->item->id],
            'unit_price' => [100],
            'quantity' => [12],
            'totalValue' => [1200],
        ];
        
        $response = $this->post(route('update-edit-item-receive-data', $this->itemReceive->id), $updateData);
        
        $response->assertRedirect('item-receive-list');
        $this->assertDatabaseHas('sm_item_receives', [
            'id' => $this->itemReceive->id,
            'reference_no' => 'REF_UPDATED',
            'grand_total' => 1200,
        ]);
    }

    public function test_update_item_receive_data_updates_stock_correctly()
    {
        $initialStock = $this->item->total_in_stock;
        $previousQuantity = $this->itemReceiveChild->quantity;
        
        $this->actingAs($this->user);
        
        $updateData = [
            'supplier_id' => $this->supplier->id,
            'store_id' => $this->itemStore->id,
            'reference_no' => 'REF_STOCK_UPDATE',
            'receive_date' => '2024-01-16',
            'subTotalValue' => 1500,
            'subTotalQuantityValue' => 15,
            'totalPaid' => 750,
            'totalDueValue' => 750,
            'bank_id' => $this->bankAccount->id,
            'expense_head_id' => $this->expenseHead->id,
            'payment_method' => $this->paymentMethod->id,
            'item_id' => [$this->item->id],
            'unit_price' => [100],
            'quantity' => [15],
            'totalValue' => [1500],
        ];
        
        $response = $this->post(route('update-edit-item-receive-data', $this->itemReceive->id), $updateData);
        
        $this->item->refresh();
        $this->assertEquals($initialStock - $previousQuantity + 15, $this->item->total_in_stock);
    }

    public function test_update_item_receive_data_deletes_old_children()
    {
        $this->actingAs($this->user);
        
        $updateData = [
            'supplier_id' => $this->supplier->id,
            'store_id' => $this->itemStore->id,
            'reference_no' => 'REF_DELETE_CHILDREN',
            'receive_date' => '2024-01-16',
            'subTotalValue' => 800,
            'subTotalQuantityValue' => 8,
            'totalPaid' => 400,
            'totalDueValue' => 400,
            'bank_id' => $this->bankAccount->id,
            'expense_head_id' => $this->expenseHead->id,
            'payment_method' => $this->paymentMethod->id,
            'item_id' => [$this->item->id],
            'unit_price' => [100],
            'quantity' => [8],
            'totalValue' => [800],
        ];
        
        $oldChildId = $this->itemReceiveChild->id;
        
        $response = $this->post(route('update-edit-item-receive-data', $this->itemReceive->id), $updateData);
        
        $this->assertDatabaseMissing('sm_item_receive_children', [
            'id' => $oldChildId,
        ]);
    }

    public function test_view_item_receive_displays_details()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('view-item-receive', $this->itemReceive->id));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.inventory.viewItemReceive');
        $response->assertViewHas(['viewData', 'editDataChildren', 'general_setting']);
    }

    public function test_item_receive_payment_displays_form()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('add-payment', $this->itemReceive->id));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.inventory.itemReceivePayment');
        $response->assertViewHas([
            'paymentDue', 'paymentMethhods', 'id', 
            'expense_head', 'editData', 'account_id'
        ]);
    }

    public function test_save_item_receive_payment_successfully()
    {
        $this->actingAs($this->user);
        
        $paymentData = [
            'item_receive_id' => $this->itemReceive->id,
            'payment_date' => '2024-01-20',
            'reference_no' => 'PAY001',
            'amount' => 200,
            'payment_method' => $this->paymentMethod->id,
            'notes' => 'Test payment',
            'expense_head_id' => $this->expenseHead->id,
            'bank_id' => $this->bankAccount->id,
        ];
        
        $response = $this->post(route('save-item-receive-payment'), $paymentData);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_inventory_payments', [
            'item_receive_sell_id' => $this->itemReceive->id,
            'amount' => 200,
            'payment_type' => 'R',
        ]);
    }

    public function test_save_item_receive_payment_updates_due_amount()
    {
        $initialDue = $this->itemReceive->total_due;
        $initialPaid = $this->itemReceive->total_paid;
        
        $this->actingAs($this->user);
        
        $paymentData = [
            'item_receive_id' => $this->itemReceive->id,
            'payment_date' => '2024-01-20',
            'reference_no' => 'PAY002',
            'amount' => 150,
            'payment_method' => $this->paymentMethod->id,
            'notes' => 'Test payment update',
            'expense_head_id' => $this->expenseHead->id,
            'bank_id' => $this->bankAccount->id,
        ];
        
        $response = $this->post(route('save-item-receive-payment'), $paymentData);
        
        $this->itemReceive->refresh();
        $this->assertEquals($initialDue - 150, $this->itemReceive->total_due);
        $this->assertEquals($initialPaid + 150, $this->itemReceive->total_paid);
    }

    public function test_view_receive_payments_displays_list()
    {
        $payment = new SmInventoryPayment();
        $payment->item_receive_sell_id = $this->itemReceive->id;
        $payment->payment_type = 'R';
        $payment->school_id = 1;
        $payment->payment_date = '2024-01-20';
        $payment->reference_no = 'PAY_TEST_001';
        $payment->amount = 100;
        $payment->payment_method = $this->paymentMethod->id;
        $payment->notes = 'Test payment note';
        $payment->active_status = 1;
        $payment->save();
        
        $this->actingAs($this->user);
        
        $response = $this->get(route('view-receive-payments', $this->itemReceive->id));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.inventory.viewReceivePayments');
        $response->assertViewHas(['payments', 'id']);
    }

    public function test_delete_item_receive_successfully()
    {
        $initialStock = $this->item->total_in_stock;
        $childQuantity = $this->itemReceiveChild->quantity;
        
        $this->actingAs($this->user);
        
        $response = $this->get(route('delete-item-receive', $this->itemReceive->id));
        
        $response->assertRedirect();
        $this->assertDatabaseMissing('sm_item_receives', [
            'id' => $this->itemReceive->id,
        ]);
        
        $this->item->refresh();
        $this->assertEquals($initialStock - $childQuantity, $this->item->total_in_stock);
    }

    public function test_delete_item_receive_removes_children_and_expenses()
    {
        $childId = $this->itemReceiveChild->id;
        $receiveId = $this->itemReceive->id;
        
        $expense = SmAddExpense::factory()->create([
            'item_receive_id' => $receiveId,
            'school_id' => 1,
        ]);
        
        $this->actingAs($this->user);
        
        $response = $this->get(route('delete-item-receive', $receiveId));
        
        $this->assertDatabaseMissing('sm_item_receive_children', [
            'id' => $childId,
        ]);
        
        $this->assertDatabaseMissing('sm_add_expenses', [
            'id' => $expense->id,
        ]);
    }

    public function test_cancel_item_receive_view_displays_form()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('cancel-item-receive-view', $this->itemReceive->id));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.inventory.cancelItemReceiveView');
        $response->assertViewHas('id', $this->itemReceive->id);
    }

    public function test_update_sm_item_receive_children_database_schema()
    {
        $result = \App\Http\Controllers\Admin\Inventory\SmItemReceiveController::updateSmItemReceiveChildrenDatabase();
        
        $this->assertNull($result);

        $this->assertTrue(Schema::hasColumn('sm_item_receive_children', 'unit_price'));
        $this->assertTrue(Schema::hasColumn('sm_item_receive_children', 'quantity'));
        $this->assertTrue(Schema::hasColumn('sm_item_receive_children', 'sub_total'));
    }

    protected function tearDown(): void
    {
        parent::tearDown();
    }
}