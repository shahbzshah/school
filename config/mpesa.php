<?php

return [
    /*
     | Daraja API base URLs. Each school chooses sandbox or production in its
     | own M-Pesa settings row. Keys and passkeys are stored per school.
     */
    'base_url' => [
        'sandbox' => 'https://sandbox.safaricom.co.ke',
        'production' => 'https://api.safaricom.co.ke',
    ],

    'timeout' => env('MPESA_HTTP_TIMEOUT', 20),

    /*
     | Daraja STK callbacks are not signed. We verify the source IP, the
     | per-school callback token in the URL, the school and the pending
     | CheckoutRequestID, and we compare the callback amount with the amount
     | saved on the server before any fee is credited.
     */
    'enforce_callback_ip' => env('MPESA_ENFORCE_CALLBACK_IP', true),

    'callback_ip_allowlist' => [
        '196.201.212.0/23',
        '196.201.214.0/24',
        '196.201.213.44',
        '196.201.213.114',
    ],

    /*
     | Optional server-to-server WhatsApp confirmation webhook. The payment
     | still succeeds when this is empty and a log line is written instead.
     */
    'whatsapp_webhook' => env('MPESA_WHATSAPP_WEBHOOK'),
];
