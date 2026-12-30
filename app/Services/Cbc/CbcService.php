<?php

namespace App\Services\Cbc;

use App\Models\SmCbcAssessment;
use App\Models\SmCbcLearningArea;
use App\Models\SmCbcLevel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CbcService
{
    public const RATINGS = [
        'EE' => 'Exceeding Expectation',
        'ME' => 'Meeting Expectation',
        'AE' => 'Approaching Expectation',
        'BE' => 'Below Expectation',
    ];

    public const LEVELS = [
        ['name' => 'PP1', 'code' => 'PP1', 'education_level' => 'pre_primary', 'sort_order' => 1],
        ['name' => 'PP2', 'code' => 'PP2', 'education_level' => 'pre_primary', 'sort_order' => 2],
        ['name' => 'Grade 1', 'code' => 'G1', 'education_level' => 'primary', 'sort_order' => 3],
        ['name' => 'Grade 2', 'code' => 'G2', 'education_level' => 'primary', 'sort_order' => 4],
        ['name' => 'Grade 3', 'code' => 'G3', 'education_level' => 'primary', 'sort_order' => 5],
        ['name' => 'Grade 4', 'code' => 'G4', 'education_level' => 'primary', 'sort_order' => 6],
        ['name' => 'Grade 5', 'code' => 'G5', 'education_level' => 'primary', 'sort_order' => 7],
        ['name' => 'Grade 6', 'code' => 'G6', 'education_level' => 'primary', 'sort_order' => 8],
        ['name' => 'Grade 7', 'code' => 'G7', 'education_level' => 'junior_school', 'sort_order' => 9],
        ['name' => 'Grade 8', 'code' => 'G8', 'education_level' => 'junior_school', 'sort_order' => 10],
        ['name' => 'Grade 9', 'code' => 'G9', 'education_level' => 'junior_school', 'sort_order' => 11],
    ];

    public const LEARNING_AREAS = [
        'pre_primary' => [
            ['name' => 'Language Activities', 'code' => 'LANG'],
            ['name' => 'Mathematical Activities', 'code' => 'MATH'],
            ['name' => 'Environmental Activities', 'code' => 'ENV'],
            ['name' => 'Creative Activities', 'code' => 'CREA'],
            ['name' => 'Psychomotor Activities', 'code' => 'PSY'],
        ],
        'primary' => [
            ['name' => 'English', 'code' => 'ENG'],
            ['name' => 'Kiswahili', 'code' => 'KIS'],
            ['name' => 'Mathematics', 'code' => 'MATH'],
            ['name' => 'Integrated Science', 'code' => 'SCI'],
            ['name' => 'Social Studies', 'code' => 'SST'],
            ['name' => 'Religious Education', 'code' => 'RE'],
            ['name' => 'Creative Arts', 'code' => 'ART'],
            ['name' => 'Agriculture and Nutrition', 'code' => 'AGR'],
        ],
        'junior_school' => [
            ['name' => 'English', 'code' => 'ENG'],
            ['name' => 'Kiswahili', 'code' => 'KIS'],
            ['name' => 'Mathematics', 'code' => 'MATH'],
            ['name' => 'Integrated Science', 'code' => 'SCI'],
            ['name' => 'Pre-Technical Studies', 'code' => 'PRETECH'],
            ['name' => 'Social Studies', 'code' => 'SST'],
            ['name' => 'Religious Education', 'code' => 'RE'],
            ['name' => 'Creative Arts and Sports', 'code' => 'ARTSPORT'],
        ],
    ];

    public static function ratings(): array
    {
        return self::RATINGS;
    }

    public function curriculumForSchool(int $schoolId): string
    {
        $curriculum = DB::table('sm_general_settings')->where('school_id', $schoolId)->value('curriculum');

        return in_array($curriculum, ['cbc', '844'], true) ? $curriculum : '844';
    }

    public function isCbcEnabled(int $schoolId): bool
    {
        return $this->curriculumForSchool($schoolId) === 'cbc';
    }

    public function setCurriculum(int $schoolId, string $curriculum): void
    {
        if (! in_array($curriculum, ['cbc', '844'], true)) {
            throw new RuntimeException('Curriculum must be cbc or 844.');
        }

        $updated = DB::table('sm_general_settings')->where('school_id', $schoolId)->update([
            'curriculum' => $curriculum,
            'updated_at' => now(),
        ]);

        if (! $updated) {
            throw new RuntimeException('School general settings were not found.');
        }

        Cache::forget('general_settings_'.$schoolId);
    }

    /**
     * Seed the PP1-Grade 9 structure and learning areas for one school.
     *
     * @return array{levels: int, learning_areas: int}
     */
    public function seedStructure(int $schoolId): array
    {
        $levelsCount = 0;
        $areasCount = 0;

        DB::transaction(function () use ($schoolId, &$levelsCount, &$areasCount): void {
            foreach (self::LEVELS as $levelData) {
                $level = SmCbcLevel::updateOrCreate(
                    ['school_id' => $schoolId, 'code' => $levelData['code']],
                    [
                        'name' => $levelData['name'],
                        'education_level' => $levelData['education_level'],
                        'sort_order' => $levelData['sort_order'],
                        'active_status' => 1,
                    ]
                );
                $levelsCount++;

                foreach (self::LEARNING_AREAS[$levelData['education_level']] ?? [] as $areaData) {
                    SmCbcLearningArea::updateOrCreate(
                        ['school_id' => $schoolId, 'level_id' => $level->id, 'code' => $areaData['code']],
                        ['name' => $areaData['name'], 'active_status' => 1]
                    );
                    $areasCount++;
                }
            }
        });

        return ['levels' => $levelsCount, 'learning_areas' => $areasCount];
    }

    public function schoolName(int $schoolId): string
    {
        $name = DB::table('sm_general_settings')->where('school_id', $schoolId)->value('school_name');
        if (! $name) {
            $name = DB::table('sm_schools')->where('id', $schoolId)->value('school_name');
        }

        return (string) ($name ?: config('app.name', 'School'));
    }

    public function studentsForSchool(int $schoolId)
    {
        return DB::table('sm_students')
            ->where('school_id', $schoolId)
            ->orderBy('first_name')
            ->get(['id', 'admission_no', 'first_name', 'last_name', 'full_name']);
    }

    public function studentForSchool(int $schoolId, int $studentId): ?object
    {
        return DB::table('sm_students')
            ->where('school_id', $schoolId)
            ->where('id', $studentId)
            ->first();
    }

    public function saveAssessment(
        int $schoolId,
        int $studentId,
        int $levelId,
        int $areaId,
        string $term,
        string $rating,
        ?string $comment = null,
        ?string $strand = null,
        ?string $assessedOn = null
    ): SmCbcAssessment {
        $student = $this->studentForSchool($schoolId, $studentId);
        if (! $student) {
            throw new RuntimeException('Student does not belong to this school.');
        }

        $level = SmCbcLevel::where('school_id', $schoolId)->where('id', $levelId)->first();
        if (! $level) {
            throw new RuntimeException('CBC level does not belong to this school.');
        }

        $area = SmCbcLearningArea::where('school_id', $schoolId)
            ->where('level_id', $level->id)
            ->where('id', $areaId)
            ->first();
        if (! $area) {
            throw new RuntimeException('Learning area does not belong to this school and level.');
        }

        if (! array_key_exists($rating, self::RATINGS)) {
            throw new RuntimeException('Invalid competency level.');
        }

        $academicId = DB::table('sm_general_settings')->where('school_id', $schoolId)->value('academic_id')
            ?: DB::table('sm_students')->where('id', $studentId)->value('academic_id');

        return SmCbcAssessment::updateOrCreate(
            [
                'school_id' => $schoolId,
                'student_id' => $studentId,
                'learning_area_id' => $area->id,
                'term' => $term,
            ],
            [
                'academic_id' => $academicId,
                'level_id' => $level->id,
                'strand' => $strand,
                'rating' => $rating,
                'comment' => $comment,
                'assessed_on' => $assessedOn ?: now()->toDateString(),
            ]
        );
    }

    public function latestTerm(int $schoolId, int $studentId): string
    {
        $term = SmCbcAssessment::where('school_id', $schoolId)
            ->where('student_id', $studentId)
            ->orderByDesc('id')
            ->value('term');

        return $term ?: 'Term 1';
    }

    public function reportData(int $schoolId, int $studentId, string $term): ?array
    {
        $student = $this->studentForSchool($schoolId, $studentId);
        if (! $student) {
            return null;
        }

        $assessments = SmCbcAssessment::with(['learningArea', 'level'])
            ->where('school_id', $schoolId)
            ->where('student_id', $studentId)
            ->where('term', $term)
            ->orderBy('id')
            ->get();

        $level = $assessments->first()?->level;

        return [
            'schoolId' => $schoolId,
            'schoolName' => $this->schoolName($schoolId),
            'curriculum' => $this->curriculumForSchool($schoolId),
            'student' => $student,
            'level' => $level,
            'term' => $term,
            'assessments' => $assessments,
            'ratings' => self::RATINGS,
        ];
    }
}
