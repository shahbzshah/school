<?php

namespace App\Http\Controllers;

use App\Models\SmMpesaSetting;
use App\Models\SmMpesaTransaction;
use App\Models\SmStudent;
use App\Services\Mpesa\MpesaCallbackException;
use App\Services\Mpesa\MpesaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Modules\Fees\Entities\FmFeesTransaction;

class MpesaController extends Controller
{
    public function __construct(private MpesaService $mpesa)
    {
    }

    private function authorizeAdmin(): void
    {
        $user = Auth::user();
        abort_unless($user && in_array((int) $user->role_id, [1, 5], true), 403, 'Only school admins can manage M-Pesa settings.');
    }

    public function settings()
    {
        $this->authorizeAdmin();

        $schoolId = (int) Auth::user()->school_id;
        $setting = SmMpesaSetting::forSchool($schoolId);

        return view('backEnd.systemSettings.mpesaSettings', compact('setting'));
    }

    public function saveSettings(Request $request)
    {
        $this->authorizeAdmin();

        $schoolId = (int) Auth::user()->school_id;
        $setting = SmMpesaSetting::forSchool($schoolId);

        $data = $request->validate([
            'shortcode' => ['required', 'digits_between:5,12'],
            'shortcode_type' => ['required', Rule::in(['paybill', 'till'])],
            'mode' => ['required', Rule::in(['sandbox', 'production'])],
            'consumer_key' => ['nullable', 'string', 'max:500'],
            'consumer_secret' => ['nullable', 'string', 'max:500'],
            'passkey' => ['nullable', 'string', 'max:500'],
            'active_status' => ['nullable', 'boolean'],
        ]);

        $hasExistingSecrets = $setting && $setting->consumer_key && $setting->consumer_secret && $setting->passkey;
        if (! $hasExistingSecrets) {
            $request->validate([
                'consumer_key' => ['required', 'string', 'max:500'],
                'consumer_secret' => ['required', 'string', 'max:500'],
                'passkey' => ['required', 'string', 'max:500'],
            ]);
        }

        if (! $setting) {
            $setting = new SmMpesaSetting();
            $setting->school_id = $schoolId;
        }

        $setting->shortcode = $data['shortcode'];
        $setting->shortcode_type = $data['shortcode_type'];
        $setting->mode = $data['mode'];
        $setting->active_status = $request->boolean('active_status') ? 1 : 0;

        foreach (['consumer_key', 'consumer_secret', 'passkey'] as $field) {
            if ($request->filled($field)) {
                $setting->$field = $request->input($field);
            }
        }

        $setting->save();
        $setting->ensureCallbackToken();

        if ((int) $setting->active_status === 1) {
            $this->mpesa->ensurePaymentMethod($schoolId);
        }

        if ($request->input('return_to') === 'payment-method-settings') {
            return redirect()->to(route('payment-method-settings').'#M-Pesa')->with('success', 'M-Pesa settings saved.');
        }

        return redirect()->route('mpesa.settings')->with('success', 'M-Pesa settings saved.');
    }

    public function pay($transaction)
    {
        $user = Auth::user();
        abort_unless($user, 403);

        $feesTransaction = FmFeesTransaction::withoutGlobalScopes()->findOrFail($transaction);
        $this->authorizeTransaction($feesTransaction, $user);

        $student = SmStudent::withoutGlobalScopes()->find($feesTransaction->student_id);
        $setting = SmMpesaSetting::forSchool((int) $user->school_id);
        $amount = $this->mpesa->pendingAmount($feesTransaction);

        return view('mpesa.pay', compact('feesTransaction', 'student', 'setting', 'amount'));
    }

    public function stkPush(Request $request)
    {
        $user = Auth::user();
        abort_unless($user, 403);

        $data = $request->validate([
            'transaction_id' => ['required', 'integer'],
            'phone' => ['required', 'string', 'max:20'],
        ]);

        $feesTransaction = FmFeesTransaction::withoutGlobalScopes()->findOrFail($data['transaction_id']);
        $this->authorizeTransaction($feesTransaction, $user);

        $setting = SmMpesaSetting::forSchool((int) $user->school_id);
        if (! $setting) {
            return $this->stkResponse($request, $feesTransaction->id, false, 'M-Pesa is not set up for this school.');
        }

        $student = SmStudent::withoutGlobalScopes()->find($feesTransaction->student_id);

        try {
            $record = $this->mpesa->initiate($feesTransaction, $student, $data['phone'], $setting);

            return $this->stkResponse($request, $feesTransaction->id, true, 'Check your phone and enter your M-Pesa PIN.', $record);
        } catch (\Throwable $e) {
            return $this->stkResponse($request, $feesTransaction->id, false, $e->getMessage());
        }
    }

    public function callback(Request $request, string $token)
    {
        $setting = SmMpesaSetting::where('callback_token', $token)->first();
        if (! $setting) {
            return response()->json(['ResultCode' => 1, 'ResultDesc' => 'Unknown callback token'], 404);
        }

        try {
            $result = $this->mpesa->handleCallback($setting, $request->all(), (string) $request->ip());

            return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted', 'Status' => $result['status']]);
        } catch (MpesaCallbackException $e) {
            Log::warning('M-Pesa callback rejected: '.$e->getMessage(), ['school_id' => $setting->school_id]);

            return response()->json(['ResultCode' => 1, 'ResultDesc' => $e->getMessage()], $e->status());
        } catch (\Throwable $e) {
            Log::error('M-Pesa callback failed: '.$e->getMessage(), ['school_id' => $setting->school_id]);

            return response()->json(['ResultCode' => 1, 'ResultDesc' => 'Callback processing failed'], 500);
        }
    }

    private function authorizeTransaction(FmFeesTransaction $transaction, $user): void
    {
        abort_unless((int) $transaction->school_id === (int) $user->school_id, 403);

        if ((int) $user->role_id === 2) {
            $student = SmStudent::withoutGlobalScopes()->find($transaction->student_id);
            abort_unless($student && (int) $student->user_id === (int) $user->id, 403);
        }

        if ((int) $user->role_id === 3) {
            $student = SmStudent::withoutGlobalScopes()->find($transaction->student_id);
            $parent = $student ? \App\Models\SmParent::withoutGlobalScopes()->find($student->parent_id) : null;
            abort_unless($parent && (int) $parent->user_id === (int) $user->id, 403);
        }
    }

    private function stkResponse(Request $request, int $transactionId, bool $ok, string $message, ?SmMpesaTransaction $record = null)
    {
        if ($request->wantsJson()) {
            return response()->json([
                'success' => $ok,
                'message' => $message,
                'checkout_request_id' => $record->checkout_request_id ?? null,
            ], $ok ? 200 : 422);
        }

        return redirect()->route('mpesa.pay', $transactionId)
            ->with($ok ? 'success' : 'error', $message);
    }
}
