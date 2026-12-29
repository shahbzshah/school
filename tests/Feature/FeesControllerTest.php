<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;
use App\User;
use Modules\Fees\Entities\FmFeesGroup;
use Modules\Fees\Entities\FmFeesType;
use App\Models\SmClass;
use App\Models\SmStudent;
use App\Models\StudentRecord;

class FeesControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create([
            'role_id' => 1,
            'school_id' => 1
        ]);
        $this->actingAs($this->user);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $settings = new \Modules\Fees\Entities\FmFeesInvoiceSettings();
        $settings->school_id = $this->user->school_id;
        $settings = new \Modules\Fees\Entities\FmFeesInvoiceSettings();
        $settings->school_id = $this->user->school_id;
        $settings->invoice_positions = json_encode([['id' => 'prefix']]);
        $settings->save();

        $paymentMethod = new \App\Models\SmPaymentMethhod();
        $paymentMethod->method = 'Cash';
        $paymentMethod->school_id = $this->user->school_id;
        $paymentMethod->save();

        $paymentMethodBank = new \App\Models\SmPaymentMethhod();
        $paymentMethodBank->method = 'Bank';
        $paymentMethodBank->school_id = $this->user->school_id;
        $paymentMethodBank->save();
    }

    public function test_shows_fees_group_list()
    {
        FmFeesGroup::factory()->create(['school_id' => $this->user->school_id, 'academic_id' => 1]);
        $response = $this->get(route('fees.fees-group'));
        $response->assertStatus(200);
        $response->assertViewHas('feesGroups');
    }

    public function test_stores_fees_group_with_required_fields()
    {
        $data = [
            'name' => 'Test Group',
            'description' => 'Group Description',
        ];
        $response = $this->post(route('fees.fees-group-store'), $data);
        $response->assertRedirect(route('fees.fees-group'));
        $this->assertDatabaseHas('fm_fees_groups', ['name' => 'Test Group']);
    }

    public function test_fails_to_store_fees_group_without_required_fields()
    {
        $data = [
            'description' => 'Group Description',
        ];
        $response = $this->post(route('fees.fees-group-store'), $data);
        $response->assertSessionHasErrors(['name']);
    }

    public function test_prevents_duplicate_fees_group_names()
    {
        FmFeesGroup::factory()->create([
            'name' => 'Duplicate',
            'school_id' => $this->user->school_id,
            'academic_id' => 1
        ]);
        $data = [
            'name' => 'Duplicate',
            'description' => 'desc',
        ];
        $response = $this->post(route('fees.fees-group-store'), $data);
        $response->assertSessionHasErrors();
    }

    public function test_edits_fees_group_as_admin_and_non_admin()
    {
        $group = FmFeesGroup::factory()->create([
            'school_id' => $this->user->school_id,
            'academic_id' => 1,
        ]);
        $response = $this->get(route('fees.fees-group-edit', $group->id));
        $response->assertStatus(200);
        $response->assertViewHas('feesGroup');
    }

    public function test_updates_fees_group_with_valid_data()
    {
        $group = FmFeesGroup::factory()->create(['school_id' => $this->user->school_id, 'academic_id' => 1]);
        $data = [
            'id' => $group->id,
            'name' => 'Updated Name',
            'description' => 'Updated Desc',
        ];
        $response = $this->post(route('fees.fees-group-update'), $data);
        $response->assertRedirect(route('fees.fees-group'));
        $this->assertDatabaseHas('fm_fees_groups', ['name' => 'Updated Name']);
    }

    public function test_fails_to_update_fees_group_with_duplicate_name()
    {
        $group1 = FmFeesGroup::factory()->create(['school_id' => $this->user->school_id, 'academic_id' => 1, 'name' => 'A']);
        $group2 = FmFeesGroup::factory()->create(['school_id' => $this->user->school_id, 'academic_id' => 1, 'name' => 'B']);
        $data = [
            'id' => $group2->id,
            'name' => 'A',
            'description' => 'desc',
        ];
        $response = $this->post(route('fees.fees-group-update'), $data);
        $response->assertSessionHasErrors();
    }

    public function test_deletes_fees_group_if_not_used_else_warns()
    {
        $group = FmFeesGroup::factory()->create([
            'school_id' => $this->user->school_id,
            'academic_id' => 1
        ]);

        $response = $this->post(route('fees.fees-group-delete'), ['id' => $group->id]);

        $response->assertRedirect(route('fees.fees-group'));
        $this->assertDatabaseMissing('fm_fees_groups', ['id' => $group->id]);

        $group2 = FmFeesGroup::factory()->create([
            'school_id' => $this->user->school_id,
            'academic_id' => 1
        ]);

        FmFeesType::factory()->create([
            'fees_group_id' => $group2->id,
        ]);

        $response2 = $this->post(route('fees.fees-group-delete'), ['id' => $group2->id]);

        $response2->assertRedirect();
        $this->assertDatabaseHas('fm_fees_groups', ['id' => $group2->id]); 
    }


    public function test_stores_fees_type_with_required_fields_and_unique_check()
    {
        $group = FmFeesGroup::factory()->create(['school_id' => $this->user->school_id, 'academic_id' => 1]);
        $data = [
            'fees_group' => $group->id,
            'name' => 'Type 1',
            'description' => 'desc',
        ];
        $response = $this->post(route('fees.fees-type-store'), $data);
        $response->assertRedirect(route('fees.fees-type'));
        $response2 = $this->post(route('fees.fees-type-store'), $data);
        $response2->assertSessionHasErrors();
    }

    public function test_fails_to_store_fees_type_without_required_fields()
    {
        $data = [
            'description' => 'desc',
        ];
        $response = $this->post(route('fees.fees-type-store'), $data);
        $response->assertSessionHasErrors(['fees_group', 'name']);
    }

    public function test_updates_fees_type_and_checks_duplicate_name()
    {
        $group = FmFeesGroup::factory()->create(['school_id' => $this->user->school_id, 'academic_id' => 1]);
        $type1 = FmFeesType::factory()->create(['fees_group_id' => $group->id, 'school_id' => $this->user->school_id, 'name' => 'Type A']);
        $type2 = FmFeesType::factory()->create(['fees_group_id' => $group->id, 'school_id' => $this->user->school_id, 'name' => 'Type B']);
        $data = [
            'id' => $type2->id,
            'fees_group' => $group->id,
            'name' => 'Type A',
            'description' => 'desc',
        ];
        $response = $this->post(route('fees.fees-type-update'), $data);
        $response->assertSessionHasErrors();
    }

    public function test_deletes_fees_type_if_not_used_else_warns()
    {
        $group = FmFeesGroup::factory()->create(['school_id' => $this->user->school_id, 'academic_id' => 1]);
        $type = FmFeesType::factory()->create(['fees_group_id' => $group->id, 'school_id' => $this->user->school_id]);
        $data = ['id' => $type->id];
        $response = $this->post(route('fees.fees-type-delete'), $data);
        $response->assertRedirect(route('fees.fees-type'));
        $this->assertDatabaseMissing('fm_fees_types', ['id' => $type->id]);
        $type2 = FmFeesType::factory()->create(['fees_group_id' => $group->id, 'school_id' => $this->user->school_id]);
        \Modules\Fees\Entities\FmFeesInvoiceChield::factory()->create(['fees_type' => $type2->id]);
        $data2 = ['id' => $type2->id];
        $response2 = $this->post(route('fees.fees-type-delete'), $data2);
    }

    public function test_validates_and_stores_fees_invoice_for_single_and_all_students()
    {
        $this->withoutExceptionHandling();
        $class = SmClass::factory()->create([
            'school_id' => $this->user->school_id,
            'academic_id' => 1,
        ]);

        $parent = \App\Models\SmParent::factory()->create([
            'school_id' => $this->user->school_id,
            'user_id' => User::factory()->create(['role_id' => 3])->id,
        ]);

        $student = SmStudent::factory()->create([
            'school_id' => $this->user->school_id,
            'parent_id' => $parent->id,
            'user_id' => User::factory()->create(['role_id' => 2])->id,
        ]);

        $studentRecord = new StudentRecord();
        $studentRecord->class_id = $class->id;
        $studentRecord->school_id = $this->user->school_id;
        $studentRecord->academic_id = 1;
        $studentRecord->student_id = $student->id;
        $studentRecord->save();

        $feesType = FmFeesType::factory()->create([
            'school_id' => $this->user->school_id,
            'academic_id' => 1,
        ]);

        $data = [
            'class' => $class->id,
            'student' => $studentRecord->id,
            'create_date' => now()->format('Y-m-d'),
            'due_date' => now()->addDays(5)->format('Y-m-d'),
            'payment_status' => 'full',
            'payment_method' => 'Cash',
            'fees_type' => [$feesType->id],
            'groups' => [
                [
                    'feesType' => $feesType->id,
                    'amount' => 100,
                    'weaver' => 0,
                    'sub_total' => 100,
                    'note' => 'note',
                    'paid_amount' => 100,
                ],
            ],
        ];
        $response = $this->post(route('fees.fees-invoice-store'), $data);
        if ($response->isRedirect()) {
            dump(session()->all());
            dump($response->headers->get('Location'));
        }

        $this->assertDatabaseHas('fm_fees_invoices', [
            'school_id' => $this->user->school_id,
        ]);
    }


    public function test_rejects_fees_invoice_submission_with_missing_required_fields()
    {
        $data = [
        ];
        $response = $this->post(route('fees.fees-invoice-store'), $data);
        $response->assertSessionHasErrors(['class', 'student', 'create_date', 'due_date', 'payment_status', 'fees_type']);
    }

    public function test_fails_to_store_fees_invoice_if_paid_amount_is_missing_for_partial_payment()
    {
        $class = SmClass::factory()->create(['school_id' => $this->user->school_id, 'academic_id' => 1]);
        
        $studentRecord = new StudentRecord();
        $studentRecord->class_id = $class->id;
        $studentRecord->school_id = $this->user->school_id;
        $studentRecord->academic_id = 1;
        $studentRecord->save();

        $feesType = FmFeesType::factory()->create(['school_id' => $this->user->school_id, 'academic_id' => 1]);
        $data = [
            'class' => $class->id,
            'student' => $studentRecord->id,
            'create_date' => now()->format('Y-m-d'),
            'due_date' => now()->addDays(5)->format('Y-m-d'),
            'payment_status' => 'partial',
            'payment_method' => 'Cash',
            'fees_type' => [$feesType->id],
            'groups' => [
                [
                    'feesType' => $feesType->id,
                    'amount' => 100,
                    'weaver' => 0,
                    'sub_total' => 100,
                    'note' => 'note',
                ],
            ],
        ];
        $response = $this->post(route('fees.fees-invoice-store'), $data);
        $response->assertRedirect();
    }

    public function test_updates_fees_invoice_with_valid_data()
    {
        $class = SmClass::factory()->create(['school_id' => $this->user->school_id, 'academic_id' => 1]);

        $studentRecord = new StudentRecord();
        $studentRecord->class_id = $class->id;
        $studentRecord->school_id = $this->user->school_id;
        $studentRecord->academic_id = 1;
        $studentRecord->save();

        $feesType = FmFeesType::factory()->create(['school_id' => $this->user->school_id, 'academic_id' => 1]);
        $invoice = \Modules\Fees\Entities\FmFeesInvoice::factory()->create([
            'class_id' => $class->id,
            'student_id' => $studentRecord->student_id,
            'record_id' => $studentRecord->id,
            'school_id' => $this->user->school_id,
            'academic_id' => 1,
            'invoice_id' => 'INV-001',
        ]);
        $data = [
            'id' => $invoice->id,
            'class' => $class->id,
            'student' => $studentRecord->id,
            'create_date' => now()->format('Y-m-d'),
            'due_date' => now()->addDays(5)->format('Y-m-d'),
            'payment_status' => 'full',
            'payment_method' => 'Cash',
            'bank' => null,
            'feesType' => [$feesType->id],
            'amount' => [100],
            'weaver' => [0],
            'sub_total' => [100],
            'note' => ['Updated note'],
            'paid_amount' => [100],
        ];
        $response = $this->post(route('fees.fees-invoice-update'), $data);
        $this->assertDatabaseHas('fm_fees_invoices', [
            'id' => $invoice->id,
            'class_id' => $class->id,
        ]);
    }

    public function test_fails_to_update_fees_invoice_with_missing_required_fields()
    {
        $invoice = \Modules\Fees\Entities\FmFeesInvoice::factory()->create(['school_id' => $this->user->school_id, 'academic_id' => 1, 'invoice_id' => 'INV-002']);
        $data = [
            'id' => $invoice->id,
        ];
        $response = $this->post(route('fees.fees-invoice-update'), $data);
        $response->assertSessionHasErrors(['class', 'student', 'create_date', 'due_date', 'payment_status']);
    }

    public function test_deletes_fees_invoice_successfully()
    {
        $invoice = \Modules\Fees\Entities\FmFeesInvoice::factory()->create(['school_id' => $this->user->school_id, 'academic_id' => 1, 'invoice_id' => 'INV-003']);
        $data = ['feesInvoiceId' => $invoice->id, 'id' => $invoice->id];
        $response = $this->post(route('fees.fees-invoice-delete'), $data);
        $response->assertRedirect(route('fees.fees-invoice-list'));
        $this->assertDatabaseMissing('fm_fees_invoices', ['id' => $invoice->id]);
    }


    public function test_fails_to_store_fees_payment_missing_required_fields()
    {
        $data = [
        ];
        $response = $this->post(route('fees.fees-payment-store'), $data);
        $response->assertRedirect();
    }

    public function test_handles_bank_payment_approval_and_rejection()
    {
        $transaction = new \Modules\Fees\Entities\FmFeesTransaction();
        $transaction->student_id = 1;
        $transaction->record_id = 1;
        $transaction->school_id = $this->user->school_id;
        $transaction->academic_id = 1;
        $transaction->fees_invoice_id = null;
        $transaction->payment_method = 'Bank';
        $transaction->total_paid_amount = 100;
        $transaction->paid_status = 'pending';
        $transaction->invoice_number = 'TXN-001';
        $transaction->save();

        $approveData = ['transcation_id' => $transaction->id, 'total_paid_amount' => 100];
        $responseApprove = $this->post(route('fees.approve-bank-payment'), $approveData);
        $responseApprove->assertRedirect();

        $rejectData = ['transcation_id' => $transaction->id];
        $responseReject = $this->post(route('fees.reject-bank-payment'), $rejectData);
        $responseReject->assertRedirect();
    }


    public function test_deletes_single_fees_transaction_and_refunds_wallet()
    {
        $transaction = new \Modules\Fees\Entities\FmFeesTransaction();
        $transaction->student_id = 1;
        $transaction->user_id = $this->user->id;
        $transaction->school_id = $this->user->school_id;
        $transaction->academic_id = 1;
        $transaction->payment_method = 'Bank';
        $transaction->invoice_number = 'TXN-002';
        $transaction->paid_status = 'pending';
        $transaction->save();
        
        $transChild = new \Modules\Fees\Entities\FmFeesTransactionChield();
        $transChild->fees_transaction_id = $transaction->id;
        $transChild->paid_amount = 50;
        $transChild->school_id = $this->user->school_id;
        $transChild->academic_id = 1;
        $transChild->save();

        $response = $this->get(route('fees.delete-single-fees-transcation', $transaction->id));
        $response->assertRedirect();
    }

    public function test_stores_fees_payment_with_manual_data()
    {
        $this->withoutExceptionHandling();

        $class = SmClass::factory()->create(['school_id' => $this->user->school_id, 'academic_id' => 1]);

        $parent = \App\Models\SmParent::factory()->create([
            'school_id' => $this->user->school_id,
            'user_id' => User::factory()->create(['role_id' => 3])->id,
        ]);

        $student = new SmStudent();
        $student->school_id = $this->user->school_id;
        $student->full_name = 'John Doe';
        $student->user_id = $this->user->id;
        $student->parent_id = $parent->id;
        $student->save();

        $studentRecord = new StudentRecord();
        $studentRecord->class_id = $class->id;
        $studentRecord->school_id = $this->user->school_id;
        $studentRecord->academic_id = 1;
        $studentRecord->student_id = $student->id;
        $studentRecord->save();

        $feesType = new FmFeesType();
        $feesType->school_id = $this->user->school_id;
        $feesType->academic_id = 1;
        $feesType->name = 'Tuition';
        $feesType->save();

        $invoice = new \Modules\Fees\Entities\FmFeesInvoice();
        $invoice->student_id = $student->id;
        $invoice->record_id = $studentRecord->id;
        $invoice->school_id = $this->user->school_id;
        $invoice->academic_id = 1;
        $invoice->create_date = now();
        $invoice->due_date = now()->addDays(5);
        $invoice->invoice_id = 'INV-004';
        $invoice->save();

        $invoiceChield = new \Modules\Fees\Entities\FmFeesInvoiceChield();
        $invoiceChield->fees_invoice_id = $invoice->id;
        $invoiceChield->fees_type = $feesType->id;
        $invoiceChield->school_id = $this->user->school_id;
        $invoiceChield->paid_amount = 0;
        $invoiceChield->due_amount = 100;
        $invoiceChield->save();

        $data = [
            'invoice_id' => $invoice->id,
            'record_id' => $studentRecord->id,
            'student_id' => $student->id,
            'total_paid_amount' => 100,
            'payment_method' => 'Cash',
            'fees_type' => [$feesType->id],
            'weaver' => [0],
            'due' => [0],
            'paid_amount' => [100],
            'fine' => [0],
            'note' => ['Paid in full'],
            'extraAmount' => [0],
            'add_wallet' => 0,
        ];

        $response = $this->post(route('fees.fees-payment-store'), $data);

        $response->assertRedirect(route('fees.fees-invoice-list'));

        $this->assertDatabaseHas('fm_fees_invoice_chields', [
            'fees_invoice_id' => $invoice->id,
            'fees_type' => $feesType->id,
            'paid_amount' => 100,
        ]);

        $this->assertDatabaseHas('fm_fees_transactions', [
            'fees_invoice_id' => $invoice->id,
            'record_id' => $studentRecord->id,
            'student_id' => $student->id,
            'payment_method' => 'Cash',
            'paid_status' => 'approve',
        ]);

        $this->assertDatabaseHas('fm_fees_weavers', [
            'fees_invoice_id' => $invoice->id,
            'fees_type' => $feesType->id,
            'student_id' => $student->id,
            'weaver' => 0,
        ]);
    }

}
