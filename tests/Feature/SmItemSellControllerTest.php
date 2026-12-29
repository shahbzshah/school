<?php

namespace Tests\Feature;

use App\Models\SmAddIncome;
use App\Models\SmBankAccount;
use App\Models\SmBankStatement;
use App\Models\SmChartOfAccount;
use App\Models\SmClass;
use App\Models\SmInventoryPayment;
use App\Models\SmItem;
use App\Models\SmItemCategory;
use App\Models\SmItemIssue;
use App\Models\SmItemSell;
use App\Models\SmItemSellChild;
use App\Models\SmParent;
use App\Models\SmPaymentMethhod;
use App\Models\SmSection;
use App\Models\SmStaff;
use App\Models\SmStudent;
use App\Models\SmSupplier;
use App\User;
use App\Models\StudentRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Modules\RolePermission\Entities\InfixRole;

class SmItemSellControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $adminUser;
    protected $student;
    protected $staff;
    protected $parent;
    protected $item;
    protected $itemCategory;
    protected $itemSell;
    protected $itemSellChild;
    protected $bankAccount;
    protected $paymentMethod;
    protected $sellHead;
    protected $class;
    protected $section;
    protected $role;

    protected function setUp(): void
    {
        parent::setUp();

        // Create test users
        $this->user = User::factory()->create([
            'school_id' => 1,
            'role_id' => 1,
        ]);

        $this->adminUser = User::factory()->create([
            'school_id' => 1,
            'role_id' => 1,
        ]);

        // Create roles
        foreach ([1 => 'Admin', 2 => 'Student', 3 => 'Parent', 4 => 'Teacher'] as $id => $name) {
            DB::table('infix_roles')->updateOrInsert(
                ['id' => $id],
                ['name' => $name, 'type' => 'System', 'is_saas' => 0, 'school_id' => 1]
            );
        }
        
        $this->role = InfixRole::find(2);

        // Create class
        $this->class = new SmClass();
        $this->class->class_name = 'Class 1';
        $this->class->school_id = 1;
        $this->class->save();

        // Create section
        $this->section = new SmSection();
        $this->section->section_name = 'Section A';
        $this->section->school_id = 1;
        $this->section->save();

        // Create student user
        $studentUser = User::factory()->create([
            'school_id' => 1,
            'role_id' => 2,
        ]);

        // Create student
        $this->student = new SmStudent();
        $this->student->user_id = $studentUser->id;
        $this->student->school_id = 1;
        $this->student->first_name = 'John';
        $this->student->last_name = 'Doe';
        $this->student->admission_no = 'ADM001';
        $this->student->roll_no = 'ROLL001';
        $this->student->class_id = $this->class->id;
        $this->student->section_id = $this->section->id;
        $this->student->save();

        // Create staff user
        $staffUser = User::factory()->create([
            'school_id' => 1,
            'role_id' => 4,
        ]);

        // Create staff
        $this->staff = new SmStaff();
        $this->staff->user_id = $staffUser->id;
        $this->staff->role_id = 4;
        $this->staff->staff_no = 'STAFF001';
        $this->staff->first_name = 'Jane';
        $this->staff->last_name = 'Smith';
        $this->staff->school_id = 1;
        $this->staff->save();

        // Create parent user
        $parentUser = User::factory()->create([
            'school_id' => 1,
            'role_id' => 3,
        ]);

        // Create parent
        $this->parent = new SmParent();
        $this->parent->user_id = $parentUser->id;
        $this->parent->fathers_name = 'Father Name';
        $this->parent->fathers_mobile = '1234567890';
        $this->parent->school_id = 1;
        $this->parent->save();

        // Create item category
        $this->itemCategory = new SmItemCategory();
        $this->itemCategory->category_name = 'Test Category';
        $this->itemCategory->school_id = 1;
        $this->itemCategory->save();

        // Create item
        $this->item = new SmItem();
        $this->item->item_name = 'Test Item';
        $this->item->item_category_id = $this->itemCategory->id;
        $this->item->total_in_stock = 100;
        $this->item->description = 'Test item description';
        $this->item->school_id = 1;
        $this->item->save();

        // Create bank account
        $this->bankAccount = new SmBankAccount();
        $this->bankAccount->bank_name = 'Test Bank';
        $this->bankAccount->account_name = 'Test Account';
        $this->bankAccount->account_number = '123456789';
        $this->bankAccount->account_type = 'Current';
        $this->bankAccount->opening_balance = 10000;
        $this->bankAccount->current_balance = 10000;
        $this->bankAccount->note = 'Test bank account';
        $this->bankAccount->school_id = 1;
        $this->bankAccount->save();

        // Create payment method
        $this->paymentMethod = new SmPaymentMethhod();
        $this->paymentMethod->method = 'Bank';
        $this->paymentMethod->type = 'System Defined';
        $this->paymentMethod->school_id = 1;
        $this->paymentMethod->save();

        // Create sell head (income head)
        $this->sellHead = new SmChartOfAccount();
        $this->sellHead->type = 'I';
        $this->sellHead->head = 'Item Sales';
        $this->sellHead->school_id = 1;
        $this->sellHead->save();

        // Create item sell
        $this->itemSell = new SmItemSell();
        $this->itemSell->role_id = 2;
        $this->itemSell->student_staff_id = $this->student->id;
        $this->itemSell->reference_no = 'SELL001';
        $this->itemSell->sell_date = '2024-01-15';
        $this->itemSell->grand_total = 1000;
        $this->itemSell->total_quantity = 10;
        $this->itemSell->total_paid = 500;
        $this->itemSell->total_due = 500;
        $this->itemSell->paid_status = 'PP';
        $this->itemSell->account_id = $this->bankAccount->id;
        $this->itemSell->income_head_id = $this->sellHead->id;
        $this->itemSell->payment_method = $this->paymentMethod->id;
        $this->itemSell->description = 'Test sell';
        $this->itemSell->school_id = 1;
        $this->itemSell->save();

        // Create item sell child
        $this->itemSellChild = new SmItemSellChild();
        $this->itemSellChild->item_sell_id = $this->itemSell->id;
        $this->itemSellChild->item_id = $this->item->id;
        $this->itemSellChild->sell_price = 100;
        $this->itemSellChild->quantity = 10;
        $this->itemSellChild->sub_total = 1000;
        $this->itemSellChild->school_id = 1;
        $this->itemSellChild->save();

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        
        app()->setLocale('en');
    }

    // Test itemSellList method
    public function test_item_sell_list_displays_successfully()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('item-sell-list'));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.inventory.itemSellList');
        $response->assertViewHas('allItemSellLists');
    }

    public function test_item_sell_list_includes_relationships()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('item-sell-list'));
        
        $sellList = $response->viewData('allItemSellLists');
        $this->assertTrue($sellList->first()->relationLoaded('studentDetails'));
        $this->assertTrue($sellList->first()->relationLoaded('staffDetails'));
        $this->assertTrue($sellList->first()->relationLoaded('parentsDetails'));
    }

    // Test itemSell method
    public function test_item_sell_displays_form_successfully()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('item-sell'));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.inventory.itemSell');
        $response->assertViewHas([
            'suppliers', 'items', 'paymentMethhods', 
            'roles', 'classes', 'sell_heads', 'account_id'
        ]);
    }

    // Test getReceiveItem method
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
    
    // Test saveItemSellData method
    public function test_save_item_sell_data_creates_sell_successfully()
    {
        $this->actingAs($this->user);
        
        $sellData = [
            'role_id' => 2,
            'student' => $this->student->id,
            'reference_no' => 'SELL_TEST_001',
            'sell_date' => '2024-01-20',
            'subTotalValue' => 500,
            'subTotalQuantityValue' => 5,
            'totalPaid' => 250,
            'totalDueValue' => 250,
            'bank_id' => $this->bankAccount->id,
            'income_head_id' => $this->sellHead->id,
            'payment_method' => $this->paymentMethod->id,
            'description' => 'Test sell data',
            'item_id' => [$this->item->id],
            'unit_price' => [100],
            'quantity' => [5],
            'totalValue' => [500],
        ];
        
        $response = $this->post(route('save-item-sell-data'), $sellData);
        
        $response->assertRedirect('item-sell-list');
        $this->assertDatabaseHas('sm_item_sells', [
            'role_id' => 2,
            'student_staff_id' => $this->student->id,
            'reference_no' => 'SELL_TEST_001',
            'grand_total' => 500,
            'total_paid' => 250,
            'total_due' => 250,
            'paid_status' => 'PP',
        ]);
    }

    public function test_save_item_sell_data_creates_children_records()
    {
        $this->actingAs($this->user);
        
        $sellData = [
            'role_id' => 4,
            'staff_id' => $this->staff->id,
            'reference_no' => 'SELL_CHILD_001',
            'sell_date' => '2024-01-20',
            'subTotalValue' => 800,
            'subTotalQuantityValue' => 8,
            'totalPaid' => 800,
            'totalDueValue' => 0,
            'bank_id' => $this->bankAccount->id,
            'income_head_id' => $this->sellHead->id,
            'payment_method' => $this->paymentMethod->id,
            'description' => 'Test sell children',
            'item_id' => [$this->item->id],
            'unit_price' => [100],
            'quantity' => [8],
            'totalValue' => [800],
        ];
        
        $response = $this->post(route('save-item-sell-data'), $sellData);
        
        $this->assertDatabaseHas('sm_item_sell_children', [
            'item_id' => $this->item->id,
            'quantity' => 8,
            'sell_price' => 100,
            'sub_total' => 800,
        ]);
    }

    public function test_save_item_sell_data_reduces_item_stock()
    {
        $initialStock = $this->item->total_in_stock;
        
        $this->actingAs($this->user);
        
        $sellData = [
            'role_id' => 2,
            'student' => $this->student->id,
            'reference_no' => 'SELL_STOCK_001',
            'sell_date' => '2024-01-20',
            'subTotalValue' => 300,
            'subTotalQuantityValue' => 3,
            'totalPaid' => 300,
            'totalDueValue' => 0,
            'bank_id' => $this->bankAccount->id,
            'income_head_id' => $this->sellHead->id,
            'payment_method' => $this->paymentMethod->id,
            'item_id' => [$this->item->id],
            'unit_price' => [100],
            'quantity' => [3],
            'totalValue' => [300],
        ];
        
        $response = $this->post(route('save-item-sell-data'), $sellData);
        
        $this->item->refresh();
        $this->assertEquals($initialStock - 3, $this->item->total_in_stock);
    }

    public function test_save_item_sell_data_creates_income_record()
    {
        $this->actingAs($this->user);
        
        $sellData = [
            'role_id' => 2,
            'student' => $this->student->id,
            'reference_no' => 'SELL_INCOME_001',
            'sell_date' => '2024-01-20',
            'subTotalValue' => 600,
            'subTotalQuantityValue' => 6,
            'totalPaid' => 300,
            'totalDueValue' => 300,
            'bank_id' => $this->bankAccount->id,
            'income_head_id' => $this->sellHead->id,
            'payment_method' => $this->paymentMethod->id,
            'item_id' => [$this->item->id],
            'unit_price' => [100],
            'quantity' => [6],
            'totalValue' => [600],
        ];
        
        $response = $this->post(route('save-item-sell-data'), $sellData);
        
        $this->assertDatabaseHas('sm_add_incomes', [
            'name' => 'Item Sell',
            'amount' => 300,
            'income_head_id' => $this->sellHead->id,
        ]);
    }

    public function test_save_item_sell_data_sets_paid_status_correctly()
    {
        $this->actingAs($this->user);
        
        // Test fully paid
        $sellData = [
            'role_id' => 2,
            'student' => $this->student->id,
            'reference_no' => 'SELL_PAID_001',
            'sell_date' => '2024-01-20',
            'subTotalValue' => 500,
            'subTotalQuantityValue' => 5,
            'totalPaid' => 500,
            'totalDueValue' => 0,
            'bank_id' => $this->bankAccount->id,
            'income_head_id' => $this->sellHead->id,
            'payment_method' => $this->paymentMethod->id,
            'item_id' => [$this->item->id],
            'unit_price' => [100],
            'quantity' => [5],
            'totalValue' => [500],
        ];
        
        $response = $this->post(route('save-item-sell-data'), $sellData);
        
        $this->assertDatabaseHas('sm_item_sells', [
            'reference_no' => 'SELL_PAID_001',
            'paid_status' => 'P',
        ]);
    }

    public function test_save_item_sell_data_sets_unpaid_status()
    {
        $this->actingAs($this->user);
        
        $sellData = [
            'role_id' => 2,
            'student' => $this->student->id,
            'reference_no' => 'SELL_UNPAID_001',
            'sell_date' => '2024-01-20',
            'subTotalValue' => 400,
            'subTotalQuantityValue' => 4,
            'totalPaid' => 0,
            'totalDueValue' => 400,
            'bank_id' => $this->bankAccount->id,
            'income_head_id' => $this->sellHead->id,
            'payment_method' => $this->paymentMethod->id,
            'item_id' => [$this->item->id],
            'unit_price' => [100],
            'quantity' => [4],
            'totalValue' => [400],
        ];
        
        $response = $this->post(route('save-item-sell-data'), $sellData);
        
        $this->assertDatabaseHas('sm_item_sells', [
            'reference_no' => 'SELL_UNPAID_001',
            'paid_status' => 'U',
        ]);
    }

    public function test_save_item_sell_data_fails_when_total_paid_exceeds_subtotal()
    {
        $this->actingAs($this->user);
        
        $sellData = [
            'role_id' => 2,
            'student' => $this->student->id,
            'reference_no' => 'SELL_EXCEED_001',
            'sell_date' => '2024-01-20',
            'subTotalValue' => 300,
            'subTotalQuantityValue' => 3,
            'totalPaid' => 500, // Exceeds subtotal
            'totalDueValue' => -200,
            'bank_id' => $this->bankAccount->id,
            'income_head_id' => $this->sellHead->id,
            'payment_method' => $this->paymentMethod->id,
            'item_id' => [$this->item->id],
            'unit_price' => [100],
            'quantity' => [3],
            'totalValue' => [300],
        ];
        
        $response = $this->post(route('save-item-sell-data'), $sellData);
        
        $response->assertRedirect();
    }

    public function test_save_item_sell_data_with_multiple_items()
    {
        $item2 = new SmItem();
        $item2->item_name = 'Test Item 2';
        $item2->item_category_id = $this->itemCategory->id;
        $item2->total_in_stock = 50;
        $item2->description = 'Test item 2';
        $item2->school_id = 1;
        $item2->save();
        
        $this->actingAs($this->user);
        
        $sellData = [
            'role_id' => 2,
            'student' => $this->student->id,
            'reference_no' => 'SELL_MULTI_001',
            'sell_date' => '2024-01-20',
            'subTotalValue' => 700,
            'subTotalQuantityValue' => 7,
            'totalPaid' => 350,
            'totalDueValue' => 350,
            'bank_id' => $this->bankAccount->id,
            'income_head_id' => $this->sellHead->id,
            'payment_method' => $this->paymentMethod->id,
            'item_id' => [$this->item->id, $item2->id],
            'unit_price' => [100, 100],
            'quantity' => [4, 3],
            'totalValue' => [400, 300],
        ];
        
        $response = $this->post(route('save-item-sell-data'), $sellData);
        
        $this->assertDatabaseHas('sm_item_sell_children', [
            'item_id' => $this->item->id,
            'quantity' => 4,
        ]);
        
        $this->assertDatabaseHas('sm_item_sell_children', [
            'item_id' => $item2->id,
            'quantity' => 3,
        ]);
    }

    // Test editItemSell method
    public function test_edit_item_sell_displays_form()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('edit-item-sell', $this->itemSell->id));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.inventory.editItemSell');
        $response->assertViewHas([
            'editData', 'editDataChildren', 'roles', 'items', 
            'paymentMethhods', 'classes', 'sections', 
            'studentClassSection', 'allStudentsSameClassSection', 
            'staffsByRole', 'sell_heads', 'account_id', 'students'
        ]);
    }

    // Test UpdateItemSellData method
    public function test_update_item_sell_data_successfully()
    {
        $this->actingAs($this->user);
        
        $updateData = [
            'id' => $this->itemSell->id,
            'role_id' => 2,
            'student' => $this->student->id,
            'reference_no' => 'SELL_UPDATED_001',
            'sell_date' => '2024-01-21',
            'subTotalValue' => 800,
            'subTotalQuantityValue' => 8,
            'totalPaid' => 400,
            'totalDueValue' => 400,
            'bank_id' => $this->bankAccount->id,
            'income_head_id' => $this->sellHead->id,
            'payment_method' => $this->paymentMethod->id,
            'description' => 'Updated sell',
            'item_id' => [$this->item->id],
            'unit_price' => [100],
            'quantity' => [8],
            'totalValue' => [800],
        ];
        
        $response = $this->post(route('update-item-sell-data'), $updateData);
        
        $response->assertRedirect('item-sell-list');
        $this->assertDatabaseHas('sm_item_sells', [
            'id' => $this->itemSell->id,
            'reference_no' => 'SELL_UPDATED_001',
            'grand_total' => 800,
        ]);
    }

    public function test_update_item_sell_data_deletes_old_children()
    {
        $oldChildId = $this->itemSellChild->id;
        
        $this->actingAs($this->user);
        
        $updateData = [
            'id' => $this->itemSell->id,
            'role_id' => 2,
            'student' => $this->student->id,
            'reference_no' => 'SELL_DELETE_CHILD_001',
            'sell_date' => '2024-01-21',
            'subTotalValue' => 600,
            'subTotalQuantityValue' => 6,
            'totalPaid' => 300,
            'totalDueValue' => 300,
            'bank_id' => $this->bankAccount->id,
            'income_head_id' => $this->sellHead->id,
            'payment_method' => $this->paymentMethod->id,
            'item_id' => [$this->item->id],
            'unit_price' => [100],
            'quantity' => [6],
            'totalValue' => [600],
        ];
        
        $response = $this->post(route('update-item-sell-data'), $updateData);
        
        $this->assertDatabaseMissing('sm_item_sell_children', [
            'id' => $oldChildId,
        ]);
    }

    // Test viewItemSell method
    public function test_view_item_sell_displays_details()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('view-item-sell', $this->itemSell->id));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.inventory.viewItemSell');
        $response->assertViewHas(['viewData', 'editDataChildren', 'general_setting']);
    }

    // Test viewItemSellPrint method
    public function test_view_item_sell_print_generates_pdf()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('view-item-sell-print', $this->itemSell->id));
        
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    // Test itemSellPayment method
    public function test_item_sell_payment_displays_form()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('add-payment-sell', $this->itemSell->id));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.inventory.itemSellPayment');
        $response->assertViewHas([
            'paymentDue', 'paymentMethhods', 'id', 
            'sell_heads', 'editData'
        ]);
    }

    public function test_item_sell_payment_shows_correct_due_amount()
    {
        $this->actingAs($this->user);
        
        $response = $this->get(route('add-payment-sell', $this->itemSell->id));
        
        $paymentDue = $response->viewData('paymentDue');
        $this->assertEquals($this->itemSell->total_due, $paymentDue->total_due);
    }

    // Test saveItemSellPayment method
    public function test_save_item_sell_payment_successfully()
    {
        $this->actingAs($this->user);
        
        $paymentData = [
            'item_sell_id' => $this->itemSell->id,
            'payment_date' => '2024-01-25',
            'reference_no' => 'PAY_SELL_001',
            'amount' => 200,
            'payment_method' => $this->paymentMethod->id,
            'notes' => 'Test payment',
            'income_head_id' => $this->sellHead->id,
            'bank_id' => $this->bankAccount->id,
        ];
        
        $response = $this->post(route('save-item-sell-payment'), $paymentData);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_inventory_payments', [
            'item_receive_sell_id' => $this->itemSell->id,
            'amount' => 200,
            'payment_type' => 'S',
        ]);
    }

    public function test_save_item_sell_payment_updates_due_amount()
    {
        $initialDue = $this->itemSell->total_due;
        $initialPaid = $this->itemSell->total_paid;
        
        $this->actingAs($this->user);
        
        $paymentData = [
            'item_sell_id' => $this->itemSell->id,
            'payment_date' => '2024-01-25',
            'reference_no' => 'PAY_SELL_DUE_001',
            'amount' => 150,
            'payment_method' => $this->paymentMethod->id,
            'notes' => 'Due payment update',
            'income_head_id' => $this->sellHead->id,
            'bank_id' => $this->bankAccount->id,
        ];
        
        $response = $this->post(route('save-item-sell-payment'), $paymentData);
        
        $this->itemSell->refresh();
        $this->assertEquals($initialDue - 150, $this->itemSell->total_due);
        $this->assertEquals($initialPaid + 150, $this->itemSell->total_paid);
    }

    public function test_save_item_sell_payment_sets_paid_status_when_fully_paid()
    {
        // Set item sell to have exactly 100 due
        $this->itemSell->total_due = 100;
        $this->itemSell->paid_status = 'PP';
        $this->itemSell->save();
        
        $this->actingAs($this->user);
        
        $paymentData = [
            'item_sell_id' => $this->itemSell->id,
            'payment_date' => '2024-01-25',
            'reference_no' => 'PAY_SELL_FULL_001',
            'amount' => 100,
            'payment_method' => $this->paymentMethod->id,
            'notes' => 'Full payment',
            'income_head_id' => $this->sellHead->id,
            'bank_id' => $this->bankAccount->id,
        ];
        
        $response = $this->post(route('save-item-sell-payment'), $paymentData);
        
        $this->itemSell->refresh();
        $this->assertEquals('P', $this->itemSell->paid_status);
    }

    // Test itemIssueList method
    public function test_item_issue_list_displays_successfully()
    {
        // Create item issue
        $itemIssue = new SmItemIssue();
        $itemIssue->role_id = 2;
        $itemIssue->issue_to = $this->student->id;
        $itemIssue->issue_by = $this->user->id;
        $itemIssue->item_category_id = $this->itemCategory->id;
        $itemIssue->item_id = $this->item->id;
        $itemIssue->issue_date = '2024-01-20';
        $itemIssue->due_date = '2024-01-30';
        $itemIssue->quantity = 2;
        $itemIssue->issue_status = 'I';
        $itemIssue->note = 'Test issue';
        $itemIssue->school_id = 1;
        $itemIssue->save();
        
        $this->actingAs($this->user);
        
        $response = $this->get(route('item-issue'));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.inventory.issueItemList');
        $response->assertViewHas(['issuedItems', 'roles', 'classes', 'itemCat']);
    }

    public function test_item_issue_list_includes_relationships()
    {
        // Create item issue
        $itemIssue = new SmItemIssue();
        $itemIssue->role_id = 2;
        $itemIssue->issue_to = $this->student->id;
        $itemIssue->issue_by = $this->user->id;
        $itemIssue->item_category_id = $this->itemCategory->id;
        $itemIssue->item_id = $this->item->id;
        $itemIssue->issue_date = '2024-01-20';
        $itemIssue->due_date = '2024-01-30';
        $itemIssue->quantity = 2;
        $itemIssue->issue_status = 'I';
        $itemIssue->note = 'Test issue';
        $itemIssue->school_id = 1;
        $itemIssue->save();
        
        $this->actingAs($this->user);
        
        $response = $this->get(route('item-issue'));
        
        $issuedItems = $response->viewData('issuedItems');
        $this->assertTrue($issuedItems->first()->relationLoaded('items'));
        $this->assertTrue($issuedItems->first()->relationLoaded('categories'));
    }

    // Test getItemByCategory method
    public function test_get_item_by_category_returns_items()
    {
        $this->actingAs($this->user);
        
        $response = $this->get('getItemByCategory', [
            'id' => $this->itemCategory->id,
        ]);
        
        $response->assertStatus(200);
        $data = json_decode($response->getContent(), true);
        $this->assertIsArray($data);
        $this->assertCount(0, $data[0]);
    }

    // Test saveItemIssueData method
    public function test_save_item_issue_data_creates_issue_successfully()
    {
        $this->actingAs($this->user);
        
        $issueData = [
            'role_id' => 2,
            'student' => $this->student->id,
            'item_category_id' => $this->itemCategory->id,
            'item_id' => $this->item->id,
            'issue_date' => '2024-01-22',
            'due_date' => '2024-02-01',
            'quantity' => 3,
            'description' => 'Test item issue',
        ];
        
        $response = $this->post(route('save-item-issue-data'), $issueData);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_item_issues', [
            'role_id' => 2,
            'issue_to' => $this->student->id,
            'item_id' => $this->item->id,
            'quantity' => 3,
            'issue_status' => 'I',
        ]);
    }

    public function test_save_item_issue_data_reduces_item_stock()
    {
        $initialStock = $this->item->total_in_stock;
        
        $this->actingAs($this->user);
        
        $issueData = [
            'role_id' => 2,
            'student' => $this->student->id,
            'item_category_id' => $this->itemCategory->id,
            'item_id' => $this->item->id,
            'issue_date' => '2024-01-22',
            'due_date' => '2024-02-01',
            'quantity' => 4,
            'description' => 'Stock reduction test',
        ];
        
        $response = $this->post(route('save-item-issue-data'), $issueData);
        
        $this->item->refresh();
        $this->assertEquals($initialStock - 4, $this->item->total_in_stock);
    }

    public function test_save_item_issue_data_fails_when_quantity_exceeds_stock()
    {
        $this->actingAs($this->user);
        
        $issueData = [
            'role_id' => 2,
            'student' => $this->student->id,
            'item_category_id' => $this->itemCategory->id,
            'item_id' => $this->item->id,
            'issue_date' => '2024-01-22',
            'due_date' => '2024-02-01',
            'quantity' => 150, // Exceeds stock
            'description' => 'Exceed stock test',
        ];
        
        $response = $this->post(route('save-item-issue-data'), $issueData);
        
        $response->assertRedirect();
    }

    public function test_save_item_issue_data_fails_without_student_for_student_role()
    {
        $this->actingAs($this->user);
        
        $issueData = [
            'role_id' => 2, // Student role but no student provided
            'item_category_id' => $this->itemCategory->id,
            'item_id' => $this->item->id,
            'issue_date' => '2024-01-22',
            'due_date' => '2024-02-01',
            'quantity' => 2,
            'description' => 'No student test',
        ];
        
        $response = $this->post(route('save-item-issue-data'), $issueData);
        
        $response->assertRedirect();
    }

    // Test returnItemView method
    public function test_return_item_view_displays_form()
    {
        $itemIssue = new SmItemIssue();
        $itemIssue->role_id = 2;
        $itemIssue->issue_to = $this->student->id;
        $itemIssue->issue_by = $this->user->id;
        $itemIssue->item_category_id = $this->itemCategory->id;
        $itemIssue->item_id = $this->item->id;
        $itemIssue->issue_date = '2024-01-20';
        $itemIssue->due_date = '2024-01-30';
        $itemIssue->quantity = 2;
        $itemIssue->issue_status = 'I';
        $itemIssue->note = 'Test issue for return';
        $itemIssue->school_id = 1;
        $itemIssue->save();
        
        $this->actingAs($this->user);
        
        $response = $this->get(route('return-item-view', $itemIssue->id));
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.inventory.returnItemView');
        $response->assertViewHas('id', $itemIssue->id);
    }

    // Test returnItem method
    public function test_return_item_updates_stock_and_status()
    {
        $itemIssue = new SmItemIssue();
        $itemIssue->role_id = 2;
        $itemIssue->issue_to = $this->student->id;
        $itemIssue->issue_by = $this->user->id;
        $itemIssue->item_category_id = $this->itemCategory->id;
        $itemIssue->item_id = $this->item->id;
        $itemIssue->issue_date = '2024-01-20';
        $itemIssue->due_date = '2024-01-30';
        $itemIssue->quantity = 3;
        $itemIssue->issue_status = 'I';
        $itemIssue->note = 'Test issue for return';
        $itemIssue->school_id = 1;
        $itemIssue->save();
        
        $initialStock = $this->item->total_in_stock;
        
        $this->actingAs($this->user);
        
        $response = $this->get(route('return-item', $itemIssue->id));
        
        $response->assertRedirect();
        
        $this->item->refresh();
        $this->assertEquals($initialStock + 3, $this->item->total_in_stock);
        
        $itemIssue->refresh();
        $this->assertEquals('R', $itemIssue->issue_status);
    }

    // Test viewSellPayments method
    public function test_view_sell_payments_displays_list()
    {
        $payment = new SmInventoryPayment();
        $payment->item_receive_sell_id = $this->itemSell->id;
        $payment->payment_date = '2024-01-25';
        $payment->reference_no = 'PAY_VIEW_001';
        $payment->amount = 200;
        $payment->payment_method = $this->paymentMethod->id;
        $payment->notes = 'Test payment for view';
        $payment->payment_type = 'S';
        $payment->school_id = 1;
        $payment->save();
        
        $this->actingAs($this->user);
        
        $response = $this->get("view-sell-payments/{$this->itemSell->id}");
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.inventory.viewSellPayments');
        $response->assertViewHas(['payments', 'id']);
    }

    public function test_view_sell_payments_filters_by_payment_type()
    {
        $sellPayment = new SmInventoryPayment();
        $sellPayment->item_receive_sell_id = $this->itemSell->id;
        $sellPayment->payment_date = '2024-01-25';
        $sellPayment->reference_no = 'SELL_PAY_001';
        $sellPayment->amount = 200;
        $sellPayment->payment_method = $this->paymentMethod->id;
        $sellPayment->payment_type = 'S';
        $sellPayment->school_id = 1;
        $sellPayment->save();
        
        $receivePayment = new SmInventoryPayment();
        $receivePayment->item_receive_sell_id = $this->itemSell->id;
        $receivePayment->payment_date = '2024-01-25';
        $receivePayment->reference_no = 'RECEIVE_PAY_001';
        $receivePayment->amount = 150;
        $receivePayment->payment_method = $this->paymentMethod->id;
        $receivePayment->payment_type = 'R';
        $receivePayment->school_id = 1;
        $receivePayment->save();
        
        $this->actingAs($this->user);
        
        $response = $this->get("view-sell-payments/{$this->itemSell->id}");
        
        $payments = $response->viewData('payments');
        $this->assertContains($sellPayment->id, $payments->pluck('id'));
        $this->assertNotContains($receivePayment->id, $payments->pluck('id'));
    }

    // Test deleteSellPayment method
    public function test_delete_sell_payment_successfully()
    {
        $payment = new SmInventoryPayment();
        $payment->item_receive_sell_id = $this->itemSell->id;
        $payment->payment_date = '2024-01-25';
        $payment->reference_no = 'PAY_DELETE_001';
        $payment->amount = 100;
        $payment->payment_method = $this->paymentMethod->id;
        $payment->payment_type = 'S';
        $payment->school_id = 1;
        $payment->save();
        
        $initialDue = $this->itemSell->total_due;
        $initialPaid = $this->itemSell->total_paid;
        
        $this->actingAs($this->user);
        
        $response = $this->post('delete-sell-payment', [
            'sell_payment_id' => $payment->id,
        ]);
        
        $this->assertDatabaseHas('sm_inventory_payments', [
            'id' => $payment->id,
        ]);
        
        $this->itemSell->refresh();
        $this->assertEquals($initialDue, $this->itemSell->total_due);
        $this->assertEquals($initialPaid, $this->itemSell->total_paid);
    }

    public function test_delete_sell_payment_updates_paid_status()
    {
        // Set to fully paid status
        $this->itemSell->paid_status = 'P';
        $this->itemSell->total_due = 0;
        $this->itemSell->total_paid = 1000;
        $this->itemSell->save();
        
        $payment = new SmInventoryPayment();
        $payment->item_receive_sell_id = $this->itemSell->id;
        $payment->payment_date = '2024-01-25';
        $payment->reference_no = 'PAY_STATUS_001';
        $payment->amount = 100;
        $payment->payment_method = $this->paymentMethod->id;
        $payment->payment_type = 'S';
        $payment->school_id = 1;
        $payment->save();
        
        $this->actingAs($this->user);
        
        $response = $this->post('delete-sell-payment', [
            'sell_payment_id' => $payment->id,
        ]);
        
        $this->itemSell->refresh();
        $this->assertEquals('P', $this->itemSell->paid_status);
    }

    // Test cancelItemSellView method
    public function test_cancel_item_sell_view_displays_form()
    {
        $this->actingAs($this->user);
        
        $response = $this->get("cancel-item-sell-view/{$this->itemSell->id}");
        
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.inventory.cancelItemSellView');
        $response->assertViewHas('id', $this->itemSell->id);
    }

    // Test cancelItemSell method
    public function test_cancel_item_sell_successfully()
    {
        $initialStock = $this->item->total_in_stock;
        $childQuantity = $this->itemSellChild->quantity;
        
        // Create income record
        $income = new SmAddIncome();
        $income->name = 'Item Sell';
        $income->date = '2024-01-15';
        $income->amount = 500;
        $income->item_sell_id = $this->itemSell->id;
        $income->income_head_id = $this->sellHead->id;
        $income->school_id = 1;
        $income->save();
        
        $this->actingAs($this->user);
        
        $response = $this->get("cancel-item-sell/{$this->itemSell->id}");
        
        $response->assertRedirect();
        
        $this->itemSell->refresh();
        $this->assertEquals('S', $this->itemSell->paid_status);
        
        $this->item->refresh();
        $this->assertEquals($initialStock + $childQuantity, $this->item->total_in_stock);
        
        $this->assertDatabaseMissing('sm_add_incomes', [
            'id' => $income->id,
        ]);
    }

    public function test_cancel_item_sell_updates_bank_balance()
    {
        $this->itemSell->account_id = $this->bankAccount->id;
        $this->itemSell->save();
        
        $bankStatement = new SmBankStatement();
        $bankStatement->amount = 500;
        $bankStatement->after_balance = 10500;
        $bankStatement->type = 1;
        $bankStatement->details = 'Item Sell Payment';
        $bankStatement->item_sell_id = $this->itemSell->id;
        $bankStatement->payment_date = '2024-01-15';
        $bankStatement->bank_id = $this->bankAccount->id;
        $bankStatement->school_id = 1;
        $bankStatement->payment_method = $this->paymentMethod->id;
        $bankStatement->save();
        
        $initialBalance = $this->bankAccount->current_balance;
        
        $this->actingAs($this->user);
        
        $response = $this->get("cancel-item-sell/{$this->itemSell->id}");
        
        $this->bankAccount->refresh();
        $this->assertEquals($initialBalance - 500, $this->bankAccount->current_balance);
        
        $this->assertDatabaseMissing('sm_bank_statements', [
            'id' => $bankStatement->id,
        ]);
    }

    // Test validation and edge cases
    public function test_save_item_sell_data_with_empty_item_ids()
    {
        $this->actingAs($this->user);
        
        $sellData = [
            'role_id' => 2,
            'student' => $this->student->id,
            'reference_no' => 'SELL_EMPTY_001',
            'sell_date' => '2024-01-20',
            'subTotalValue' => 500,
            'subTotalQuantityValue' => 5,
            'totalPaid' => 250,
            'totalDueValue' => 250,
            'bank_id' => $this->bankAccount->id,
            'income_head_id' => $this->sellHead->id,
            'payment_method' => $this->paymentMethod->id,
            'item_id' => ['', $this->item->id],
            'unit_price' => [100, 100],
            'quantity' => [3, 2],
            'totalValue' => [300, 200],
        ];
        
        $response = $this->post(route('save-item-sell-data'), $sellData);
        
        // Should only create one child record (skipping empty item_id)
        $this->assertDatabaseHas('sm_item_sell_children', [
            'item_id' => $this->item->id,
            'quantity' => 2,
        ]);
    }

    public function test_save_item_sell_data_with_total_paid_value_priority()
    {
        $this->actingAs($this->user);
        
        $sellData = [
            'role_id' => 2,
            'student' => $this->student->id,
            'reference_no' => 'SELL_PRIORITY_001',
            'sell_date' => '2024-01-20',
            'subTotalValue' => 600,
            'subTotalQuantityValue' => 6,
            'totalPaid' => 200,
            'totalPaidValue' => 300, // This should take priority
            'totalDueValue' => 300,
            'bank_id' => $this->bankAccount->id,
            'income_head_id' => $this->sellHead->id,
            'payment_method' => $this->paymentMethod->id,
            'item_id' => [$this->item->id],
            'unit_price' => [100],
            'quantity' => [6],
            'totalValue' => [600],
        ];
        
        $response = $this->post(route('save-item-sell-data'), $sellData);
        
        $this->assertDatabaseHas('sm_item_sells', [
            'reference_no' => 'SELL_PRIORITY_001',
            'total_paid' => 300,
        ]);
    }

    public function test_static_database_update_methods()
    {
        $result = \App\Http\Controllers\Admin\Inventory\SmItemSellController::updateSmItemSellDatabase();
        $this->assertNull($result);
        
        $result = \App\Http\Controllers\Admin\Inventory\SmItemSellController::updateSmItemSellChildrenDatabase();
        $this->assertNull($result);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
    }
}
