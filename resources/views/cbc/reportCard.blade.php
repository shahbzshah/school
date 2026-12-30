<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $schoolName }} | CBC report card</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body { font-family: Arial, sans-serif; color: #1f2937; margin: 0; padding: 30px; background: #f4f6fb; }
        .sheet { max-width: 820px; margin: 0 auto; background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 28px; }
        h1 { font-size: 24px; margin: 0; text-align: center; }
        h2 { font-size: 15px; margin: 4px 0 18px; text-align: center; font-weight: normal; color: #475569; }
        .meta { display: flex; flex-wrap: wrap; gap: 12px; border: 1px solid #e5e7eb; border-radius: 8px; padding: 12px; margin-bottom: 18px; font-size: 14px; }
        .meta div { min-width: 180px; }
        .meta strong { display: block; font-size: 11px; text-transform: uppercase; color: #6b7280; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; margin-bottom: 18px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px; text-align: left; vertical-align: top; }
        th { background: #f1f5f9; }
        .rating { font-weight: bold; }
        .legend { font-size: 12px; color: #475569; border: 1px solid #e5e7eb; border-radius: 8px; padding: 10px; margin-bottom: 22px; }
        .legend span { display: inline-block; margin-right: 18px; }
        .signatures { display: flex; gap: 30px; margin-top: 30px; font-size: 13px; }
        .signatures div { flex: 1; border-top: 1px solid #94a3b8; padding-top: 6px; }
        .muted { color: #6b7280; font-size: 13px; }
        @media print { body { background: #fff; padding: 0; } .sheet { border: 0; } }
    </style>
</head>
<body>
<div class="sheet">
    <img src="{{ assetPath('public/uploads/settings/logo.png') }}" alt="Megah School" style="height:56px; display:block; margin:0 auto 8px;">
    <h1>{{ $schoolName }}</h1>
    <h2>Competency-Based Curriculum (CBC) Report Card</h2>

    <div class="meta">
        <div><strong>Student</strong>{{ trim(($student->first_name ?? '').' '.($student->last_name ?? '')) ?: ($student->full_name ?? '') }}</div>
        <div><strong>Admission number</strong>{{ $student->admission_no ?? '' }}</div>
        <div><strong>Level</strong>{{ $level->name ?? 'CBC' }}</div>
        <div><strong>Term</strong>{{ $term }}</div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Learning area</th>
                <th>Strand</th>
                <th>Competency level</th>
                <th>Comment</th>
            </tr>
        </thead>
        <tbody>
        @forelse ($assessments as $assessment)
            <tr>
                <td>{{ $assessment->learningArea->name ?? '' }}</td>
                <td>{{ $assessment->strand }}</td>
                <td class="rating">{{ $assessment->rating }} - {{ $ratings[$assessment->rating] ?? '' }}</td>
                <td>{{ $assessment->comment }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="4" class="muted">No competency ratings recorded for {{ $term }}.</td>
            </tr>
        @endforelse
        </tbody>
    </table>

    <div class="legend">
        <strong>Competency levels:</strong>
        @foreach ($ratings as $code => $label)
            <span>{{ $code }} = {{ $label }}</span>
        @endforeach
    </div>

    <div class="signatures">
        <div>Class teacher</div>
        <div>Head teacher</div>
        <div>Parent / Guardian</div>
    </div>
</div>
</body>
</html>
