<?php

namespace App\Services\Messaging;

use App\Models\SmMessageLog;
use App\Models\SmMessageOptOut;
use App\Models\SmMessageSetting;
use App\Models\SmMessageTemplate;
use App\Services\Messaging\Transports\SmsTransport;
use App\Services\Messaging\Transports\WhatsAppTransport;
use Illuminate\Support\Facades\DB;
use Throwable;

class MessageService
{
    public function __construct(
        private SmsTransport $sms,
        private WhatsAppTransport $whatsapp
    ) {
    }

    public function settingsForSchool(int $schoolId): SmMessageSetting
    {
        $setting = SmMessageSetting::where('school_id', $schoolId)->first();
        if ($setting) {
            return $setting;
        }

        $defaults = config('messaging.defaults', []);

        return SmMessageSetting::firstOrCreate(
            ['school_id' => $schoolId],
            [
                'sms_enabled' => $defaults['sms_enabled'] ?? 1,
                'whatsapp_enabled' => $defaults['whatsapp_enabled'] ?? 0,
                'sms_cost' => $defaults['sms_cost'] ?? 0.80,
                'whatsapp_cost' => $defaults['whatsapp_cost'] ?? 0.50,
                'monthly_message_cap' => $defaults['monthly_message_cap'] ?? 1000,
                'monthly_cost_cap' => $defaults['monthly_cost_cap'] ?? 5000,
                'rate_limit_per_minute' => $defaults['rate_limit_per_minute'] ?? 60,
            ]
        );
    }

    public function settingsPageData(int $schoolId): array
    {
        $settings = $this->settingsForSchool($schoolId);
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

        return compact('settings', 'templates', 'logs', 'optouts');
    }

    public function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            return '254'.substr($digits, 1);
        }

        if (str_starts_with($digits, '254')) {
            return $digits;
        }

        if (strlen($digits) === 9) {
            return '254'.$digits;
        }

        return $digits;
    }

    public function schoolName(int $schoolId): string
    {
        $name = DB::table('sm_general_settings')->where('school_id', $schoolId)->value('school_name');
        if (! $name) {
            $name = DB::table('sm_schools')->where('id', $schoolId)->value('school_name');
        }

        return (string) ($name ?: config('app.name', 'School'));
    }

    public function resolveTemplateBody(int $schoolId, string $templateKey, string $channel): string
    {
        $row = SmMessageTemplate::where('school_id', $schoolId)
            ->where('template_key', $templateKey)
            ->where('channel', $channel)
            ->where('active_status', 1)
            ->first();

        if ($row && trim((string) $row->body) !== '') {
            return (string) $row->body;
        }

        return MessageTemplates::body($templateKey);
    }

    public function render(string $body, int $schoolId, array $data = []): string
    {
        $schoolName = $this->schoolName($schoolId);
        $data['school_name'] = $schoolName;

        foreach ($data as $key => $value) {
            $body = str_replace('['.$key.']', (string) $value, $body);
        }

        $body = preg_replace('/\[[a-z0-9_]+\]/i', '', $body);
        $body = trim(preg_replace('/\s+/', ' ', $body));

        if ($schoolName !== '' && stripos($body, $schoolName) === false) {
            $body = trim($body.' - '.$schoolName);
        }

        return $body;
    }

    public function optOut(int $schoolId, string $phone, string $channel = 'all', ?string $reason = null): ?SmMessageOptOut
    {
        $phone = $this->normalizePhone($phone);
        if ($phone === '') {
            return null;
        }

        return SmMessageOptOut::firstOrCreate(
            [
                'school_id' => $schoolId,
                'phone' => $phone,
                'channel' => in_array($channel, ['sms', 'whatsapp', 'all'], true) ? $channel : 'all',
            ],
            ['reason' => $reason]
        );
    }

    public function isOptedOut(int $schoolId, ?string $phone, string $channel): bool
    {
        $phone = $this->normalizePhone($phone);
        if ($phone === '') {
            return false;
        }

        return SmMessageOptOut::where('school_id', $schoolId)
            ->where('phone', $phone)
            ->where(function ($query) use ($channel): void {
                $query->where('channel', 'all')
                    ->orWhere('channel', $channel)
                    ->orWhereNull('channel');
            })
            ->exists();
    }

    /**
     * Send one message for one channel. Opt-out, duplicate key, cost cap and
     * rate limit are checked on the server before any gateway call.
     */
    public function sendTemplate(
        int $schoolId,
        string $templateKey,
        string $channel,
        ?string $phone,
        array $data = [],
        ?string $dedupeKey = null,
        ?int $studentId = null,
        ?string $recipientName = null
    ): SmMessageLog {
        $channel = $channel === 'whatsapp' ? 'whatsapp' : 'sms';
        $phone = $this->normalizePhone($phone);
        $message = $this->render($this->resolveTemplateBody($schoolId, $templateKey, $channel), $schoolId, $data);
        $settings = $this->settingsForSchool($schoolId);

        if ($phone === '') {
            return $this->recordBlocked($schoolId, $templateKey, $channel, $phone, $message, $data, 'no_phone', $studentId, $recipientName, $dedupeKey);
        }

        if ($this->isOptedOut($schoolId, $phone, $channel)) {
            return $this->recordBlocked($schoolId, $templateKey, $channel, $phone, $message, $data, 'opt_out', $studentId, $recipientName, $dedupeKey);
        }

        return DB::transaction(function () use ($schoolId, $templateKey, $channel, $phone, $message, $data, $dedupeKey, $studentId, $recipientName, $settings) {
            if ($dedupeKey) {
                $existing = SmMessageLog::where('school_id', $schoolId)
                    ->where('dedupe_key', $dedupeKey)
                    ->whereIn('status', ['sent', 'queued', 'failed'])
                    ->first();

                if ($existing) {
                    return $existing;
                }
            }

            $cost = $channel === 'whatsapp' ? (float) $settings->whatsapp_cost : (float) $settings->sms_cost;

            $start = now()->startOfMonth();
            $usageQuery = SmMessageLog::where('school_id', $schoolId)
                ->where('created_at', '>=', $start)
                ->whereIn('status', ['sent', 'queued', 'failed']);

            $usedCount = (clone $usageQuery)->count();
            $usedCost = (float) (clone $usageQuery)->sum('cost');

            $messageCap = (int) $settings->monthly_message_cap;
            $costCap = (float) $settings->monthly_cost_cap;
            if (($messageCap <= 0) || ($usedCount + 1) > $messageCap || ($usedCost + $cost) > $costCap) {
                return $this->recordBlocked($schoolId, $templateKey, $channel, $phone, $message, $data, 'cost_cap', $studentId, $recipientName, $dedupeKey);
            }

            $rateLimit = max(1, (int) $settings->rate_limit_per_minute);
            $recent = SmMessageLog::where('school_id', $schoolId)
                ->whereIn('status', ['sent', 'queued', 'failed'])
                ->where('created_at', '>=', now()->subMinute())
                ->count();

            $log = SmMessageLog::create([
                'school_id' => $schoolId,
                'template_key' => $templateKey,
                'channel' => $channel,
                'recipient_phone' => $phone,
                'recipient_name' => $recipientName,
                'student_id' => $studentId,
                'dedupe_key' => $dedupeKey,
                'message' => $message,
                'context' => $data,
                'status' => 'queued',
                'attempts' => 0,
                'max_attempts' => (int) config('messaging.max_attempts', 3),
                'cost' => $cost,
            ]);

            if ($recent >= $rateLimit) {
                $log->next_retry_at = now()->addMinute();
                $log->save();

                return $log;
            }

            return $this->attemptSend($log);
        });
    }

    /**
     * Send to every enabled channel for the school.
     *
     * @return SmMessageLog[]
     */
    public function sendAll(
        int $schoolId,
        string $templateKey,
        ?string $phone,
        array $data = [],
        ?string $dedupeBase = null,
        ?int $studentId = null,
        ?string $recipientName = null
    ): array {
        $settings = $this->settingsForSchool($schoolId);

        $channels = [];
        if ((int) $settings->sms_enabled === 1) {
            $channels[] = 'sms';
        }
        if ((int) $settings->whatsapp_enabled === 1 || $this->whatsapp->webhookForSchool($schoolId)) {
            $channels[] = 'whatsapp';
        }

        $logs = [];
        foreach ($channels as $channel) {
            $dedupeKey = $dedupeBase ? $dedupeBase.'|'.$channel : null;
            $logs[] = $this->sendTemplate($schoolId, $templateKey, $channel, $phone, $data, $dedupeKey, $studentId, $recipientName);
        }

        return $logs;
    }

    public function receipt(int $schoolId, ?string $phone, array $data, ?int $studentId = null, ?string $recipientName = null, ?string $dedupeBase = null): array
    {
        $dedupeBase ??= 'receipt:'.($data['receipt'] ?? '');

        return $this->sendAll($schoolId, 'receipt', $phone, $data, $dedupeBase, $studentId, $recipientName);
    }

    public function feeReminder(int $schoolId, ?string $phone, array $data, ?int $studentId = null, ?string $recipientName = null, ?string $date = null): array
    {
        $date ??= now()->toDateString();
        $dedupeBase = 'fee_reminder:'.($studentId ?? '0').':'.$date;

        return $this->sendAll($schoolId, 'fee_reminder', $phone, $data, $dedupeBase, $studentId, $recipientName);
    }

    public function absentAlert(int $schoolId, ?string $phone, array $data, ?int $studentId = null, ?string $recipientName = null, ?string $date = null): array
    {
        $date ??= now()->toDateString();
        $dedupeBase = 'absent_alert:'.($studentId ?? '0').':'.$date;

        return $this->sendAll($schoolId, 'absent_alert', $phone, $data, $dedupeBase, $studentId, $recipientName);
    }

    public function reportReady(int $schoolId, ?string $phone, array $data, ?int $studentId = null, ?string $recipientName = null): array
    {
        $term = $data['term'] ?? now()->toDateString();
        $dedupeBase = 'report_ready:'.($studentId ?? '0').':'.$term;

        return $this->sendAll($schoolId, 'report_ready', $phone, $data, $dedupeBase, $studentId, $recipientName);
    }

    public function termOpening(int $schoolId, ?string $phone, array $data, ?int $studentId = null, ?string $recipientName = null): array
    {
        $term = $data['term'] ?? '';
        $date = $data['date'] ?? now()->toDateString();
        $dedupeBase = 'term_opening:'.($studentId ?? '0').':'.$term.':'.$date;

        return $this->sendAll($schoolId, 'term_opening', $phone, $data, $dedupeBase, $studentId, $recipientName);
    }

    /**
     * Retry due queued/failed messages. Returns the number of rows attempted.
     */
    public function processDue(?int $schoolId = null): int
    {
        $logs = SmMessageLog::when($schoolId, function ($query) use ($schoolId): void {
            $query->where('school_id', $schoolId);
        })
            ->whereIn('status', ['queued', 'failed'])
            ->whereNotNull('next_retry_at')
            ->where('next_retry_at', '<=', now())
            ->whereColumn('attempts', '<', 'max_attempts')
            ->orderBy('id')
            ->limit(200)
            ->get();

        $processed = 0;

        foreach ($logs as $log) {
            if ($this->isOptedOut((int) $log->school_id, $log->recipient_phone, $log->channel)) {
                $log->status = 'blocked';
                $log->block_reason = 'opt_out';
                $log->next_retry_at = null;
                $log->save();
                continue;
            }

            $settings = $this->settingsForSchool((int) $log->school_id);
            $rateLimit = max(1, (int) $settings->rate_limit_per_minute);
            $recentSent = SmMessageLog::where('school_id', $log->school_id)
                ->where('status', 'sent')
                ->where('sent_at', '>=', now()->subMinute())
                ->count();

            if ($recentSent >= $rateLimit) {
                $log->next_retry_at = now()->addMinute();
                $log->save();
                continue;
            }

            $this->attemptSend($log);
            $processed++;
        }

        return $processed;
    }

    private function attemptSend(SmMessageLog $log): SmMessageLog
    {
        $log->attempts = (int) $log->attempts + 1;

        try {
            $result = $log->channel === 'whatsapp'
                ? $this->whatsapp->send($log)
                : $this->sms->send($log);
        } catch (Throwable $e) {
            $result = ['ok' => false, 'retryable' => true, 'error' => $e->getMessage()];
        }

        if (! empty($result['ok'])) {
            $log->status = 'sent';
            $log->sent_at = now();
            $log->provider_message_id = $result['id'] ?? null;
            $log->error = null;
            $log->next_retry_at = null;
        } else {
            $log->status = 'failed';
            $log->error = substr((string) ($result['error'] ?? 'Send failed'), 0, 500);

            $retryable = (bool) ($result['retryable'] ?? false);
            $maxAttempts = (int) ($log->max_attempts ?: config('messaging.max_attempts', 3));

            if ($retryable && $log->attempts < $maxAttempts) {
                $delays = config('messaging.retry_delays', [1, 5, 30]);
                $index = max(0, $log->attempts - 1);
                if (! isset($delays[$index])) {
                    $index = count($delays) - 1;
                }
                $minutes = $delays[$index] ?? 5;
                $log->next_retry_at = now()->addMinutes($minutes);
            } else {
                $log->next_retry_at = null;
            }
        }

        $log->save();

        return $log;
    }

    private function recordBlocked(
        int $schoolId,
        string $templateKey,
        string $channel,
        string $phone,
        string $message,
        array $data,
        string $reason,
        ?int $studentId,
        ?string $recipientName,
        ?string $dedupeKey
    ): SmMessageLog {
        return SmMessageLog::create([
            'school_id' => $schoolId,
            'template_key' => $templateKey,
            'channel' => $channel,
            'recipient_phone' => $phone !== '' ? $phone : null,
            'recipient_name' => $recipientName,
            'student_id' => $studentId,
            'dedupe_key' => $dedupeKey,
            'message' => $message,
            'context' => $data,
            'status' => 'blocked',
            'block_reason' => $reason,
            'attempts' => 0,
            'max_attempts' => (int) config('messaging.max_attempts', 3),
            'cost' => 0,
        ]);
    }
}
