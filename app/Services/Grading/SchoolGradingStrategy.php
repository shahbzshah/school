<?php

namespace App\Services\Grading;

use App\Models\SmMarkStore;
use App\Models\SmResultStore;
use App\Models\StudentRecord;

class SchoolGradingStrategy implements GradingStrategy
{
    public function calculate(array $studentRecordIds): array
    {
        $records = StudentRecord::with(['student:id,admission_no,full_name,roll_no', 'class:id,class_name', 'section:id,section_name'])
            ->whereIn('id', $studentRecordIds)
            ->get()
            ->keyBy('id');

        $resultStores = SmResultStore::whereIn('student_record_id', $studentRecordIds)
            ->select('student_record_id', 'total_marks', 'total_gpa_point')
            ->get()
            ->groupBy('student_record_id');

        $rows = [];
        foreach ($studentRecordIds as $recordId) {
            $record = $records->get($recordId);
            if (! $record) {
                continue;
            }

            $marks = $resultStores->get($recordId, collect());
            $totalMarks = $marks->sum('total_marks');
            $totalGpa = $marks->sum('total_gpa_point');

            $rows[] = [
                'record_id' => $recordId,
                'admission_no' => $record->student?->admission_no,
                'full_name' => $record->student?->full_name,
                'roll_no' => $record->student?->roll_no ?? $record->roll_no,
                'class_name' => $record->class?->class_name,
                'section_name' => $record->section?->section_name,
                'total_marks' => $totalMarks,
                'total_gpa' => $totalGpa,
                'result' => $marks,
            ];
        }

        return $rows;
    }

    public function columns(): array
    {
        return ['admission_no', 'full_name', 'roll_no', 'class_name', 'section_name', 'total_marks', 'total_gpa'];
    }
}