<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Megah School | CBC settings</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6fb; color: #1f2937; margin: 0; padding: 24px; }
        .wrap { max-width: 980px; margin: 0 auto; }
        .card { background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 20px; margin-bottom: 18px; }
        h1 { font-size: 22px; margin: 0 0 8px; }
        h2 { font-size: 17px; margin: 0 0 12px; }
        label { display: block; font-size: 13px; font-weight: bold; margin-bottom: 4px; }
        input, select, textarea { width: 100%; box-sizing: border-box; padding: 8px; border: 1px solid #cbd5e1; border-radius: 6px; margin-bottom: 12px; }
        .row { display: flex; gap: 12px; flex-wrap: wrap; }
        .row .field { flex: 1; min-width: 170px; }
        button { background: #0f766e; color: #fff; border: 0; border-radius: 6px; padding: 10px 16px; cursor: pointer; }
        button.secondary { background: #475569; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th, td { text-align: left; border-bottom: 1px solid #e5e7eb; padding: 7px 6px; vertical-align: top; }
        .muted { color: #6b7280; font-size: 13px; }
        .alert { padding: 10px 12px; border-radius: 6px; margin-bottom: 12px; }
        .ok { background: #dcfce7; color: #166534; }
        .err { background: #fee2e2; color: #991b1b; }
        .badge { display: inline-block; padding: 2px 7px; border-radius: 4px; font-weight: bold; background: #e0f2fe; color: #075985; }
        .check { display: flex; align-items: center; gap: 8px; margin-bottom: 12px; font-weight: normal; }
        .check input { width: auto; margin: 0; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="card" style="display:flex; align-items:center; gap:14px;">
        <img src="{{ assetPath('public/uploads/settings/logo.png') }}" alt="Megah School" style="height:48px;">
        <div>
            <div style="font-weight:bold; font-size:18px;">Megah School</div>
            <div class="muted">CBC settings</div>
        </div>
    </div>
    <div class="card">
        <h1>CBC settings</h1>
        <p class="muted">Use Competency-Based Curriculum (CBC) or 8-4-4 for this school. CBC covers PP1 to Grade 9 and uses competency levels EE, ME, AE and BE.</p>

        @if (session('success'))
            <div class="alert ok">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert err">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert err">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('cbc.settings.save') }}">
            @csrf
            <div class="row">
                <div class="field">
                    <label for="curriculum">Curriculum for this school</label>
                    <select id="curriculum" name="curriculum" required>
                        <option value="844" {{ $curriculum === '844' ? 'selected' : '' }}>8-4-4 (existing exam reports)</option>
                        <option value="cbc" {{ $curriculum === 'cbc' ? 'selected' : '' }}>CBC (PP1 - Grade 9)</option>
                    </select>
                </div>
                <div class="field" style="padding-top: 22px;">
                    <label class="check">
                        <input type="checkbox" name="seed_structure" value="1">
                        Seed PP1 - Grade 9 structure and learning areas
                    </label>
                </div>
            </div>
            <button type="submit">Save curriculum</button>
        </form>

        <form method="POST" action="{{ route('cbc.seed') }}" style="margin-top: 10px;">
            @csrf
            <button type="submit" class="secondary">Seed CBC structure for this school</button>
        </form>
    </div>

    <div class="card">
        <h2>Students and report cards</h2>
        @if ($students->count())
            <table>
                <thead><tr><th>Admission no</th><th>Student</th><th>Report</th></tr></thead>
                <tbody>
                @foreach ($students as $student)
                    <tr>
                        <td>{{ $student->admission_no }}</td>
                        <td>{{ $studentNames[$student->id] ?? '' }}</td>
                        <td><a href="{{ route('cbc.report', $student->id) }}">View CBC report card</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @else
            <p class="muted">No students in this school yet.</p>
        @endif
    </div>

    <div class="card">
        <h2>Add competency rating</h2>
        <p class="muted">EE = {{ \App\Services\Cbc\CbcService::RATINGS['EE'] }}, ME = {{ \App\Services\Cbc\CbcService::RATINGS['ME'] }}, AE = {{ \App\Services\Cbc\CbcService::RATINGS['AE'] }}, BE = {{ \App\Services\Cbc\CbcService::RATINGS['BE'] }}.</p>
        @if ($levels->count() && $areas->count() && $students->count())
            <form method="POST" action="{{ route('cbc.assessment.save') }}">
                @csrf
                <div class="row">
                    <div class="field">
                        <label for="student_id">Student</label>
                        <select id="student_id" name="student_id" required>
                            @foreach ($students as $student)
                                <option value="{{ $student->id }}" {{ (string) old('student_id') === (string) $student->id ? 'selected' : '' }}>
                                    {{ $studentNames[$student->id] }} ({{ $student->admission_no }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="level_id">Level</label>
                        <select id="level_id" name="level_id" required>
                            @foreach ($levels as $level)
                                <option value="{{ $level->id }}" {{ (string) old('level_id') === (string) $level->id ? 'selected' : '' }}>{{ $level->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="learning_area_id">Learning area</label>
                        <select id="learning_area_id" name="learning_area_id" required>
                            @foreach ($areas as $area)
                                <option value="{{ $area->id }}" {{ (string) old('learning_area_id') === (string) $area->id ? 'selected' : '' }}>
                                    {{ $area->name }} ({{ $area->level->name ?? '' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="row">
                    <div class="field">
                        <label for="term">Term</label>
                        <input id="term" name="term" value="{{ old('term', 'Term 1') }}" required>
                    </div>
                    <div class="field">
                        <label for="rating">Competency level</label>
                        <select id="rating" name="rating" required>
                            @foreach (\App\Services\Cbc\CbcService::RATINGS as $code => $label)
                                <option value="{{ $code }}" {{ old('rating') === $code ? 'selected' : '' }}>{{ $code }} - {{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="strand">Strand (optional)</label>
                        <input id="strand" name="strand" value="{{ old('strand') }}">
                    </div>
                </div>
                <label for="comment">Comment</label>
                <textarea id="comment" name="comment">{{ old('comment') }}</textarea>
                <button type="submit">Save rating</button>
            </form>
        @else
            <p class="muted">Seed the CBC structure and add a student first.</p>
        @endif
    </div>

    <div class="card">
        <h2>PP1 - Grade 9 structure and learning areas</h2>
        @if ($levels->count())
            <table>
                <thead><tr><th>Level</th><th>Stage</th><th>Learning areas</th></tr></thead>
                <tbody>
                @foreach ($levels as $level)
                    <tr>
                        <td>{{ $level->name }}</td>
                        <td>{{ $level->education_level }}</td>
                        <td>{{ $level->learningAreas->pluck('name')->implode(', ') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @else
            <p class="muted">No CBC structure yet. Click "Seed CBC structure for this school".</p>
        @endif
    </div>

    <div class="card">
        <h2>Recent competency ratings (this school)</h2>
        @if ($assessments->count())
            <table>
                <thead><tr><th>Student</th><th>Level</th><th>Learning area</th><th>Term</th><th>Rating</th><th>Comment</th></tr></thead>
                <tbody>
                @foreach ($assessments as $assessment)
                    <tr>
                        <td>{{ $studentNames[$assessment->student_id] ?? 'Student #'.$assessment->student_id }}</td>
                        <td>{{ $assessment->level->name ?? '' }}</td>
                        <td>{{ $assessment->learningArea->name ?? '' }}</td>
                        <td>{{ $assessment->term }}</td>
                        <td><span class="badge">{{ $assessment->rating }}</span> {{ \App\Services\Cbc\CbcService::RATINGS[$assessment->rating] ?? '' }}</td>
                        <td>{{ $assessment->comment }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @else
            <p class="muted">No ratings saved yet.</p>
        @endif
    </div>
</div>
</body>
</html>
