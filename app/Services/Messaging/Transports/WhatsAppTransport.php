<?php

namespace App\Services\Messaging\Transports;

use App\Models\SmMessageLog;
use App\Models\SmMessageSetting;
use Illuminate\Support\Facades\Http;
use Throwable;

class WhatsAppTransport
{
    public function webhookForSchool(int $schoolId): ?string
    {
        $setting = SmMessageSetting::where('school_id', $schoolId)->first();

        $webhook = $setting->whatsapp_webhook ?? null;
        if (! $webhook) {
            $webhook = config('messaging.whatsapp_webhook');
        }
        if (! $webhook) {
            $webhook = config('mpesa.whatsapp_webhook');
        }

        return $webhook ?: null;
    }

    /**
     * Send one WhatsApp message through the school's configured webhook.
     *
     * @return array{ok: bool, id?: string|null, error?: string|null, retryable?: bool}
     */
    public function send(SmMessageLog $log): array
    {
        $webhook = $this->webhookForSchool((int) $log->school_id);

        if (! $webhook) {
            return ['ok' => false, 'retryable' => false, 'error' => 'WhatsApp is not configured for this school.'];
        }

        try {
            $payload = array_merge((array) ($log->context ?? []), [
                'to' => $log->recipient_phone,
                'message' => $log->message,
                'school_id' => $log->school_id,
                'template' => $log->template_key,
                'dedupe_key' => $log->dedupe_key,
            ]);

            $response = Http::timeout((int) config('messaging.timeout', 20))->post($webhook, $payload);

            if ($response->successful()) {
                $id = $response->json('message_id') ?? $response->json('id');

                return ['ok' => true, 'id' => $id ? (string) $id : null, 'retryable' => false];
            }

            return ['ok' => false, 'retryable' => true, 'error' => 'WhatsApp webhook HTTP '.$response->status()];
        } catch (Throwable $e) {
            return ['ok' => false, 'retryable' => true, 'error' => 'WhatsApp: '.$e->getMessage()];
        }
    }
}
