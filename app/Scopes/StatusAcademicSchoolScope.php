<?php

namespace App\Scopes;

use App\Support\ModuleRegistry;
use App\Support\SchemaCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class StatusAcademicSchoolScope implements Scope
{
    /**
     * OPTIMIZED: Replaced both moduleStatusCheck() calls with ModuleRegistry::isActive().
     * Applied on every query — eliminates DB + filesystem overhead per query.
     * University column lookup uses SchemaCache (1 SHOW COLUMNS per table per
     * request instead of per query).
     */
    public function apply(Builder $builder, Model $model): void
    {
        $table = $model->getTable();
        $academicCol = $table.'.academic_id';
        $academicValue = getAcademicId();

        if (ModuleRegistry::isActive('University')) {
            if (SchemaCache::hasColumn($table, 'un_academic_id')) {
                // University entities use the university academic year id space.
                $academicCol = $table.'.un_academic_id';
                $academicValue = getUniversityAcademicId();
            }
        }

        if (! Auth::check()) {
            $builder->where($table.'.active_status', 1);

            return;
        }

        $user = Auth::user();
        $isSuperAdmin = ModuleRegistry::isActive('Saas')
            && $user->is_administrator === 'yes'
            && Session::get('isSchoolAdmin') !== true
            && $user->role_id === 1;

        if ($isSuperAdmin) {
            $builder->where($table.'.active_status', 1)
                ->where($academicCol, $academicValue);
        } else {
            $builder->where($table.'.active_status', 1)
                ->where($academicCol, $academicValue)
                ->where($table.'.school_id', $user->school_id);
        }
    }
}
