<?php

namespace App\Models;

use App\Models\Concerns\OptionalModuleRelations;
use App\Scopes\AcademicSchoolScope;
use App\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SmAdmissionQuery extends Model
{
    use HasFactory;
    use \App\Models\Concerns\ScopedByTenant;
    use OptionalModuleRelations;

    public function className()
    {
        return $this->belongsTo(SmClass::class, 'class', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    public function referenceSetup()
    {
        return $this->belongsTo(SmSetupAdmin::class, 'reference', 'id');
    }

    public function sourceSetup()
    {
        return $this->belongsTo(SmSetupAdmin::class, 'source', 'id');
    }

    public function unSession()
    {
        return $this->optionalModuleBelongsTo('University', \Modules\University\Entities\UnSession::class, 'un_session_id', 'id');
    }

    public function unFaculty()
    {
        return $this->optionalModuleBelongsTo('University', \Modules\University\Entities\UnFaculty::class, 'un_faculty_id', 'id');
    }

    public function unDepartment()
    {
        return $this->optionalModuleBelongsTo('University', \Modules\University\Entities\UnDepartment::class, 'un_department_id', 'id');
    }

    public function unAcademic()
    {
        return $this->optionalModuleBelongsTo('University', \Modules\University\Entities\UnAcademicYear::class, 'un_academic_id', 'id');
    }

    public function unSemester()
    {
        return $this->optionalModuleBelongsTo('University', \Modules\University\Entities\UnSemester::class, 'un_semester_id', 'id');
    }

    public function unSemesterLabel()
    {
        return $this->optionalModuleBelongsTo('University', \Modules\University\Entities\UnSemesterLabel::class, 'un_semester_label_id', 'id');
    }

    public function branch()
    {
        return $this->belongsTo(\Modules\Branch\Entities\Branch::class, 'branch_id', 'id')->withDefault();
    }

    protected static function boot()
    {
        parent::boot();

        static::addGlobalScope(new AcademicSchoolScope);
    }
}

