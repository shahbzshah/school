<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Messaging settings</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6fb; color: #1f2937; margin: 0; padding: 24px; }
        .wrap { max-width: 980px; margin: 0 auto; }
        .card { background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 20px; margin-bottom: 18px; }
        h1 { font-size: 22px; margin: 0 0 8px; }
        h2 { font-size: 17px; margin: 0 0 12px; }
        h3 { font-size: 14px; margin: 16px 0 6px; }
        label { display: block; font-size: 13px; font-weight: bold; margin-bottom: 4px; }
        input, select, textarea { width: 100%; box-sizing: border-box; padding: 8px; border: 1px solid #cbd5e1; border-radius: 6px; margin-bottom: 12px; }
        textarea { min-height: 62px; font-family: Arial, sans-serif; }
        .row { display: flex; gap: 12px; flex-wrap: wrap; }
        .row .field { flex: 1; min-width: 180px; }
        button { background: #0f766e; color: #fff; border: 0; border-radius: 6px; padding: 10px 16px; cursor: pointer; }
        button.small { padding: 5px 10px; font-size: 12px; background: #475569; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th, td { text-align: left; border-bottom: 1px solid #e5e7eb; padding: 7px 6px; vertical-align: top; }
        .muted { color: #6b7280; font-size: 13px; }
        .alert { padding: 10px 12px; border-radius: 6px; margin-bottom: 12px; }
        .ok { background: #dcfce7; color: #166534; }
        .err { background: #fee2e2; color: #991b1b; }
        .status-sent { color: #166534; font-weight: bold; }
        .status-blocked, .status-failed { color: #991b1b; font-weight: bold; }
        .status-queued { color: #92400e; font-weight: bold; }
        .check { display: flex; align-items: center; gap: 8px; margin-bottom: 12px; font-weight: normal; }
        .check input { width: auto; margin: 0; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="card">
        <h1>Messaging settings</h1>
        <p class="muted">Send fee reminders, receipts, absent alerts, report notices and term opening notices. Each school keeps its own templates, opt-outs, send log and cost cap. Only single transactional messages are sent — no bulk blasts.</p>
        @if (session('success'))
            <div class="alert ok">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert err">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('messaging.settings.save') }}">
            @csrf
            <div class="row">
                <div class="field">
                    <label class="check"><input type="checkbox" name="sms_enabled" value="1" {{ old('sms_enabled', $settings->sms_enabled) ? 'checked' : '' }}> Turn on SMS</label>
                </div>
                <div class="field">
                    <label class="check"><input type="checkbox" name="whatsapp_enabled" value="1" {{ old('whatsapp_enabled', $settings->whatsapp_enabled) ? 'checked' : '' }}> Turn on WhatsApp</label>
                </div>
            </div>

            <div class="row">
                <div class="field">
                    <label for="sms_cost">Cost per SMS (KES)</label>
                    <input id="sms_cost" name="sms_cost" type="number" step="0.01" min="0" value="{{ old('sms_cost', $settings->sms_cost) }}" required>
                </div>
                <div class="field">
                    <label for="whatsapp_cost">Cost per WhatsApp message (KES)</label>
                    <input id="whatsapp_cost" name="whatsapp_cost" type="number" step="0.01" min="0" value="{{ old('whatsapp_cost', $settings->whatsapp_cost) }}" required>
                </div>
            </div>

            <div class="row">
                <div class="field">
                    <label for="monthly_message_cap">Monthly message cap</label>
                    <input id="monthly_message_cap" name="monthly_message_cap" type="number" min="1" value="{{ old('monthly_message_cap', $settings->monthly_message_cap) }}" required>
                </div>
                <div class="field">
                    <label for="monthly_cost_cap">Monthly cost cap (KES)</label>
                    <input id="monthly_cost_cap" name="monthly_cost_cap" type="number" step="0.01" min="0.01" value="{{ old('monthly_cost_cap', $settings->monthly_cost_cap) }}" required>
                </div>
                <div class="field">
                    <label for="rate_limit_per_minute">Rate limit (messages per minute)</label>
                    <input id="rate_limit_per_minute" name="rate_limit_per_minute" type="number" min="1" value="{{ old('rate_limit_per_minute', $settings->rate_limit_per_minute) }}" required>
                </div>
            </div>

            <label for="whatsapp_webhook">WhatsApp webhook URL (optional)</label>
            <input id="whatsapp_webhook" name="whatsapp_webhook" type="url" placeholder="https://..." value="{{ old('whatsapp_webhook', $settings->whatsapp_webhook) }}">

            <h2>Templates</h2>
            <p class="muted">Every template must include <code>[school_name]</code>. Use placeholders in square brackets, for example <code>[student_name]</code>, <code>[balance]</code>, <code>[date]</code>.</p>

            @foreach (\App\Services\Messaging\MessageTemplates::labels() as $key => $label)
                <h3>{{ $label }}</h3>
                <div class="row">
                    <div class="field">
                        <label for="tpl_{{ $key }}_sms">SMS</label>
                        <textarea id="tpl_{{ $key }}_sms" name="templates[{{ $key }}][sms]">{{ old('templates.'.$key.'.sms', $templates[$key]['sms']) }}</textarea>
                    </div>
                    <div class="field">
                        <label for="tpl_{{ $key }}_whatsapp">WhatsApp</label>
                        <textarea id="tpl_{{ $key }}_whatsapp" name="templates[{{ $key }}][whatsapp]">{{ old('templates.'.$key.'.whatsapp', $templates[$key]['whatsapp']) }}</textarea>
                    </div>
                </div>
            @endforeach

            <button type="submit">Save messaging settings</button>
        </form>
    </div>

    <div class="card">
        <h2>Send one notice</h2>
        <p class="muted">Sends one transactional message to one student's phone or guardian phone. Duplicate fee reminders for the same student on the same day are blocked.</p>
        <form method="POST" action="{{ route('messaging.send') }}">
            @csrf
            <div class="row">
                <div class="field">
                    <label for="template">Template</label>
                    <select id="template" name="template" required>
                        @foreach (\App\Services\Messaging\MessageTemplates::labels() as $key => $label)
                            <option value="{{ $key }}" {{ old('template') === $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="student_id">Student ID</label>
                    <input id="student_id" name="student_id" type="number" min="1" value="{{ old('student_id') }}" required>
                </div>
                <div class="field">
                    <label for="phone">Phone (optional)</label>
                    <input id="phone" name="phone" value="{{ old('phone') }}" placeholder="Default: student or guardian phone">
                </div>
            </div>
            <div class="row">
                <div class="field">
                    <label for="date">Date</label>
                    <input id="date" name="date" value="{{ old('date', now()->toDateString()) }}">
                </div>
                <div class="field">
                    <label for="term">Term</label>
                    <input id="term" name="term" value="{{ old('term') }}">
                </div>
                <div class="field">
                    <label for="report">Report</label>
                    <input id="report" name="report" value="{{ old('report') }}">
                </div>
            </div>
            <div class="row">
                <div class="field">
                    <label for="note">Note</label>
                    <input id="note" name="note" value="{{ old('note') }}">
                </div>
                <div class="field">
                    <label for="balance">Balance (KES)</label>
                    <input id="balance" name="balance" type="number" step="0.01" min="0" value="{{ old('balance') }}">
                </div>
                <div class="field">
                    <label for="receipt">Receipt</label>
                    <input id="receipt" name="receipt" value="{{ old('receipt') }}">
                </div>
            </div>
            <button type="submit">Send notice</button>
        </form>
    </div>

    <div class="card">
        <h2>Opt-outs</h2>
        <p class="muted">A phone number on this list gets no message for this school on the chosen channel.</p>
        <form method="POST" action="{{ route('messaging.optout') }}">
            @csrf
            <div class="row">
                <div class="field">
                    <label for="opt_phone">Phone number</label>
                    <input id="opt_phone" name="phone" value="{{ old('phone') }}" required>
                </div>
                <div class="field">
                    <label for="opt_channel">Channel</label>
                    <select id="opt_channel" name="channel">
                        <option value="all">All</option>
                        <option value="sms">SMS</option>
                        <option value="whatsapp">WhatsApp</option>
                    </select>
                </div>
                <div class="field">
                    <label for="opt_reason">Reason</label>
                    <input id="opt_reason" name="reason" value="{{ old('reason') }}">
                </div>
            </div>
            <button type="submit">Add opt-out</button>
        </form>

        @if ($optouts->count())
            <table style="margin-top: 14px;">
                <thead>
                    <tr><th>Phone</th><th>Channel</th><th>Reason</th><th>Added</th><th></th></tr>
                </thead>
                <tbody>
                @foreach ($optouts as $optout)
                    <tr>
                        <td>{{ $optout->phone }}</td>
                        <td>{{ $optout->channel }}</td>
                        <td>{{ $optout->reason }}</td>
                        <td>{{ $optout->created_at }}</td>
                        <td>
                            <form method="POST" action="{{ route('messaging.optout.remove', $optout->id) }}">
                                @csrf
                                <button type="submit" class="small">Remove</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @else
            <p class="muted" style="margin-top: 12px;">No opt-outs yet.</p>
        @endif
    </div>

    <div class="card">
        <h2>Send log (this school)</h2>
        @if ($logs->count())
            <table>
                <thead>
                    <tr><th>Time</th><th>Template</th><th>Channel</th><th>To</th><th>Status</th><th>Attempts</th><th>Cost (KES)</th><th>Message / error</th></tr>
                </thead>
                <tbody>
                @foreach ($logs as $log)
                    <tr>
                        <td>{{ $log->created_at }}</td>
                        <td>{{ $log->template_key }}</td>
                        <td>{{ $log->channel }}</td>
                        <td>{{ $log->recipient_phone }}</td>
                        <td class="status-{{ $log->status }}">
                            {{ $log->status }}{{ $log->block_reason ? ' ('.$log->block_reason.')' : '' }}
                        </td>
                        <td>{{ $log->attempts }}</td>
                        <td>{{ number_format((float) $log->cost, 2) }}</td>
                        <td>
                            {{ $log->message }}
                            @if ($log->error)
                                <div class="muted">Error: {{ $log->error }}</div>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @else
            <p class="muted">No messages sent yet.</p>
        @endif
    </div>
</div>
</body>
</html>
