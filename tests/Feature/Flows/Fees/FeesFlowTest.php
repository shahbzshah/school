<?php

namespace Tests\Feature\Flows\Fees;

use App\Models\SmClass;
use App\Models\SmFeesDiscount;
use App\Models\SmFeesGroup;
use App\Models\SmFeesMaster;
use App\Models\SmFeesType;
use App\Models\SmParent;
use App\Models\SmSection;
use App\Models\SmStudent;
use App\Models\StudentRecord;
use App\User;
use Illuminate\Support\Facades\DB;
use Modules\Fees\Entities\FmFeesGroup;
use Modules\Fees\Entities\FmFeesInvoice;
use Modules\Fees\Entities\FmFeesInvoiceChield;
use Modules\Fees\Entities\FmFeesInvoiceSettings;
use Modules\Fees\Entities\FmFeesTransaction;
use Modules\Fees\Entities\FmFeesType;
use Tests\TestCase;

/**
 * Complete Fees flow (settings, core fees, Fees module, panels and API).
 *
 * This file is self-contained and does not modify any existing test file or
 * application code.
 */
class FeesFlowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('en');
    }

    protected function tearDown(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        parent::tearDown();
    }

    // =====================================================================
    // Page visits and authorization
    // =====================================================================

    public function test_core_fees_pages_visit_successfully(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();

        $paths = [
            '/fees-group',
            '/fees-type',
            '/fees-discount',
            '/fees-master',
            '/collect-fees',
            '/search-fees-payment',
            '/search-fees-due',
            '/bank-payment-slip',
            '/fees-statement',
            '/balance-fees-report',
            '/transaction-report',
            '/fine-report',
            '/student-fine-report',
            '/fees-forward',
            '/fees-carry-forward-settings-view',
            '/fees-carry-forward-view',
            '/fees-carry-forward-log-view',
            '/due_fees_login_permission',
            '/directFees/setting',
            '/fees-assign/'.$b['master']->id,
        ];

        foreach ($paths as $path) {
            $this->actingAs($admin)->get($path)->assertOk();
        }
    }

    public function test_fees_module_pages_visit_successfully(): void
    {
        $admin = $this->makeAdmin();
        $this->seedModuleInvoiceSettings();

        $paths = [
            '/fees/fees-group',
            '/fees/fees-type',
            '/fees/fees-invoice-list',
            '/fees/fees-invoice',
            '/fees/fees-invoice-settings',
            '/fees/bank-payment',
            '/fees/due-fees',
            '/fees/fine-report',
            '/fees/payment-report',
            '/fees/balance-report',
            '/fees/waiver-report',
        ];

        foreach ($paths as $path) {
            $this->actingAs($admin)->get($path)->assertOk();
        }
    }

    public function test_guest_cannot_visit_fees_management(): void
    {
        $this->get('/fees-group')->assertRedirect('/login');
        $this->get('/collect-fees')->assertRedirect('/login');
    }

    public function test_non_admin_without_permission_cannot_visit_fees(): void
    {
        $staff = $this->makeUser(5, 'fees-no-permission@infixedu.com');

        $this->actingAs($staff)->get('/fees-group')->assertStatus(403);
    }

    public function test_teacher_with_permission_can_access_fees_group(): void
    {
        $teacher = $this->makeUser(4, 'fees-teacher-allowed@infixedu.com');
        app()->instance('permission', ['fees_group']);

        $this->actingAs($teacher)->get('/fees-group')->assertOk();
    }

    // =====================================================================
    // Core fees CRUD
    // =====================================================================

    public function test_fees_group_can_be_created_and_deleted(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->post('/fees-group-store', [
            'name' => 'Flow Group',
            'description' => 'Flow group description',
        ])->assertRedirect();

        $group = SmFeesGroup::where('name', 'Flow Group')->first();
        $this->assertNotNull($group);
        $this->assertDatabaseHas('sm_fees_groups', [
            'name' => 'Flow Group',
            'school_id' => 1,
        ]);

        $this->actingAs($admin)->post('/fees-group-delete', ['id' => $group->id])->assertRedirect();

        $this->assertDatabaseMissing('sm_fees_groups', ['id' => $group->id]);
    }

    public function test_fees_group_requires_a_name(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post('/fees-group-store', ['description' => 'missing name'])
            ->assertSessionHasErrors('name');
    }

    public function test_fees_type_can_be_created_and_deleted(): void
    {
        $admin = $this->makeAdmin();
        $group = SmFeesGroup::factory()->create(['name' => 'Flow Type Group', 'school_id' => 1, 'academic_id' => 1]);

        $this->actingAs($admin)->post('/fees-type-store', [
            'name' => 'Flow Type',
            'fees_group' => $group->id,
            'description' => 'Flow type description',
        ])->assertRedirect();

        $this->assertDatabaseHas('sm_fees_types', [
            'name' => 'Flow Type',
            'fees_group_id' => $group->id,
            'school_id' => 1,
        ]);

        $type = SmFeesType::where('name', 'Flow Type')->first();

        $this->actingAs($admin)->get('/fees-type-delete/'.$type->id)->assertRedirect();

        $this->assertDatabaseMissing('sm_fees_types', ['id' => $type->id]);
    }

    public function test_fees_type_requires_group_and_name(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post('/fees-type-store', ['description' => 'missing'])
            ->assertSessionHasErrors(['fees_group', 'name']);
    }

    public function test_fees_master_can_be_created(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();

        $group = SmFeesGroup::factory()->create(['name' => 'Flow Master Group', 'school_id' => 1, 'academic_id' => 1]);
        $type = SmFeesType::factory()->create([
            'name' => 'Flow Master Type',
            'fees_group_id' => $group->id,
            'school_id' => 1,
            'academic_id' => 1,
        ]);

        $this->actingAs($admin)->post('/fees-master', [
            'fees_type' => $type->id,
            'fees_group' => $group->id,
            'date' => now()->format('Y-m-d'),
            'amount' => 250,
        ])->assertRedirect();

        $this->assertDatabaseHas('sm_fees_masters', [
            'fees_type_id' => $type->id,
            'amount' => 250,
            'school_id' => 1,
        ]);
    }

    public function test_fees_master_requires_required_fields(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post('/fees-master', [])
            ->assertSessionHasErrors(['fees_type', 'date', 'amount']);
    }

    public function test_fees_discount_can_be_created(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->post('/fees-discount-store', [
            'name' => 'Flow Discount',
            'code' => 'FLOWD',
            'amount' => 10,
            'type' => 'amount',
            'description' => 'Flow discount description',
        ])->assertRedirect();

        $this->assertDatabaseHas('sm_fees_discounts', [
            'name' => 'Flow Discount',
            'code' => 'FLOWD',
            'school_id' => 1,
        ]);
    }

    public function test_fees_discount_requires_required_fields(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post('/fees-discount-store', [])
            ->assertSessionHasErrors(['name', 'code', 'amount', 'type']);
    }

    // =====================================================================
    // Collect fees and search
    // =====================================================================

    public function test_collect_fees_search_returns_students(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();

        $response = $this->actingAs($admin)->post('/collect-fees', [
            'class' => $b['class']->id,
            'section' => $b['section']->id,
            'shift' => 1,
        ]);

        $response->assertOk();
        $response->assertViewIs('backEnd.feesCollection.collect_fees');
        $response->assertViewHas('students');
    }

    public function test_collect_fees_search_without_students_redirects(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();

        $this->actingAs($admin)->post('/collect-fees', [
            'class' => $b['class']->id,
            'section' => 999999,
            'shift' => 1,
        ])->assertRedirect('collect-fees');
    }

    // =====================================================================
    // Fees module settings / group / type
    // =====================================================================

    public function test_fees_invoice_settings_can_be_updated(): void
    {
        $admin = $this->makeAdmin();
        $settings = $this->seedModuleInvoiceSettings();

        $response = $this->actingAs($admin)->post('/fees/fees-invoice-settings-update', [
            'id' => $settings->id,
            'invoicePositions' => '[{"id":"prefix"},{"id":"inv_id"}]',
            'uniqIdStart' => 2000,
            'prefix' => 'FEE',
            'classLimit' => 3,
            'sectionLimit' => 2,
            'admissionLimit' => 5,
            'weaver' => 1,
        ]);

        $response->assertOk()->assertJson(['success']);
        $this->assertDatabaseHas('fm_fees_invoice_settings', [
            'id' => $settings->id,
            'prefix' => 'FEE',
            'uniq_id_start' => 2000,
        ]);
    }

    public function test_fees_module_group_can_be_created(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->post('/fees/fees-group-store', [
            'name' => 'Flow Module Group',
            'description' => 'Module group description',
        ])->assertRedirect(route('fees.fees-group'));

        $this->assertDatabaseHas('fm_fees_groups', [
            'name' => 'Flow Module Group',
            'school_id' => 1,
        ]);
    }

    public function test_fees_module_type_can_be_created(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();

        $this->actingAs($admin)->post('/fees/fees-type-store', [
            'fees_group' => $b['group']->id,
            'name' => 'Flow Module Type',
            'description' => 'Module type description',
        ])->assertRedirect(route('fees.fees-type'));

        $this->assertDatabaseHas('fm_fees_types', [
            'name' => 'Flow Module Type',
            'fees_group_id' => $b['group']->id,
            'school_id' => 1,
        ]);
    }

    // =====================================================================
    // Fees module invoice / payment
    // =====================================================================

    public function test_fees_module_invoice_can_be_created(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();
        $this->seedModuleInvoiceSettings();

        $response = $this->actingAs($admin)->post('/fees/fees-invoice-store', [
            'class' => $b['class']->id,
            'student' => $b['record']->id,
            'create_date' => now()->format('Y-m-d'),
            'due_date' => now()->addDays(5)->format('Y-m-d'),
            'payment_status' => 'full',
            'payment_method' => 'Cash',
            'fees_type' => [$b['moduleType']->id],
            'groups' => [[
                'feesType' => $b['moduleType']->id,
                'amount' => 100,
                'weaver' => 0,
                'sub_total' => 100,
                'note' => 'Invoice note',
                'paid_amount' => 100,
            ]],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('fm_fees_invoices', [
            'class_id' => $b['class']->id,
            'student_id' => $b['student']->id,
            'record_id' => $b['record']->id,
            'school_id' => 1,
        ]);
    }

    public function test_fees_module_invoice_requires_required_fields(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post('/fees/fees-invoice-store', [])
            ->assertSessionHasErrors(['class', 'student', 'create_date', 'due_date', 'payment_status', 'fees_type']);
    }

    public function test_fees_module_payment_can_be_stored(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();
        $this->seedModuleInvoiceSettings();

        $invoice = new FmFeesInvoice();
        $invoice->student_id = $b['student']->id;
        $invoice->record_id = $b['record']->id;
        $invoice->class_id = $b['class']->id;
        $invoice->school_id = 1;
        $invoice->academic_id = 1;
        $invoice->create_date = now();
        $invoice->due_date = now()->addDays(5);
        $invoice->invoice_id = 'FLOW-INV-001';
        $invoice->save();

        $child = new FmFeesInvoiceChield();
        $child->fees_invoice_id = $invoice->id;
        $child->fees_type = $b['moduleType']->id;
        $child->amount = 100;
        $child->sub_total = 100;
        $child->school_id = 1;
        $child->academic_id = 1;
        $child->paid_amount = 0;
        $child->due_amount = 100;
        $child->save();

        $response = $this->actingAs($admin)->post('/fees/fees-payment-store', [
            'invoice_id' => $invoice->id,
            'record_id' => $b['record']->id,
            'student_id' => $b['student']->id,
            'total_paid_amount' => 100,
            'payment_method' => 'Cash',
            'fees_type' => [$b['moduleType']->id],
            'weaver' => [0],
            'due' => [0],
            'paid_amount' => [100],
            'fine' => [0],
            'note' => ['Paid in full'],
            'extraAmount' => [0],
            'add_wallet' => 0,
        ]);

        $response->assertRedirect(route('fees.fees-invoice-list'));
        $this->assertDatabaseHas('fm_fees_transactions', [
            'fees_invoice_id' => $invoice->id,
            'student_id' => $b['student']->id,
            'payment_method' => 'Cash',
            'paid_status' => 'approve',
        ]);
        $this->assertDatabaseHas('fm_fees_invoice_chields', [
            'fees_invoice_id' => $invoice->id,
            'fees_type' => $b['moduleType']->id,
            'paid_amount' => 100,
        ]);
    }

    public function test_bank_payment_slip_can_be_approved(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();

        $transaction = new FmFeesTransaction();
        $transaction->student_id = $b['student']->id;
        $transaction->record_id = $b['record']->id;
        $transaction->school_id = 1;
        $transaction->academic_id = 1;
        $transaction->payment_method = 'Bank';
        $transaction->total_paid_amount = 100;
        $transaction->paid_status = 'pending';
        $transaction->invoice_number = 'FLOW-TXN-001';
        $transaction->save();

        $this->actingAs($admin)->post('/fees/approve-bank-payment', [
            'transcation_id' => $transaction->id,
            'total_paid_amount' => 100,
        ])->assertRedirect();

        $this->assertDatabaseHas('fm_fees_transactions', ['id' => $transaction->id]);
    }

    public function test_bank_payment_slip_can_be_rejected(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();

        $transaction = new FmFeesTransaction();
        $transaction->student_id = $b['student']->id;
        $transaction->record_id = $b['record']->id;
        $transaction->school_id = 1;
        $transaction->academic_id = 1;
        $transaction->payment_method = 'Bank';
        $transaction->total_paid_amount = 100;
        $transaction->paid_status = 'pending';
        $transaction->invoice_number = 'FLOW-TXN-002';
        $transaction->save();

        $this->actingAs($admin)->post('/fees/reject-bank-payment', [
            'transcation_id' => $transaction->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('fm_fees_transactions', ['id' => $transaction->id]);
    }

    // =====================================================================
    // Direct fees settings
    // =====================================================================

    public function test_direct_fees_setting_page_creates_default_settings(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->get('/directFees/setting')->assertOk();

        $this->assertDatabaseHas('direct_fees_settings', ['school_id' => 1]);
        $this->assertDatabaseHas('fees_invoices', ['school_id' => 1]);
        $this->assertDatabaseHas('direct_fees_reminders', ['school_id' => 1]);
    }

    public function test_direct_fees_invoice_settings_can_be_updated(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->post('/directFees/feesInvoiceUpdate', [
            'school_id' => 1,
            'prefix' => 'FLOW_',
            'start_form' => 100,
        ])->assertRedirect();

        $this->assertDatabaseHas('fees_invoices', [
            'school_id' => 1,
            'prefix' => 'FLOW_',
            'start_form' => 100,
        ]);
    }

    public function test_direct_fees_payment_reminder_can_be_saved(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->post('/directFees/paymentReminder', [
            'school_id' => 1,
            'due_date_before' => 7,
            'notification_types' => ['email', 'sms'],
        ])->assertRedirect();

        $this->assertDatabaseHas('direct_fees_reminders', [
            'school_id' => 1,
            'due_date_before' => 7,
        ]);
    }

    // =====================================================================
    // Carry forward
    // =====================================================================

    public function test_fees_forward_search_requires_class(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post('/fees-forward-search', [])
            ->assertSessionHasErrors('class');
    }

    public function test_fees_forward_search_returns_students(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();

        $response = $this->actingAs($admin)->post('/fees-forward-search', [
            'class' => $b['class']->id,
            'section' => $b['section']->id,
        ]);

        $response->assertOk();
        $response->assertViewIs('backEnd.feesCollection.fees_forward');
        $response->assertViewHas('students');
    }

    public function test_fees_forward_store_creates_carry_forward(): void
    {
        $admin = $this->makeAdmin();
        $b = $this->baseData();

        $response = $this->actingAs($admin)->post('/fees-forward-store', [
            'id' => [$b['student']->id],
            'balance' => [$b['student']->id => 100],
            'notes' => [$b['student']->id => 'Carry forward note'],
            'update' => 0,
        ]);

        $response->assertRedirect('fees-forward');
        $this->assertDatabaseHas('sm_fees_carry_forwards', [
            'student_id' => $b['student']->id,
            'balance' => 100,
            'notes' => 'Carry forward note',
        ]);
    }

    // =====================================================================
    // Student / Parent panels
    // =====================================================================

    public function test_student_fees_pages_visit_successfully(): void
    {
        $b = $this->baseData();
        app()->instance('permission', ['student_fees', 'fees.student-fees-list']);

        $this->actingAs($b['user'])->get('/student-fees')->assertOk();
        $this->actingAs($b['user'])->get('/fees/student-fees-list')->assertOk();
    }

    public function test_parent_fees_pages_visit_successfully(): void
    {
        $b = $this->baseData();
        app()->instance('permission', ['parent_fees', 'fees.student-fees-list-parent']);

        $this->actingAs($b['parentUser'])->get('/parent-fees/'.$b['student']->id)->assertOk();
        $this->actingAs($b['parentUser'])->get('/fees/student-fees-list/'.$b['student']->id)->assertOk();
    }

    public function test_student_and_parent_cannot_access_admin_fees_management(): void
    {
        $student = $this->makeUser(2, 'fees-student-denied@infixedu.com');
        $parent = $this->makeUser(3, 'fees-parent-denied@infixedu.com');

        $studentResponse = $this->actingAs($student)->get('/fees-group');
        $parentResponse = $this->actingAs($parent)->get('/fees-group');

        $this->assertNotSame(200, $studentResponse->getStatusCode());
        $this->assertNotSame(200, $parentResponse->getStatusCode());
    }

    // =====================================================================
    // API
    // =====================================================================

    public function test_api_fees_endpoints_require_valid_token(): void
    {
        $this->getJson('/api/v2/student-fees-installment')->assertStatus(401);
    }

    public function test_api_student_can_view_own_fees(): void
    {
        $b = $this->baseData();
        $this->seedModuleInvoiceSettings();

        $token = $b['user']->createToken('FeesFlowTest')->accessToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v2/student-fees?student_id='.$b['student']->id.'&record_id='.$b['record']->id)
            ->assertOk()
            ->assertJson(['success' => true, 'message' => 'Fees invoice list']);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v2/student-fees-installment')
            ->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_api_student_cannot_view_unknown_student_fees(): void
    {
        $b = $this->baseData();
        $token = $b['user']->createToken('FeesFlowIsolation')->accessToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v2/student-fees?student_id=999999&record_id='.$b['record']->id)
            ->assertStatus(404);
    }

    // =====================================================================
    // Helpers
    // =====================================================================

    private function makeAdmin(): User
    {
        return User::factory()->create([
            'full_name' => 'Fees Flow Admin',
            'email' => 'fees-flow-admin@infixedu.com',
            'role_id' => 1,
            'school_id' => 1,
            'is_administrator' => 'yes',
            'active_status' => 1,
            'access_status' => 1,
        ]);
    }

    private function makeUser(int $roleId, string $email): User
    {
        return User::factory()->create([
            'full_name' => 'Fees Flow Role '.$roleId,
            'email' => $email,
            'role_id' => $roleId,
            'school_id' => 1,
            'is_administrator' => 'no',
            'active_status' => 1,
            'access_status' => 1,
        ]);
    }

    private function seedModuleInvoiceSettings(): FmFeesInvoiceSettings
    {
        $settings = new FmFeesInvoiceSettings();
        $settings->school_id = 1;
        $settings->invoice_positions = '[{"id":"prefix"}]';
        $settings->prefix = 'INV';
        $settings->uniq_id_start = 1;
        $settings->class_limit = 2;
        $settings->section_limit = 1;
        $settings->admission_limit = 4;
        $settings->weaver = 1;
        $settings->save();

        return $settings;
    }

    private function baseData(): array
    {
        $class = SmClass::factory()->create(['school_id' => 1, 'academic_id' => 1, 'active_status' => 1]);
        $section = SmSection::factory()->create(['school_id' => 1, 'academic_id' => 1, 'active_status' => 1]);

        DB::table('sm_class_sections')->insert([
            'class_id' => $class->id,
            'section_id' => $section->id,
            'school_id' => 1,
            'academic_id' => 1,
            'active_status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $group = SmFeesGroup::factory()->create([
            'name' => 'Flow Core Group',
            'school_id' => 1,
            'academic_id' => 1,
            'active_status' => 1,
        ]);
        $type = SmFeesType::factory()->create([
            'name' => 'Flow Core Type',
            'fees_group_id' => $group->id,
            'school_id' => 1,
            'academic_id' => 1,
            'active_status' => 1,
        ]);
        $master = SmFeesMaster::factory()->create([
            'fees_type_id' => $type->id,
            'amount' => 100,
            'date' => now()->format('Y-m-d'),
            'school_id' => 1,
            'academic_id' => 1,
            'active_status' => 1,
        ]);

        $moduleGroup = FmFeesGroup::factory()->create([
            'name' => 'Flow Module Group Base',
            'school_id' => 1,
            'academic_id' => 1,
        ]);
        $moduleType = FmFeesType::factory()->create([
            'name' => 'Flow Module Type Base',
            'fees_group_id' => $moduleGroup->id,
            'school_id' => 1,
            'academic_id' => 1,
        ]);

        $parent = SmParent::factory()->create(['school_id' => 1]);
        $user = User::factory()->create([
            'full_name' => 'Fees Flow Student',
            'email' => 'fees-flow-student@infixedu.com',
            'role_id' => 2,
            'school_id' => 1,
            'active_status' => 1,
            'access_status' => 1,
        ]);
        $student = SmStudent::factory()->create([
            'user_id' => $user->id,
            'class_id' => $class->id,
            'section_id' => $section->id,
            'school_id' => 1,
            'academic_id' => 1,
            'parent_id' => $parent->id,
            'active_status' => 1,
        ]);
        $record = StudentRecord::create([
            'student_id' => $student->id,
            'class_id' => $class->id,
            'section_id' => $section->id,
            'shift_id' => 1,
            'school_id' => 1,
            'academic_id' => 1,
            'active_status' => 1,
            'is_promote' => 0,
        ]);

        $parentUser = User::factory()->create([
            'full_name' => 'Fees Flow Parent',
            'email' => 'fees-flow-parent@infixedu.com',
            'role_id' => 3,
            'school_id' => 1,
            'active_status' => 1,
            'access_status' => 1,
        ]);
        $parent->user_id = $parentUser->id;
        $parent->save();

        DB::table('sm_payment_methhods')->insert([
            ['method' => 'Cash', 'school_id' => 1],
            ['method' => 'Bank', 'school_id' => 1],
        ]);

        $carryForwardSettings = new \App\Models\FeesCarryForwardSettings();
        $carryForwardSettings->title = 'Flow Carry Forward';
        $carryForwardSettings->fees_due_days = 15;
        $carryForwardSettings->payment_gateway = 'Cash';
        $carryForwardSettings->school_id = 1;
        $carryForwardSettings->save();

        return compact(
            'class', 'section', 'group', 'type', 'master',
            'moduleGroup', 'moduleType', 'parent', 'parentUser', 'student', 'record', 'user'
        );
    }
}
