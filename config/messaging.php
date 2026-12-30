<?php

return [
    /* Maximum delivery attempts for a failed message before it stops retrying. */
    'max_attempts' => env('MESSAGING_MAX_ATTEMPTS', 3),

    /* Minutes to wait after attempt 1, 2, 3 before the retry queue tries again. */
    'retry_delays' => [1, 5, 30],

    'timeout' => env('MESSAGING_HTTP_TIMEOUT', 20),

    /*
     | Optional server-to-server WhatsApp gateway webhook. A school can set its
     | own webhook in the messaging settings page; this value is the fallback.
     */
    'whatsapp_webhook' => env('MESSAGING_WHATSAPP_WEBHOOK'),

    /*
     | Defaults for a school with no sm_message_settings row yet. All costs are
     | in KES. The cap stops new messages once the school reaches its budget.
     */
    'defaults' => [
        'sms_enabled' => 1,
        'whatsapp_enabled' => 0,
        'sms_cost' => 0.80,
        'whatsapp_cost' => 0.50,
        'monthly_message_cap' => 1000,
        'monthly_cost_cap' => 5000,
        'rate_limit_per_minute' => 60,
    ],
];
