<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Pay fees with M-Pesa</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6fb; color: #1f2937; margin: 0; padding: 24px; }
        .card { max-width: 520px; margin: 0 auto; background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 20px; }
        h1 { font-size: 21px; margin: 0 0 12px; }
        .amount { font-size: 28px; font-weight: bold; color: #0f766e; margin: 12px 0; }
        label { display: block; font-size: 13px; font-weight: bold; margin: 12px 0 4px; }
        input { width: 100%; box-sizing: border-box; padding: 9px; border: 1px solid #cbd5e1; border-radius: 6px; }
        button { margin-top: 14px; background: #0f766e; color: #fff; border: 0; border-radius: 6px; padding: 10px 16px; width: 100%; cursor: pointer; }
        .muted { color: #6b7280; font-size: 13px; }
        .alert { padding: 10px 12px; border-radius: 6px; margin-bottom: 12px; font-size: 14px; }
        .ok { background: #dcfce7; color: #166534; }
        .err { background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>
<div class="card">
    <h1>Pay school fees with M-Pesa</h1>
    @if (session('success'))
        <div class="alert ok">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert err">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert err">{{ $errors->first() }}</div>
    @endif

    <p class="muted">Student: {{ $student->first_name ?? '' }} {{ $student->last_name ?? '' }} ({{ $student->admission_no ?? '' }})</p>
    <p class="muted">Amount due on this invoice</p>
    <div class="amount">{{ number_format((float) $amount, 2) }}</div>

    @if (! $setting || ! $setting->isConfigured() || (int) $setting->active_status !== 1)
        <div class="alert err">M-Pesa is not active for this school yet. Please contact the school office.</div>
    @else
        <form method="POST" action="{{ route('mpesa.stkpush') }}">
            @csrf
            <input type="hidden" name="transaction_id" value="{{ $feesTransaction->id }}">
            <label for="phone">M-Pesa phone number</label>
            <input id="phone" name="phone" value="{{ old('phone', Auth::user()->phone_number ?? '') }}" placeholder="07XX XXX XXX" required maxlength="20">
            <p class="muted">The server sets the amount from this invoice. You will get an STK push prompt on your phone.</p>
            <button type="submit">Send M-Pesa request</button>
        </form>
    @endif
</div>
</body>
</html>
