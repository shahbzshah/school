<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Schools</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; margin: 0; padding: 24px; background: #f4f6f9; color: #1f2937; }
        .wrap { max-width: 1100px; margin: 0 auto; }
        h1 { font-size: 22px; margin: 0 0 16px; }
        .card { background: #fff; border: 1px solid #d9dee7; border-radius: 6px; padding: 18px; margin-bottom: 18px; }
        .row { display: flex; flex-wrap: wrap; gap: 12px; }
        .field { flex: 1 1 220px; display: flex; flex-direction: column; gap: 4px; }
        label { font-size: 13px; font-weight: bold; }
        input { padding: 8px; border: 1px solid #c3cad6; border-radius: 4px; font-size: 14px; }
        button { padding: 8px 14px; border: 0; border-radius: 4px; background: #2563eb; color: #fff; font-size: 14px; cursor: pointer; }
        button.secondary { background: #64748b; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 8px; border-bottom: 1px solid #e5e7eb; font-size: 14px; }
        th { background: #f8fafc; }
        .alert { padding: 10px 12px; border-radius: 4px; margin-bottom: 12px; font-size: 14px; }
        .alert-success { background: #dcfce7; color: #166534; }
        .alert-error { background: #fee2e2; color: #991b1b; }
        .errors { color: #b91c1c; font-size: 13px; margin: 8px 0 0; padding-left: 18px; }
        .muted { color: #6b7280; font-size: 13px; }
        .inline { display: inline; }
    </style>
</head>
<body>
<div class="wrap">
    <h1>Schools (Tenants)</h1>
    <p><a href="{{ route('dashboard') }}">Back to dashboard</a></p>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-error">{{ session('error') }}</div>
    @endif

    <div class="card">
        <h2 style="font-size: 17px; margin-top: 0;">Add a school</h2>
        @if ($errors->any())
            <ul class="errors">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
        <form method="POST" action="{{ route('schools.store') }}">
            @csrf
            <div class="row">
                <div class="field">
                    <label for="school_name">School name</label>
                    <input id="school_name" name="school_name" value="{{ old('school_name') }}" required maxlength="200">
                </div>
                <div class="field">
                    <label for="domain">Subdomain</label>
                    <input id="domain" name="domain" value="{{ old('domain') }}" required maxlength="100" placeholder="e.g. greenvalley">
                </div>
                <div class="field">
                    <label for="email">School email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required maxlength="200">
                </div>
            </div>
            <div class="row" style="margin-top: 12px;">
                <div class="field">
                    <label for="admin_name">Admin name</label>
                    <input id="admin_name" name="admin_name" value="{{ old('admin_name') }}" required maxlength="200">
                </div>
                <div class="field">
                    <label for="admin_email">Admin email</label>
                    <input id="admin_email" type="email" name="admin_email" value="{{ old('admin_email') }}" required maxlength="200">
                </div>
                <div class="field">
                    <label for="admin_password">Admin password</label>
                    <input id="admin_password" type="password" name="admin_password" required minlength="8">
                </div>
                <div class="field">
                    <label for="admin_password_confirmation">Confirm password</label>
                    <input id="admin_password_confirmation" type="password" name="admin_password_confirmation" required minlength="8">
                </div>
            </div>
            <p class="muted">Each school is reached at <code>https://&lt;subdomain&gt;.&lt;app-host&gt;</code>. The school admin gets role Admin (5) and only sees this school's data.</p>
            <button type="submit">Create school</button>
        </form>
    </div>

    <div class="card">
        <h2 style="font-size: 17px; margin-top: 0;">All schools</h2>
        <table>
            <thead>
            <tr>
                <th>ID</th>
                <th>School</th>
                <th>Subdomain</th>
                <th>Email</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($schools as $school)
                <tr>
                    <td>{{ $school->id }}</td>
                    <td>{{ $school->school_name }}</td>
                    <td>{{ $school->domain }}</td>
                    <td>{{ $school->email }}</td>
                    <td>
                        {{ $school->active_status ? 'Active' : 'Disabled' }}
                        ({{ $school->is_enabled }})
                    </td>
                    <td>
                        @if ((int) $school->id !== 1)
                            <form class="inline" method="POST" action="{{ route('schools.toggle', $school->id) }}">
                                @csrf
                                <button class="secondary" type="submit">
                                    {{ $school->active_status ? 'Disable' : 'Enable' }}
                                </button>
                            </form>
                        @else
                            <span class="muted">Main school</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">No schools yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
