@php
    $mpesaReturnTo = $returnTo ?? '';
@endphp
<style>
    .mpl-settings label { display: block; font-size: 13px; font-weight: bold; margin-bottom: 4px; }
    .mpl-settings input[type="text"], .mpl-settings select { width: 100%; box-sizing: border-box; padding: 8px; border: 1px solid #cbd5e1; border-radius: 6px; margin-bottom: 12px; }
    .mpl-settings .mpl-row { display: flex; gap: 12px; flex-wrap: wrap; }
    .mpl-settings .mpl-row .mpl-field { flex: 1; min-width: 170px; }
    .mpl-settings .mpl-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 18px; margin-bottom: 16px; }
    .mpl-settings .mpl-card h2 { font-size: 17px; margin: 0 0 8px; }
    .mpl-settings button[type="submit"] { background: #0f766e; color: #fff; border: 0; border-radius: 6px; padding: 9px 16px; cursor: pointer; }
    .mpl-settings .mpl-check { display: flex; align-items: center; gap: 8px; font-weight: normal; }
    .mpl-settings .mpl-check input { width: auto; margin: 0; }
    .mpl-settings .mpl-muted { color: #6b7280; font-size: 13px; }
    .mpl-settings .mpl-alert { padding: 10px 12px; border-radius: 6px; margin-bottom: 12px; }
    .mpl-settings .mpl-ok { background: #dcfce7; color: #166534; }
    .mpl-settings .mpl-err { background: #fee2e2; color: #991b1b; }
    .mpl-settings code { word-break: break-all; }
</style>
<div class="mpl-settings">
    <div class="mpl-card">
        <h2>M-Pesa settings</h2>
        <p class="mpl-muted">Use this school's own Paybill or Till. Money goes straight to the school. The school keeps its own keys.</p>
        @if (session('success'))
            <div class="mpl-alert mpl-ok">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="mpl-alert mpl-err">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('mpesa.settings.save') }}">
            @csrf
            <input type="hidden" name="return_to" value="{{ $mpesaReturnTo }}">
            <div class="mpl-row">
                <div class="mpl-field">
                    <label for="shortcode">Shortcode (Paybill / Till number)</label>
                    <input id="shortcode" name="shortcode" value="{{ old('shortcode', $setting->shortcode ?? '') }}" required>
                </div>
                <div class="mpl-field">
                    <label for="shortcode_type">Shortcode type</label>
                    <select id="shortcode_type" name="shortcode_type">
                        <option value="paybill" {{ old('shortcode_type', $setting->shortcode_type ?? 'paybill') === 'paybill' ? 'selected' : '' }}>Paybill</option>
                        <option value="till" {{ old('shortcode_type', $setting->shortcode_type ?? 'paybill') === 'till' ? 'selected' : '' }}>Till</option>
                    </select>
                </div>
                <div class="mpl-field">
                    <label for="mode">Mode</label>
                    <select id="mode" name="mode">
                        <option value="sandbox" {{ old('mode', $setting->mode ?? 'sandbox') === 'sandbox' ? 'selected' : '' }}>Sandbox (test)</option>
                        <option value="production" {{ old('mode', $setting->mode ?? 'sandbox') === 'production' ? 'selected' : '' }}>Production (live)</option>
                    </select>
                </div>
            </div>

            <label for="consumer_key">Consumer key</label>
            <input id="consumer_key" name="consumer_key" autocomplete="off" placeholder="{{ $setting && $setting->consumer_key ? 'Saved. Leave blank to keep it.' : '' }}">

            <label for="consumer_secret">Consumer secret</label>
            <input id="consumer_secret" name="consumer_secret" autocomplete="off" placeholder="{{ $setting && $setting->consumer_secret ? 'Saved. Leave blank to keep it.' : '' }}">

            <label for="passkey">Lipa na M-Pesa passkey</label>
            <input id="passkey" name="passkey" autocomplete="off" placeholder="{{ $setting && $setting->passkey ? 'Saved. Leave blank to keep it.' : '' }}">

            <label class="mpl-check">
                <input type="checkbox" name="active_status" value="1" {{ old('active_status', $setting->active_status ?? 0) ? 'checked' : '' }}>
                Turn on M-Pesa for this school
            </label>

            <p class="mpl-muted">Secrets are stored encrypted in the database for this school only.</p>
            <button type="submit">Save M-Pesa settings</button>
        </form>
    </div>

    @if ($setting && $setting->callback_token)
        <div class="mpl-card">
            <h2>Daraja callback URL</h2>
            <p class="mpl-muted">This URL is unique for this school. Keep it private.</p>
            <code>{{ route('mpesa.callback', $setting->callback_token) }}</code>
        </div>
    @endif
</div>
