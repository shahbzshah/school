<?php

namespace App\Services\Mpesa;

use App\Models\SmMpesaTransaction;
use App\Models\SmStudent;
use App\Services\Messaging\MessageService;
use Illuminate\Support\Facades\Log;
use Throwable;

class MpesaConfirmation
{
    public function __construct(private MessageService $messages)
    {
    }

    public function send(SmMpesaTransaction $transaction, float $balance): void
    {
        $student = SmStudent::withoutGlobalScopes()->find($transaction->student_id);

        $studentName = $student->first_name ?? $student->full_name ?? 'Student';
        if ($student && isset($student->last_name)) {
            $studentName = trim($studentName.' '.$student->last_name);
        }

        $phone = $transaction->phone ?: ($student->user->phone_number ?? null);

        try {
            $this->messages->receipt(
                (int) $transaction->school_id,
                $phone,
                [
                    'receipt' => (string) $transaction->mpesa_receipt,
                    'amount' => number_format((float) $transaction->amount, 2),
                    'student_name' => $studentName,
                    'admission_no' => (string) $transaction->admission_no,
                    'balance' => number_format($balance, 2),
                ],
                $student->id ?? $transaction->student_id,
                $studentName,
                'receipt:'.$transaction->mpesa_receipt
            );
        } catch (Throwable $e) {
            // A confirmation failure must never roll back a posted payment.
            Log::warning('M-Pesa confirmation failed: '.$e->getMessage());
        }
    }
}
