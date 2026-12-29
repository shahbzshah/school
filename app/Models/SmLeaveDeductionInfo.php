<?php

namespace App\Models;

use App\Scopes\AcademicSchoolScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SmLeaveDeductionInfo extends Model
{
    use HasFactory;
    use \App\Models\Concerns\ScopedByTenant;

    protected static function boot(): void
    {
        parent::boot();
        static::addGlobalScope(new AcademicSchoolScope);
    }
}

