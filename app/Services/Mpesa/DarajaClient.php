<?php

namespace App\Services\Mpesa;

use App\Models\SmMpesaSetting;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class DarajaClient
{
    public function baseUrl(SmMpesaSetting $setting): string
    {
        $mode = $setting->mode === 'production' ? 'production' : 'sandbox';

        return rtrim((string) config('mpesa.base_url.'.$mode), '/');
    }

    public function accessToken(SmMpesaSetting $setting): string
    {
        $response = Http::asForm()
            ->timeout((int) config('mpesa.timeout', 20))
            ->withBasicAuth((string) $setting->consumer_key, (string) $setting->consumer_secret)
            ->get($this->baseUrl($setting).'/oauth/v1/generate?grant_type=client_credentials');

        if (! $response->successful()) {
            throw new RuntimeException('Daraja token request failed with HTTP '.$response->status());
        }

        $token = $response->json('access_token');
        if (! $token) {
            throw new RuntimeException('Daraja token response had no access_token.');
        }

        return (string) $token;
    }

    public function stkPush(SmMpesaSetting $setting, array $params): array
    {
        $timestamp = date('YmdHis');
        $password = base64_encode($setting->shortcode.$setting->passkey.$timestamp);
        $isTill = $setting->shortcode_type === 'till';

        $payload = [
            'BusinessShortCode' => (string) $setting->shortcode,
            'Password' => $password,
            'Timestamp' => $timestamp,
            'TransactionType' => $isTill ? 'CustomerBuyGoodsOnline' : 'CustomerPayBillOnline',
            'Amount' => (int) round((float) $params['amount']),
            'PartyA' => (string) $params['phone'],
            'PartyB' => (string) $setting->shortcode,
            'PhoneNumber' => (string) $params['phone'],
            'CallBackURL' => (string) $params['callback_url'],
            'AccountReference' => (string) $params['account_reference'],
            'TransactionDesc' => (string) ($params['description'] ?? 'School fees'),
        ];

        $response = Http::withToken($this->accessToken($setting))
            ->acceptJson()
            ->timeout((int) config('mpesa.timeout', 20))
            ->post($this->baseUrl($setting).'/mpesa/stkpush/v1/processrequest', $payload);

        if (! $response->successful()) {
            throw new RuntimeException('Daraja STK Push failed with HTTP '.$response->status());
        }

        return (array) $response->json();
    }

    public function normalizePhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if (str_starts_with($digits, '254')) {
            $normalized = $digits;
        } elseif (str_starts_with($digits, '0')) {
            $normalized = '254'.substr($digits, 1);
        } elseif (strlen($digits) === 9 && ($digits[0] === '7' || $digits[0] === '1')) {
            $normalized = '254'.$digits;
        } else {
            return null;
        }

        return preg_match('/^254(7|1)\d{8}$/', $normalized) ? $normalized : null;
    }
}
