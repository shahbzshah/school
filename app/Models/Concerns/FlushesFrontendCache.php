<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Cache;

trait FlushesFrontendCache
{
    protected static function bootFlushesFrontendCache(): void
    {
        static::saved(fn ($model) => static::flushFrontendHomeCache($model));
        static::deleted(fn ($model) => static::flushFrontendHomeCache($model));
    }

    protected static function flushFrontendHomeCache($model): void
    {
        $schoolId = $model->school_id ?? (auth()->check() ? auth()->user()->school_id : 1);

        $suffixes = ['exams', 'news', 'testimonial', 'courses', 'exam_types', 'events', 'notices', 'classes', 'subjects', 'sections', 'page'];
        foreach ($suffixes as $suffix) {
            Cache::forget('frontend_home_'.$suffix.'_'.$schoolId);
        }

        // Bump the version used by frontendContentCache() so every cached
        // pagebuilder component fragment for this school is invalidated.
        $versionKey = 'frontend_content_v_'.$schoolId;
        Cache::forever($versionKey, ((int) Cache::get($versionKey, 1)) + 1);
    }
}