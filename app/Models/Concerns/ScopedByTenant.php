<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait ScopedByTenant
{
    public function scopeActive(Builder $q): Builder
    {
        return $q->where($this->qualifyColumn('active_status'), 1);
    }

    public function scopeForSchool(Builder $q, $id = null): Builder
    {
        return $q->where($this->qualifyColumn('school_id'), $id ?? auth()->user()->school_id);
    }

    public function scopeForAcademic(Builder $q, $id = null): Builder
    {
        return $q->where($this->qualifyColumn('academic_id'), $id ?? getAcademicId());
    }
}