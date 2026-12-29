<?php

namespace App\Services\Grading;

use Modules\University\Services\Grading\UniversityGradingStrategy;

class GradingStrategyResolver
{
    public static function for($record): GradingStrategy
    {
        if (filled($record->un_semester_label_id ?? null) && class_exists(UniversityGradingStrategy::class)) {
            return app(UniversityGradingStrategy::class);
        }

        return app(SchoolGradingStrategy::class);
    }
}