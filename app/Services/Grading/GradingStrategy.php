<?php

namespace App\Services\Grading;

interface GradingStrategy
{
    /**
     * @param  array<int, int>  $studentRecordIds
     * @return array<int, array<string, mixed>>
     */
    public function calculate(array $studentRecordIds): array;

    /** @return array<int, string> column headers for transcript output */
    public function columns(): array;
}