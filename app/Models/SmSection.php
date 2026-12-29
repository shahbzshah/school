<?php

namespace App\Models;

use App\Models\Concerns\OptionalModuleRelations;
use App\Scopes\StatusAcademicSchoolScope;
use App\Traits\RequestIdentityMap;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SmSection extends Model
{
    //
    use HasFactory, RequestIdentityMap;
    use \App\Models\Concerns\FlushesFrontendCache;
    use \App\Models\Concerns\ScopedByTenant;
    use OptionalModuleRelations;

    public function students()
    {
        return $this->hasMany(SmStudent::class, 'section_id', 'id');
    }

    public function unAcademic()
    {
        return $this->optionalModuleBelongsTo('University', \Modules\University\Entities\UnAcademicYear::class, 'un_academic_id', 'id');
    }

    public function branch()
    {
        return $this->belongsTo(\Modules\Branch\Entities\Branch::class, 'branch_id', 'id')->withDefault();
    }

    protected static function boot()
    {
        parent::boot();
        // static::addGlobalScope(new GlobalAcademicScope);
        static::addGlobalScope(new StatusAcademicSchoolScope);
    }
}


