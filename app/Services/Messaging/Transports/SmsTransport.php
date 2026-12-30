<?php

namespace App\Services\Messaging\Transports;

use AfricasTalking\SDK\AfricasTalking;
use App\Models\SmMessageLog;
use App\Models\SmSmsGateway;
use Throwable;

class SmsTransport
{
    /**
     * Send one SMS through the school's own active SMS gateway.
     *
     * @return array{ok: bool, id?: string|null, error?: string|null, retryable?: bool}
     */
    public function send(SmMessageLog $log): array
    {
        $gateway = SmSmsGateway::where('school_id', $log->school_id)
            ->where('active_status', 1)
            ->first();

        if (! $gateway) {
            return ['ok' => false, 'retryable' => false, 'error' => 'No active SMS gateway for this school.'];
        }

        if ($gateway->gateway_name === 'AfricaTalking') {
            if (! $gateway->africatalking_username || ! $gateway->africatalking_api_key) {
                return ['ok' => false, 'retryable' => false, 'error' => 'AfricaTalking credentials are missing.'];
            }

            if (! class_exists(AfricasTalking::class)) {
                return ['ok' => false, 'retryable' => false, 'error' => 'AfricaTalking SDK is not installed.'];
            }

            try {
                $at = new AfricasTalking($gateway->africatalking_username, $gateway->africatalking_api_key);
                $response = $at->sms()->send([
                    'to' => $log->recipient_phone,
                    'message' => $log->message,
                ]);

                $messageId = data_get($response, 'SMSMessageData.Recipients.0.messageId');

                return ['ok' => true, 'id' => $messageId ? (string) $messageId : null, 'retryable' => false];
            } catch (Throwable $e) {
                return ['ok' => false, 'retryable' => true, 'error' => 'AfricaTalking: '.$e->getMessage()];
            }
        }

        if ($gateway->gateway_type === 'custom' && function_exists('send_custom_sms')) {
            try {
                send_custom_sms($log->recipient_phone, $log->message, $gateway);

                return ['ok' => true, 'retryable' => false];
            } catch (Throwable $e) {
                return ['ok' => false, 'retryable' => true, 'error' => 'Custom SMS gateway: '.$e->getMessage()];
            }
        }

        return ['ok' => false, 'retryable' => false, 'error' => 'SMS gateway not supported for reminders: '.$gateway->gateway_name];
    }
}
