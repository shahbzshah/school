<?php

namespace App\Services\Mpesa;

use App\Models\SmMpesaTransaction;
use App\Models\SmSchool;
use App\Models\SmSmsGateway;
use App\Models\SmStudent;
use App\Traits\NotificationSend;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class MpesaConfirmation
{
    public function send(SmMpesaTransaction $transaction, float $balance): void
    {
        $student = SmStudent::withoutGlobalScopes()->find($transaction->student_id);
        $school = SmSchool::find($transaction->school_id);

        $studentName = $student->first_name ?? $student->full_name ?? 'Student';
        if ($student && isset($student->last_name)) {
            $studentName = trim($studentName.' '.$student->last_name);
        }

        $message = sprintf(
            'M-Pesa payment received. Receipt %s. Amount KES %s. Student %s (%s). Fee balance KES %s. - %s',
            $transaction->mpesa_receipt,
            number_format((float) $transaction->amount, 2),
            $studentName,
            $transaction->admission_no,
            number_format($balance, 2),
            $school->school_name ?? config('app.name')
        );

        $phone = $transaction->phone ?: ($student->user->phone_number ?? null);

        $this->sendSms($transaction, $student, $phone, $message);
        $this->sendWhatsApp($transaction, $phone, $message);
    }

    private function sendSms(SmMpesaTransaction $transaction, ?SmStudent $student, ?string $phone, string $message): void
    {
        if (! $phone) {
            return;
        }

        try {
            $gateway = SmSmsGateway::withoutGlobalScopes()
                ->where('school_id', $transaction->school_id)
                ->where('active_status', 1)
                ->first();

            // Kenya schools commonly use Africa's Talking. Send directly so the
            // message uses this school's own gateway, not school 1's.
            if ($gateway && $gateway->gateway_name === 'AfricaTalking'
                && $gateway->africatalking_username && $gateway->africatalking_api_key
                && class_exists(\AfricasTalking\SDK\AfricasTalking::class)) {
                $at = new \AfricasTalking\SDK\AfricasTalking(
                    $gateway->africatalking_username,
                    $gateway->africatalking_api_key
                );
                $at->sms()->send(['to' => $phone, 'message' => $message]);

                return;
            }

            // Other gateways: use the existing configured notification event.
            $studentUserId = $student->user_id ?? null;
            if (! $studentUserId) {
                return;
            }

            $notifier = new class
            {
                use NotificationSend;
            };

            $notifier->sent_notifications(
                'Fees_Payment',
                [$studentUserId],
                [
                    'fees' => number_format((float) $transaction->amount, 2),
                    'amount' => number_format((float) $transaction->amount, 2),
                    'mpesa_receipt' => $transaction->mpesa_receipt,
                    'student_name' => $student->first_name ?? '',
                    'balance' => number_format((float) $transaction->balance_after, 2),
                ],
                ['Student', 'Parent']
            );
        } catch (Throwable $e) {
            Log::warning('M-Pesa SMS confirmation failed: '.$e->getMessage());
        }
    }

    private function sendWhatsApp(SmMpesaTransaction $transaction, ?string $phone, string $message): void
    {
        if (! $phone) {
            return;
        }

        $webhook = config('mpesa.whatsapp_webhook');

        if (! $webhook) {
            Log::info('mpesa.whatsapp_confirmation', [
                'school_id' => $transaction->school_id,
                'to' => $phone,
                'receipt' => $transaction->mpesa_receipt,
                'message' => $message,
            ]);

            return;
        }

        try {
            Http::timeout((int) config('mpesa.timeout', 20))->post($webhook, [
                'to' => $phone,
                'message' => $message,
                'school_id' => $transaction->school_id,
                'receipt' => $transaction->mpesa_receipt,
            ]);
        } catch (Throwable $e) {
            Log::warning('M-Pesa WhatsApp confirmation failed: '.$e->getMessage());
        }
    }
}
