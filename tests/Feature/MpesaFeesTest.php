<?php

namespace Tests\Feature;

use App\Models\SmMpesaSetting;
use App\Models\SmMpesaTransaction;
use App\Models\SmSchool;
use App\Models\SmStudent;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MpesaFeesTest extends TestCase
{
    use RefreshDatabase;

    private const ALLOWED_IP = '196.201.214.200';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'mpesa.enforce_callback_ip' => true,
            'mpesa.whatsapp_webhook' => null,
        ]);
    }

    private function createSchoolTwo(): array
    {
        $schoolId = DB::table('sm_schools')->insertGetId([
            'school_name' => 'Lakeview Primary School',
            'email' => 'office@lakeview.test',
            'domain' => 'lakeview',
            'school_code' => 'LAKEVIEW',
            'active_status' => 1,
            'is_enabled' => 'yes',
            'starting_date' => now()->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $yearId = DB::table('sm_academic_years')->insertGetId([
            'year' => '2026',
            'title' => '2026',
            'starting_date' => '2026-01-01',
            'ending_date' => '2026-12-31',
            'active_status' => 1,
            'school_id' => $schoolId,
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ]);

        DB::table('sm_general_settings')->insert([
            'school_id' => $schoolId,
            'school_name' => 'Lakeview Primary School',
            'site_title' => 'Lakeview Primary School',
            'email' => 'settings@lakeview.test',
            'system_domain' => 'lakeview.test',
            'active_status' => 1,
            'result_type' => 'mark',
            'session_id' => $yearId,
            'academic_id' => $yearId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Cache::forget('general_settings_'.$schoolId);

        return [$schoolId, $yearId];
    }

    private function makeFeesSetup(int $schoolId, int $yearId, int $admissionNo = 1024, float $amount = 1500): array
    {
        $userId = DB::table('users')->insertGetId([
            'full_name' => 'Student '.$schoolId,
            'username' => 'student'.$schoolId.'-'.uniqid(),
            'email' => 'student'.$schoolId.'-'.uniqid().'@example.test',
            'password' => bcrypt('password'),
            'role_id' => 2,
            'school_id' => $schoolId,
            'active_status' => 1,
            'access_status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $studentId = DB::table('sm_students')->insertGetId([
            'admission_no' => $admissionNo,
            'first_name' => 'Amina',
            'last_name' => 'Otieno',
            'full_name' => 'Amina Otieno',
            'user_id' => $userId,
            'role_id' => 2,
            'school_id' => $schoolId,
            'academic_id' => $yearId,
            'active_status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $invoiceId = DB::table('fm_fees_invoices')->insertGetId([
            'invoice_id' => 'INV-'.$schoolId.'-'.uniqid(),
            'student_id' => $studentId,
            'create_date' => now()->toDateString(),
            'due_date' => now()->addDays(10)->toDateString(),
            'payment_status' => 'unpaid',
            'payment_method' => 'M-Pesa',
            'school_id' => $schoolId,
            'academic_id' => $yearId,
            'active_status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('fm_fees_invoice_chields')->insert([
            'fees_invoice_id' => $invoiceId,
            'fees_type' => 1,
            'amount' => $amount,
            'weaver' => 0,
            'fine' => 0,
            'sub_total' => $amount,
            'paid_amount' => 0,
            'due_amount' => $amount,
            'school_id' => $schoolId,
            'academic_id' => $yearId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $transactionId = DB::table('fm_fees_transactions')->insertGetId([
            'invoice_number' => 'TEMP',
            'student_id' => $studentId,
            'user_id' => $userId,
            'payment_method' => 'M-Pesa',
            'paid_status' => 'pending',
            'fees_invoice_id' => $invoiceId,
            'payment_note' => '',
            'school_id' => $schoolId,
            'academic_id' => $yearId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('fm_fees_transaction_chields')->insert([
            'fees_type' => '1',
            'paid_amount' => $amount,
            'fees_transaction_id' => $transactionId,
            'school_id' => $schoolId,
            'academic_id' => $yearId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return compact('userId', 'studentId', 'invoiceId', 'transactionId', 'amount', 'admissionNo');
    }

    private function makeSetting(int $schoolId, string $shortcode, string $token, string $mode = 'sandbox'): SmMpesaSetting
    {
        return SmMpesaSetting::create([
            'school_id' => $schoolId,
            'shortcode' => $shortcode,
            'shortcode_type' => $schoolId === 1 ? 'paybill' : 'till',
            'consumer_key' => 'ckey-'.$schoolId,
            'consumer_secret' => 'csecret-'.$schoolId,
            'passkey' => 'passkey-'.$schoolId,
            'callback_token' => $token,
            'mode' => $mode,
            'active_status' => 1,
        ]);
    }

    private function fakeDaraja(string $checkoutId = 'CHK123'): void
    {
        Http::fake([
            'sandbox.safaricom.co.ke/oauth/*' => Http::response(['access_token' => 'test-token', 'expires_in' => 3599]),
            'sandbox.safaricom.co.ke/mpesa/stkpush/*' => Http::response([
                'MerchantRequestID' => 'MR-'.$checkoutId,
                'CheckoutRequestID' => $checkoutId,
                'ResponseCode' => '0',
                'ResponseDescription' => 'Success. Request accepted for processing',
                'CustomerMessage' => 'Success. Request accepted for processing',
            ]),
        ]);
    }

    private function callbackPayload(string $checkoutId, $amount, string $receipt, int $resultCode = 0): array
    {
        return [
            'Body' => [
                'stkCallback' => [
                    'MerchantRequestID' => 'MR-'.$checkoutId,
                    'CheckoutRequestID' => $checkoutId,
                    'ResultCode' => $resultCode,
                    'ResultDesc' => $resultCode === 0 ? 'The process has been successfully completed.' : 'Request cancelled by user',
                    'CallbackMetadata' => [
                        'Item' => [
                            ['Name' => 'Amount', 'Value' => $amount],
                            ['Name' => 'MpesaReceiptNumber', 'Value' => $receipt],
                            ['Name' => 'TransactionDate', 'Value' => 20261230120000],
                            ['Name' => 'PhoneNumber', 'Value' => 254712345678],
                        ],
                    ],
                ],
            ],
        ];
    }

    private function initiateThroughHttp(array $fees, SmMpesaSetting $setting, string $checkoutId): SmMpesaTransaction
    {
        $this->fakeDaraja($checkoutId);

        $studentUser = User::withoutGlobalScopes()->findOrFail($fees['userId']);
        $this->actingAs($studentUser)
            ->withSession(['role_id' => 2])
            ->postJson(route('mpesa.stkpush'), [
                'transaction_id' => $fees['transactionId'],
                'phone' => '0712345678',
                // Client tries to lower the amount; server must ignore it.
                'amount' => 1,
            ])
            ->assertOk();

        return SmMpesaTransaction::where('checkout_request_id', $checkoutId)->firstOrFail();
    }

    public function test_stk_push_uses_server_amount_and_admission_number_as_account_reference(): void
    {
        $fees = $this->makeFeesSetup(1, $this->academicYearId(), 1024, 1500);
        $setting = $this->makeSetting(1, '123456', 'token-school-1');

        $record = $this->initiateThroughHttp($fees, $setting, 'CHK-SERVER-AMOUNT');

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/mpesa/stkpush/v1/processrequest')
                && $request['Amount'] === 1500
                && $request['AccountReference'] === '1024'
                && $request['PhoneNumber'] === '254712345678'
                && $request['PartyA'] === '254712345678'
                && $request['BusinessShortCode'] === '123456'
                && $request['TransactionType'] === 'CustomerPayBillOnline'
                && str_contains($request['CallBackURL'], 'token-school-1');
        });

        $this->assertSame(1500.0, (float) $record->amount);
        $this->assertSame('1024', $record->admission_no);
        $this->assertSame('pending', $record->status);
        $this->assertSame('pending', DB::table('fm_fees_transactions')->where('id', $fees['transactionId'])->value('paid_status'));
    }

    public function test_till_shortcode_uses_buy_goods_transaction_type(): void
    {
        [$schoolId, $yearId] = $this->createSchoolTwo();
        $fees = $this->makeFeesSetup($schoolId, $yearId, 2048, 900);
        $setting = $this->makeSetting($schoolId, '654321', 'token-school-2');

        $this->fakeDaraja('CHK-TILL');

        $studentUser = User::withoutGlobalScopes()->findOrFail($fees['userId']);
        $school = SmSchool::find($schoolId);
        $this->app->instance('school', $school);

        $this->actingAs($studentUser)
            ->withSession(['role_id' => 2])
            ->postJson(route('mpesa.stkpush'), [
                'transaction_id' => $fees['transactionId'],
                'phone' => '+254712345678',
            ])
            ->assertOk();

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/mpesa/stkpush/v1/processrequest')
                && $request['Amount'] === 900
                && $request['AccountReference'] === '2048'
                && $request['BusinessShortCode'] === '654321'
                && $request['TransactionType'] === 'CustomerBuyGoodsOnline';
        });
    }

    public function test_successful_callback_posts_one_payment_and_updates_balance(): void
    {
        $fees = $this->makeFeesSetup(1, $this->academicYearId(), 1024, 1500);
        $setting = $this->makeSetting(1, '123456', 'token-school-1');
        $record = $this->initiateThroughHttp($fees, $setting, 'CHK-SUCCESS');

        $response = $this->withServerVariables(['REMOTE_ADDR' => self::ALLOWED_IP])
            ->postJson(route('mpesa.callback', $setting->callback_token), $this->callbackPayload('CHK-SUCCESS', 1500, 'QGH1234567'));

        $response->assertOk();
        $response->assertJson(['ResultCode' => 0, 'Status' => 'success']);

        $record->refresh();
        $this->assertSame('success', $record->status);
        $this->assertSame('QGH1234567', $record->mpesa_receipt);
        $this->assertSame(0.0, (float) $record->balance_after);

        $tx = DB::table('fm_fees_transactions')->where('id', $fees['transactionId'])->first();
        $this->assertSame('approve', $tx->paid_status);
        $this->assertStringContainsString('QGH1234567', (string) $tx->payment_note);

        $child = DB::table('fm_fees_invoice_chields')->where('fees_invoice_id', $fees['invoiceId'])->first();
        $this->assertSame(1500.0, (float) $child->paid_amount);
        $this->assertSame(0.0, (float) $child->due_amount);

        $invoice = DB::table('fm_fees_invoices')->where('id', $fees['invoiceId'])->first();
        $this->assertSame('paid', $invoice->payment_status);

        $this->assertSame(1, DB::table('sm_add_incomes')->where('school_id', 1)->where('fees_collection_id', $fees['invoiceId'])->count());
    }

    public function test_duplicate_callback_credits_payment_only_once(): void
    {
        $fees = $this->makeFeesSetup(1, $this->academicYearId(), 1024, 1500);
        $setting = $this->makeSetting(1, '123456', 'token-school-1');
        $record = $this->initiateThroughHttp($fees, $setting, 'CHK-DUPLICATE');
        $payload = $this->callbackPayload('CHK-DUPLICATE', 1500, 'QGH-DUP-1');
        $url = route('mpesa.callback', $setting->callback_token);

        $first = $this->withServerVariables(['REMOTE_ADDR' => self::ALLOWED_IP])->postJson($url, $payload);
        $first->assertOk()->assertJson(['Status' => 'success']);

        $second = $this->withServerVariables(['REMOTE_ADDR' => self::ALLOWED_IP])->postJson($url, $payload);
        $second->assertOk()->assertJson(['Status' => 'duplicate']);

        $this->assertSame('success', $record->fresh()->status);
        $this->assertSame(1, DB::table('sm_add_incomes')->where('school_id', 1)->count());

        $child = DB::table('fm_fees_invoice_chields')->where('fees_invoice_id', $fees['invoiceId'])->first();
        $this->assertSame(1500.0, (float) $child->paid_amount);
        $this->assertSame(0.0, (float) $child->due_amount);
    }

    public function test_wrong_amount_callback_is_rejected_and_not_credited(): void
    {
        $fees = $this->makeFeesSetup(1, $this->academicYearId(), 1024, 1500);
        $setting = $this->makeSetting(1, '123456', 'token-school-1');
        $record = $this->initiateThroughHttp($fees, $setting, 'CHK-WRONG-AMOUNT');

        $response = $this->withServerVariables(['REMOTE_ADDR' => self::ALLOWED_IP])
            ->postJson(route('mpesa.callback', $setting->callback_token), $this->callbackPayload('CHK-WRONG-AMOUNT', 1000, 'QGH-WRONG-1'));

        $response->assertOk();
        $response->assertJson(['ResultCode' => 0, 'Status' => 'rejected']);

        $this->assertSame('rejected', $record->fresh()->status);
        $this->assertNull($record->fresh()->mpesa_receipt);
        $this->assertSame(0, DB::table('sm_add_incomes')->where('school_id', 1)->count());

        $tx = DB::table('fm_fees_transactions')->where('id', $fees['transactionId'])->first();
        $this->assertSame('pending', $tx->paid_status);

        $child = DB::table('fm_fees_invoice_chields')->where('fees_invoice_id', $fees['invoiceId'])->first();
        $this->assertSame(0.0, (float) $child->paid_amount);
        $this->assertSame(1500.0, (float) $child->due_amount);
    }

    public function test_other_school_callback_cannot_credit_this_school(): void
    {
        $fees = $this->makeFeesSetup(1, $this->academicYearId(), 1024, 1500);
        $settingOne = $this->makeSetting(1, '123456', 'token-school-1');
        [$schoolTwoId] = $this->createSchoolTwo();
        $settingTwo = $this->makeSetting($schoolTwoId, '654321', 'token-school-2');

        $record = $this->initiateThroughHttp($fees, $settingOne, 'CHK-CROSS-SCHOOL');

        // School 2's valid callback token with school 1's pending checkout id.
        $response = $this->withServerVariables(['REMOTE_ADDR' => self::ALLOWED_IP])
            ->postJson(route('mpesa.callback', $settingTwo->callback_token), $this->callbackPayload('CHK-CROSS-SCHOOL', 1500, 'QGH-CROSS-1'));

        $response->assertNotFound();

        $this->assertSame('pending', $record->fresh()->status);
        $this->assertSame(0, DB::table('sm_add_incomes')->count());
        $tx = DB::table('fm_fees_transactions')->where('id', $fees['transactionId'])->first();
        $this->assertSame('pending', $tx->paid_status);
    }

    public function test_callback_from_disallowed_ip_is_rejected(): void
    {
        $fees = $this->makeFeesSetup(1, $this->academicYearId(), 1024, 1500);
        $setting = $this->makeSetting(1, '123456', 'token-school-1');
        $record = $this->initiateThroughHttp($fees, $setting, 'CHK-BAD-IP');

        $response = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
            ->postJson(route('mpesa.callback', $setting->callback_token), $this->callbackPayload('CHK-BAD-IP', 1500, 'QGH-BADIP-1'));

        $response->assertForbidden();
        $this->assertSame('pending', $record->fresh()->status);
        $this->assertSame(0, DB::table('sm_add_incomes')->count());
    }

    public function test_failed_callback_marks_failed_and_does_not_credit(): void
    {
        $fees = $this->makeFeesSetup(1, $this->academicYearId(), 1024, 1500);
        $setting = $this->makeSetting(1, '123456', 'token-school-1');
        $record = $this->initiateThroughHttp($fees, $setting, 'CHK-CANCELLED');

        $response = $this->withServerVariables(['REMOTE_ADDR' => self::ALLOWED_IP])
            ->postJson(route('mpesa.callback', $setting->callback_token), $this->callbackPayload('CHK-CANCELLED', 0, '', 1032));

        $response->assertOk();
        $response->assertJson(['Status' => 'failed']);
        $this->assertSame('failed', $record->fresh()->status);
        $this->assertSame(0, DB::table('sm_add_incomes')->count());
    }

    public function test_student_cannot_initiate_for_another_students_transaction(): void
    {
        $fees = $this->makeFeesSetup(1, $this->academicYearId(), 1024, 1500);
        $otherFees = $this->makeFeesSetup(1, $this->academicYearId(), 1025, 800);
        $setting = $this->makeSetting(1, '123456', 'token-school-1');

        $otherUser = User::withoutGlobalScopes()->findOrFail($otherFees['userId']);
        $this->actingAs($otherUser)
            ->withSession(['role_id' => 2])
            ->postJson(route('mpesa.stkpush'), [
                'transaction_id' => $fees['transactionId'],
                'phone' => '0712345678',
            ])
            ->assertForbidden();

        $this->assertSame(0, SmMpesaTransaction::count());
    }

    public function test_admin_settings_encrypt_secrets_and_create_school_payment_method(): void
    {
        $admin = User::factory()->create([
            'role_id' => 5,
            'school_id' => 1,
            'active_status' => 1,
            'access_status' => 1,
        ]);

        $response = $this->actingAs($admin)
            ->withSession(['role_id' => 5])
            ->post(route('mpesa.settings.save'), [
                'shortcode' => '123456',
                'shortcode_type' => 'paybill',
                'mode' => 'sandbox',
                'consumer_key' => 'plain-consumer-key',
                'consumer_secret' => 'plain-consumer-secret',
                'passkey' => 'plain-passkey',
                'active_status' => 1,
            ]);

        $response->assertRedirect(route('mpesa.settings'));

        $raw = DB::table('sm_mpesa_settings')->where('school_id', 1)->first();
        $this->assertNotNull($raw);
        $this->assertNotSame('plain-consumer-secret', $raw->consumer_secret);
        $this->assertNotSame('plain-passkey', $raw->passkey);
        $this->assertNotEmpty($raw->callback_token);

        $setting = SmMpesaSetting::forSchool(1);
        $this->assertSame('plain-consumer-secret', $setting->consumer_secret);
        $this->assertSame('plain-passkey', $setting->passkey);
        $this->assertTrue($setting->isConfigured());

        $this->assertDatabaseHas('sm_payment_methhods', [
            'school_id' => 1,
            'method' => 'M-Pesa',
            'active_status' => 1,
        ]);
    }

    public function test_non_admin_cannot_view_or_save_mpesa_settings(): void
    {
        $teacher = User::factory()->create([
            'role_id' => 4,
            'school_id' => 1,
            'active_status' => 1,
            'access_status' => 1,
        ]);

        $this->actingAs($teacher)
            ->withSession(['role_id' => 4])
            ->get(route('mpesa.settings'))
            ->assertForbidden();

        $this->actingAs($teacher)
            ->withSession(['role_id' => 4])
            ->post(route('mpesa.settings.save'), [
                'shortcode' => '123456',
                'shortcode_type' => 'paybill',
                'mode' => 'sandbox',
                'consumer_key' => 'k',
                'consumer_secret' => 's',
                'passkey' => 'p',
            ])
            ->assertForbidden();
    }

    public function test_payment_confirmation_is_sent_after_successful_callback(): void
    {
        config(['mpesa.whatsapp_webhook' => 'https://wa.example.test/send']);

        $fees = $this->makeFeesSetup(1, $this->academicYearId(), 1024, 1500);
        $setting = $this->makeSetting(1, '123456', 'token-school-1');
        $record = $this->initiateThroughHttp($fees, $setting, 'CHK-CONFIRM');

        Http::fake(['wa.example.test/*' => Http::response(['ok' => true])]);

        $response = $this->withServerVariables(['REMOTE_ADDR' => self::ALLOWED_IP])
            ->postJson(route('mpesa.callback', $setting->callback_token), $this->callbackPayload('CHK-CONFIRM', 1500, 'QGH-CONF-1'));

        $response->assertOk()->assertJson(['Status' => 'success']);

        Http::assertSent(function ($request) {
            return str_starts_with($request->url(), 'https://wa.example.test/send')
                && $request['receipt'] === 'QGH-CONF-1'
                && str_contains($request['message'], 'QGH-CONF-1')
                && str_contains($request['message'], '1024');
        });
    }

    private function academicYearId(): int
    {
        return (int) DB::table('sm_academic_years')->where('school_id', 1)->value('id');
    }
}
