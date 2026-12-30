<?php

namespace App\Http\Controllers;

use App\Models\SmMessageLog;
use App\Models\SmMessageOptOut;
use App\Models\SmMessageTemplate;
use App\Services\Messaging\MessageService;
use App\Services\Messaging\MessageTemplates;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MessagingController extends Controller
{
    public function __construct(private MessageService $messages)
    {
    }

    private function authorizeAdmin(): void
    {
        $user = Auth::user();
        abort_unless($user && in_array((int) $user->role_id, [1, 5], true), 403, 'Only school admins can manage messaging.');
    }

    public function settings()
    {
        $this->authorizeAdmin();

        $schoolId = (int) Auth::user()->school_id;
        $settings = $this->messages->settingsForSchool($schoolId);

        $custom = SmMessageTemplate::where('school_id', $schoolId)->get();
        $templates = [];
        foreach (MessageTemplates::keys() as $key) {
            foreach (['sms', 'whatsapp'] as $channel) {
                $row = $custom->where('template_key', $key)->where('channel', $channel)->first();
                $templates[$key][$channel] = $row ? $row->body : MessageTemplates::body($key);
            }
        }

        $logs = SmMessageLog::where('school_id', $schoolId)->orderByDesc('id')->limit(100)->get();
        $optouts = SmMessageOptOut::where('school_id', $schoolId)->orderByDesc('id')->get();

        return view('backEnd.systemSettings.messagingSettings', compact('settings', 'templates', 'logs', 'optouts'));
    }

    public function saveSettings(Request $request)
    {
        $this->authorizeAdmin();
        $schoolId = (int) Auth::user()->school_id;

        $data = $request->validate([
            'sms_enabled' => ['nullable', 'boolean'],
            'whatsapp_enabled' => ['nullable', 'boolean'],
            'sms_cost' => ['required', 'numeric', 'min:0', 'max:1000'],
            'whatsapp_cost' => ['required', 'numeric', 'min:0', 'max:1000'],
            'monthly_message_cap' => ['required', 'integer', 'min:1', 'max:1000000'],
            'monthly_cost_cap' => ['required', 'numeric', 'min:0.01', 'max:100000000'],
            'rate_limit_per_minute' => ['required', 'integer', 'min:1', 'max:10000'],
            'whatsapp_webhook' => ['nullable', 'url', 'max:500'],
            'templates' => ['nullable', 'array'],
            'templates.*.sms' => ['nullable', 'string', 'max:1000'],
            'templates.*.whatsapp' => ['nullable', 'string', 'max:1000'],
        ]);

        $templateInput = $request->input('templates', []);
        foreach ($templateInput as $key => $channels) {
            if (! in_array($key, MessageTemplates::keys(), true) || ! is_array($channels)) {
                continue;
            }
            foreach (['sms', 'whatsapp'] as $channel) {
                $body = trim((string) ($channels[$channel] ?? ''));
                if ($body !== '' && ! str_contains($body, '[school_name]')) {
                    throw ValidationException::withMessages([
                        "templates.$key.$channel" => 'The template must include [school_name].',
                    ]);
                }
            }
        }

        $settings = $this->messages->settingsForSchool($schoolId);
        $settings->sms_enabled = $request->boolean('sms_enabled') ? 1 : 0;
        $settings->whatsapp_enabled = $request->boolean('whatsapp_enabled') ? 1 : 0;
        $settings->sms_cost = $data['sms_cost'];
        $settings->whatsapp_cost = $data['whatsapp_cost'];
        $settings->monthly_message_cap = $data['monthly_message_cap'];
        $settings->monthly_cost_cap = $data['monthly_cost_cap'];
        $settings->rate_limit_per_minute = $data['rate_limit_per_minute'];
        $settings->whatsapp_webhook = $data['whatsapp_webhook'] ?? null;
        $settings->save();

        foreach ($templateInput as $key => $channels) {
            if (! in_array($key, MessageTemplates::keys(), true) || ! is_array($channels)) {
                continue;
            }
            foreach (['sms', 'whatsapp'] as $channel) {
                $body = trim((string) ($channels[$channel] ?? ''));
                if ($body === '') {
                    continue;
                }
                SmMessageTemplate::updateOrCreate(
                    ['school_id' => $schoolId, 'template_key' => $key, 'channel' => $channel],
                    ['body' => $body, 'subject' => MessageTemplates::subject($key), 'active_status' => 1]
                );
            }
        }

        return redirect()->route('messaging.settings')->with('success', 'Messaging settings saved.');
    }

    public function optOut(Request $request)
    {
        $this->authorizeAdmin();
        $schoolId = (int) Auth::user()->school_id;

        $data = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'channel' => ['required', Rule::in(['all', 'sms', 'whatsapp'])],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $optout = $this->messages->optOut($schoolId, $data['phone'], $data['channel'], $data['reason'] ?? null);
        if (! $optout) {
            throw ValidationException::withMessages(['phone' => 'Enter a valid phone number.']);
        }

        return redirect()->route('messaging.settings')->with('success', 'Opt-out saved.');
    }

    public function removeOptOut($id)
    {
        $this->authorizeAdmin();
        $schoolId = (int) Auth::user()->school_id;

        SmMessageOptOut::where('school_id', $schoolId)->where('id', $id)->delete();

        return redirect()->route('messaging.settings')->with('success', 'Opt-out removed.');
    }

    public function sendFeeReminder($student)
    {
        $this->authorizeAdmin();
        $schoolId = (int) Auth::user()->school_id;

        $studentRow = $this->findStudent($schoolId, (int) $student);
        $phone = $this->studentPhone($studentRow);
        $studentName = trim(($studentRow->first_name ?? '').' '.($studentRow->last_name ?? '')) ?: ($studentRow->full_name ?? 'Student');

        $balance = (float) DB::table('fm_fees_invoice_chields as c')
            ->join('fm_fees_invoices as i', 'i.id', '=', 'c.fees_invoice_id')
            ->where('i.school_id', $schoolId)
            ->where('i.student_id', $studentRow->id)
            ->where('c.school_id', $schoolId)
            ->sum('c.due_amount');

        $dueDate = DB::table('fm_fees_invoices')
            ->where('school_id', $schoolId)
            ->where('student_id', $studentRow->id)
            ->whereNotNull('due_date')
            ->min('due_date');

        $logs = $this->messages->feeReminder($schoolId, $phone, [
            'student_name' => $studentName,
            'balance' => number_format(max(0, $balance), 2),
            'due_date' => $dueDate ?: now()->toDateString(),
        ], (int) $studentRow->id, $studentName);

        return $this->noticeResponse($logs, 'Fee reminder');
    }

    public function sendNotice(Request $request)
    {
        $this->authorizeAdmin();
        $schoolId = (int) Auth::user()->school_id;

        $data = $request->validate([
            'template' => ['required', Rule::in(MessageTemplates::keys())],
            'student_id' => ['required', 'integer'],
            'date' => ['nullable', 'string', 'max:40'],
            'term' => ['nullable', 'string', 'max:40'],
            'report' => ['nullable', 'string', 'max:200'],
            'note' => ['nullable', 'string', 'max:200'],
            'receipt' => ['nullable', 'string', 'max:40'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'balance' => ['nullable', 'numeric', 'min:0'],
            'due_date' => ['nullable', 'string', 'max:40'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $studentRow = $this->findStudent($schoolId, (int) $data['student_id']);
        $phone = $data['phone'] ?? $this->studentPhone($studentRow);
        $studentName = trim(($studentRow->first_name ?? '').' '.($studentRow->last_name ?? '')) ?: ($studentRow->full_name ?? 'Student');

        $payload = [
            'student_name' => $studentName,
            'date' => $data['date'] ?? now()->toDateString(),
            'term' => $data['term'] ?? '',
            'report' => $data['report'] ?? '',
            'note' => $data['note'] ?? '',
            'receipt' => $data['receipt'] ?? '',
            'amount' => isset($data['amount']) ? number_format((float) $data['amount'], 2) : '0.00',
            'balance' => isset($data['balance']) ? number_format((float) $data['balance'], 2) : '0.00',
            'due_date' => $data['due_date'] ?? now()->toDateString(),
            'admission_no' => (string) ($studentRow->admission_no ?? ''),
        ];

        $key = $data['template'];
        $studentId = (int) $studentRow->id;

        $logs = match ($key) {
            'fee_reminder' => $this->messages->feeReminder($schoolId, $phone, $payload, $studentId, $studentName),
            'absent_alert' => $this->messages->absentAlert($schoolId, $phone, $payload, $studentId, $studentName),
            'report_ready' => $this->messages->reportReady($schoolId, $phone, $payload, $studentId, $studentName),
            'term_opening' => $this->messages->termOpening($schoolId, $phone, $payload, $studentId, $studentName),
            'receipt' => $this->messages->receipt($schoolId, $phone, $payload, $studentId, $studentName, 'receipt:'.($payload['receipt'] ?: $studentId.':'.now()->toDateString())),
            default => [],
        };

        return $this->noticeResponse($logs, MessageTemplates::labels()[$key] ?? 'Message');
    }

    private function findStudent(int $schoolId, int $studentId)
    {
        $student = DB::table('sm_students')
            ->where('id', $studentId)
            ->where('school_id', $schoolId)
            ->first();

        abort_unless($student, 404);

        return $student;
    }

    private function studentPhone($student): ?string
    {
        if (! empty($student->mobile)) {
            return (string) $student->mobile;
        }

        if (! empty($student->parent_id)) {
            $guardian = DB::table('sm_parents')
                ->where('id', $student->parent_id)
                ->where('school_id', $student->school_id)
                ->first();

            if ($guardian && ! empty($guardian->guardians_mobile)) {
                return (string) $guardian->guardians_mobile;
            }
        }

        return null;
    }

    private function noticeResponse(array $logs, string $label)
    {
        $statuses = array_map(fn ($log) => $log->status.($log->block_reason ? ' ('.$log->block_reason.')' : ''), $logs);
        $summary = $statuses ? implode(', ', $statuses) : 'not sent (no channel enabled)';

        return redirect()->route('messaging.settings')->with('success', $label.' result: '.$summary.'.');
    }
}
