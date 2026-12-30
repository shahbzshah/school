<?php

namespace App\Services\Mpesa;

use App\Models\SmMpesaSetting;
use App\Models\SmMpesaTransaction;
use App\Models\SmPaymentMethhod;
use App\Models\SmSchool;
use App\Models\SmStudent;
use App\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Modules\Fees\Entities\FmFeesInvoice;
use Modules\Fees\Entities\FmFeesTransaction;
use Modules\Fees\Entities\FmFeesTransactionChield;
use Modules\Fees\Http\Controllers\FeesExtendedController;
use Throwable;

class MpesaService
{
    public function __construct(private DarajaClient $client, private MpesaConfirmation $confirmation)
    {
    }

    public function pendingAmount(FmFeesTransaction $transaction): float
    {
        return round((float) FmFeesTransactionChield::withoutGlobalScopes()
            ->where('fees_transaction_id', $transaction->id)
            ->sum('paid_amount'), 2);
    }

    public function ensurePaymentMethod(int $schoolId): SmPaymentMethhod
    {
        $method = SmPaymentMethhod::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('method', 'M-Pesa')
            ->first();

        if ($method) {
            if ((int) $method->active_status !== 1) {
                $method->active_status = 1;
                $method->save();
            }

            return $method;
        }

        $method = new SmPaymentMethhod();
        $method->method = 'M-Pesa';
        $method->type = 'System';
        $method->active_status = 1;
        $method->school_id = $schoolId;
        $method->created_by = Auth::id() ?? 1;
        $method->updated_by = Auth::id() ?? 1;
        $method->save();

        return $method;
    }

    public function initiate(FmFeesTransaction $transaction, ?SmStudent $student, string $phone, SmMpesaSetting $setting): SmMpesaTransaction
    {
        if (! $setting->isConfigured() || (int) $setting->active_status !== 1) {
            throw new \RuntimeException('M-Pesa is not configured for this school.');
        }

        if ((int) $transaction->school_id !== (int) $setting->school_id) {
            throw new \RuntimeException('This invoice belongs to another school.');
        }

        if ($transaction->paid_status !== 'pending') {
            throw new \RuntimeException('This fee transaction is not pending.');
        }

        $alreadyPaid = SmMpesaTransaction::where('school_id', $setting->school_id)
            ->where('fm_fees_transaction_id', $transaction->id)
            ->where('status', 'success')
            ->exists();
        if ($alreadyPaid) {
            throw new \RuntimeException('This fee transaction is already paid.');
        }

        // The server always sets the amount from the invoice transaction.
        $amount = $this->pendingAmount($transaction);
        if ($amount <= 0) {
            throw new \RuntimeException('There is no fee amount to pay on this transaction.');
        }

        $normalizedPhone = $this->client->normalizePhone($phone);
        if (! $normalizedPhone) {
            throw new \RuntimeException('Enter a valid Kenyan phone number.');
        }

        $this->ensurePaymentMethod((int) $setting->school_id);

        $admissionNo = (string) ($student->admission_no ?? '');
        if ($admissionNo === '' || $admissionNo === '0') {
            $admissionNo = 'STU'.($student->id ?? $transaction->student_id);
        }

        $record = SmMpesaTransaction::create([
            'school_id' => $setting->school_id,
            'mpesa_setting_id' => $setting->id,
            'fm_fees_transaction_id' => $transaction->id,
            'student_id' => $transaction->student_id,
            'user_id' => $transaction->user_id,
            'admission_no' => $admissionNo,
            'phone' => $normalizedPhone,
            'amount' => $amount,
            'status' => 'initiating',
        ]);

        $setting->ensureCallbackToken();

        try {
            $response = $this->client->stkPush($setting, [
                'amount' => $amount,
                'phone' => $normalizedPhone,
                'callback_url' => route('mpesa.callback', $setting->callback_token),
                'account_reference' => substr($admissionNo, 0, 12),
                'description' => 'School fees '.Str::limit($admissionNo, 12, ''),
            ]);
        } catch (Throwable $e) {
            $record->status = 'failed';
            $record->result_desc = Str::limit($e->getMessage(), 250);
            $record->processed_at = now();
            $record->save();

            throw $e;
        }

        $responseCode = (string) ($response['ResponseCode'] ?? '');
        $checkoutId = $response['CheckoutRequestID'] ?? null;

        if ($responseCode !== '0' || ! $checkoutId) {
            $record->status = 'failed';
            $record->result_code = $responseCode !== '' ? $responseCode : null;
            $record->result_desc = $response['ResponseDescription'] ?? $response['errorMessage'] ?? 'STK Push failed';
            $record->stk_response = json_encode($response);
            $record->processed_at = now();
            $record->save();

            throw new \RuntimeException($record->result_desc);
        }

        $record->merchant_request_id = $response['MerchantRequestID'] ?? null;
        $record->checkout_request_id = $checkoutId;
        $record->status = 'pending';
        $record->stk_response = json_encode($response);
        $record->save();

        return $record;
    }

    /**
     * @return array{status:string, transaction?:SmMpesaTransaction}
     */
    public function handleCallback(SmMpesaSetting $setting, array $payload, string $ip): array
    {
        if (config('mpesa.enforce_callback_ip', true) && ! $this->ipAllowed($ip)) {
            throw new MpesaCallbackException('Callback IP is not allowed.', 403);
        }

        $callback = $payload['Body']['stkCallback'] ?? null;
        if (! is_array($callback)) {
            throw new MpesaCallbackException('Invalid callback payload.', 400);
        }

        $checkoutId = (string) ($callback['CheckoutRequestID'] ?? '');
        if ($checkoutId === '') {
            throw new MpesaCallbackException('Missing CheckoutRequestID.', 400);
        }

        $meta = [];
        foreach (($callback['CallbackMetadata']['Item'] ?? []) as $item) {
            if (isset($item['Name'])) {
                $meta[$item['Name']] = $item['Value'] ?? null;
            }
        }

        $resultCode = (int) ($callback['ResultCode'] ?? -1);
        $resultDesc = (string) ($callback['ResultDesc'] ?? '');

        $result = DB::transaction(function () use ($setting, $callback, $checkoutId, $meta, $resultCode, $resultDesc, $payload) {
            $record = SmMpesaTransaction::withoutGlobalScopes()
                ->where('checkout_request_id', $checkoutId)
                ->lockForUpdate()
                ->first();

            // A callback token for school B must never touch school A's payment.
            if (! $record || (int) $record->school_id !== (int) $setting->school_id || (int) $record->mpesa_setting_id !== (int) $setting->id) {
                throw new MpesaCallbackException('Unknown transaction for this school.', 404);
            }

            $raw = json_encode($payload);

            if (in_array($record->status, ['success', 'rejected', 'failed'], true)) {
                // Idempotent: duplicate callbacks do not credit fees again.
                return ['status' => 'duplicate', 'record' => $record];
            }

            if ($resultCode !== 0) {
                $record->status = 'failed';
                $record->result_code = (string) $resultCode;
                $record->result_desc = $resultDesc;
                $record->raw_callback = $raw;
                $record->processed_at = now();
                $record->save();

                return ['status' => 'failed', 'record' => $record];
            }

            $paidAmount = round((float) ($meta['Amount'] ?? 0), 2);
            $expectedAmount = round((float) $record->amount, 2);

            if ($paidAmount <= 0 || abs($paidAmount - $expectedAmount) > 0.009) {
                $record->status = 'rejected';
                $record->result_code = (string) $resultCode;
                $record->result_desc = 'Amount mismatch: expected '.$expectedAmount.', got '.$paidAmount;
                $record->raw_callback = $raw;
                $record->processed_at = now();
                $record->save();

                return ['status' => 'rejected', 'record' => $record];
            }

            $receipt = trim((string) ($meta['MpesaReceiptNumber'] ?? ''));
            if ($receipt === '') {
                $record->status = 'rejected';
                $record->result_code = (string) $resultCode;
                $record->result_desc = 'Missing M-Pesa receipt number.';
                $record->raw_callback = $raw;
                $record->processed_at = now();
                $record->save();

                return ['status' => 'rejected', 'record' => $record];
            }

            $duplicateReceipt = SmMpesaTransaction::withoutGlobalScopes()
                ->where('mpesa_receipt', $receipt)
                ->where('id', '!=', $record->id)
                ->where('status', 'success')
                ->exists();
            if ($duplicateReceipt) {
                $record->status = 'rejected';
                $record->result_code = (string) $resultCode;
                $record->result_desc = 'Duplicate M-Pesa receipt '.$receipt;
                $record->raw_callback = $raw;
                $record->processed_at = now();
                $record->save();

                return ['status' => 'rejected', 'record' => $record];
            }

            $this->bindSchoolContext($record);
            $this->ensurePaymentMethod((int) $record->school_id);

            $feesTransaction = FmFeesTransaction::withoutGlobalScopes()->find($record->fm_fees_transaction_id);
            if (! $feesTransaction) {
                throw new MpesaCallbackException('Fee transaction not found.', 404);
            }

            if ($feesTransaction->paid_status === 'pending') {
                $feesExtended = new FeesExtendedController();
                $feesExtended->addFeesAmount($feesTransaction->id, null);
            }

            $feesTransaction = FmFeesTransaction::withoutGlobalScopes()->find($feesTransaction->id);
            $invoice = FmFeesInvoice::withoutGlobalScopes()->find($feesTransaction->fees_invoice_id);
            $balance = $invoice
                ? round(($invoice->Tamount + $invoice->Tfine) - ($invoice->Tpaidamount + $invoice->Tweaver), 2)
                : 0.0;

            $note = trim((string) $feesTransaction->payment_note);
            if (! str_contains($note, $receipt)) {
                $note = trim($note.' M-Pesa receipt: '.$receipt);
                $feesTransaction->payment_note = $note;
                $feesTransaction->save();
            }

            $record->status = 'success';
            $record->mpesa_receipt = $receipt;
            $record->result_code = (string) $resultCode;
            $record->result_desc = $resultDesc;
            $record->raw_callback = $raw;
            $record->balance_after = $balance;
            if (! empty($meta['PhoneNumber'])) {
                $record->phone = (string) $meta['PhoneNumber'];
            }
            $record->processed_at = now();
            $record->save();

            return ['status' => 'success', 'record' => $record];
        });

        if ($result['status'] === 'success') {
            try {
                $this->confirmation->send($result['record']->fresh(), (float) $result['record']->balance_after);
            } catch (Throwable $e) {
                Log::warning('M-Pesa confirmation failed: '.$e->getMessage());
            }
        }

        return ['status' => $result['status'], 'transaction' => $result['record']];
    }

    private function bindSchoolContext(SmMpesaTransaction $record): void
    {
        $school = SmSchool::find($record->school_id);
        if ($school) {
            app()->instance('school', $school);
        }

        $actor = $record->user_id ? User::find($record->user_id) : null;
        if (! $actor) {
            $actor = User::where('school_id', $record->school_id)->first();
        }
        if ($actor) {
            Auth::setUser($actor);
        }

        session()->forget('sessionId');
    }

    private function ipAllowed(string $ip): bool
    {
        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return false;
        }

        foreach ((array) config('mpesa.callback_ip_allowlist', []) as $rule) {
            if (! str_contains($rule, '/')) {
                if ($rule === $ip) {
                    return true;
                }
                continue;
            }

            [$subnet, $bits] = explode('/', $rule, 2);
            $ipLong = ip2long($ip);
            $subnetLong = ip2long($subnet);
            if ($ipLong === false || $subnetLong === false) {
                continue;
            }

            $mask = -1 << (32 - (int) $bits);
            if (($ipLong & $mask) === ($subnetLong & $mask)) {
                return true;
            }
        }

        return false;
    }
}
