<?php

namespace App\Http\Controllers;

use App\Models\SmCbcAssessment;
use App\Models\SmCbcLearningArea;
use App\Models\SmCbcLevel;
use App\Services\Cbc\CbcService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use RuntimeException;

class CbcController extends Controller
{
    public function __construct(private CbcService $cbc)
    {
    }

    private function authorizeAdmin(): void
    {
        $user = Auth::user();
        abort_unless($user && in_array((int) $user->role_id, [1, 5], true), 403, 'Only school admins can manage CBC settings.');
    }

    private function authorizeReport(): void
    {
        $user = Auth::user();
        abort_unless($user && in_array((int) $user->role_id, [1, 4, 5], true), 403, 'You cannot view CBC reports.');
    }

    private function schoolId(): int
    {
        return (int) Auth::user()->school_id;
    }

    public function settings()
    {
        $this->authorizeAdmin();
        $schoolId = $this->schoolId();

        $curriculum = $this->cbc->curriculumForSchool($schoolId);
        $levels = SmCbcLevel::where('school_id', $schoolId)
            ->with(['learningAreas' => function ($query) use ($schoolId): void {
                $query->where('school_id', $schoolId)->orderBy('name');
            }])
            ->orderBy('sort_order')
            ->get();

        $students = $this->cbc->studentsForSchool($schoolId);
        $studentNames = [];
        foreach ($students as $student) {
            $studentNames[$student->id] = trim(($student->first_name ?? '').' '.($student->last_name ?? ''))
                ?: ($student->full_name ?? ('Student #'.$student->id));
        }

        $areas = SmCbcLearningArea::with('level')
            ->where('school_id', $schoolId)
            ->where('active_status', 1)
            ->orderBy('level_id')
            ->orderBy('name')
            ->get();

        $assessments = SmCbcAssessment::with(['learningArea', 'level'])
            ->where('school_id', $schoolId)
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        return view('backEnd.systemSettings.cbcSettings', compact(
            'curriculum', 'levels', 'students', 'studentNames', 'areas', 'assessments'
        ));
    }

    public function saveSettings(Request $request)
    {
        $this->authorizeAdmin();
        $schoolId = $this->schoolId();

        $data = $request->validate([
            'curriculum' => ['required', Rule::in(['cbc', '844'])],
            'seed_structure' => ['nullable', 'boolean'],
        ]);

        $this->cbc->setCurriculum($schoolId, $data['curriculum']);

        if ($request->boolean('seed_structure')) {
            $this->cbc->seedStructure($schoolId);
        }

        return redirect()->route('cbc.settings')->with('success', 'Curriculum setting saved.');
    }

    public function seed()
    {
        $this->authorizeAdmin();
        $schoolId = $this->schoolId();

        $result = $this->cbc->seedStructure($schoolId);

        return redirect()->route('cbc.settings')
            ->with('success', 'CBC structure ready: '.$result['levels'].' levels and '.$result['learning_areas'].' learning areas.');
    }

    public function saveAssessment(Request $request)
    {
        $this->authorizeAdmin();
        $schoolId = $this->schoolId();

        $data = $request->validate([
            'student_id' => ['required', 'integer'],
            'level_id' => ['required', 'integer'],
            'learning_area_id' => ['required', 'integer'],
            'term' => ['required', 'string', 'max:40'],
            'rating' => ['required', Rule::in(array_keys(CbcService::RATINGS))],
            'strand' => ['nullable', 'string', 'max:120'],
            'comment' => ['nullable', 'string', 'max:500'],
            'assessed_on' => ['nullable', 'date'],
        ]);

        try {
            $this->cbc->saveAssessment(
                $schoolId,
                (int) $data['student_id'],
                (int) $data['level_id'],
                (int) $data['learning_area_id'],
                $data['term'],
                $data['rating'],
                $data['comment'] ?? null,
                $data['strand'] ?? null,
                $data['assessed_on'] ?? null
            );
        } catch (RuntimeException $e) {
            return back()->withErrors(['cbc' => $e->getMessage()])->withInput();
        }

        return redirect()->route('cbc.settings')->with('success', 'Competency rating saved.');
    }

    public function report(Request $request, $student)
    {
        $this->authorizeReport();
        $schoolId = $this->schoolId();

        if (! $this->cbc->isCbcEnabled($schoolId)) {
            return redirect()->route('cbc.settings')
                ->with('error', 'This school uses 8-4-4. Switch the curriculum to CBC to view CBC report cards.');
        }

        $studentId = (int) $student;
        $term = trim((string) $request->query('term', ''));
        if ($term === '') {
            $term = $this->cbc->latestTerm($schoolId, $studentId);
        }

        $data = $this->cbc->reportData($schoolId, $studentId, $term);
        abort_unless($data, 404);

        return view('cbc.reportCard', $data);
    }
}
