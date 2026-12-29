<?php

namespace App\Models;

use App\Models\Concerns\OptionalModuleRelations;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Graduate extends Model
{
    use HasFactory;
    use OptionalModuleRelations;

    protected $fillable = [];

    public function student()
    {
        return $this->belongsTo(SmStudent::class, 'student_id', 'id')->withDefault();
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

    public function unAlumni()
    {
        return $this->optionalModuleHasOne('Alumni', \Modules\Alumni\Entities\Alumni::class, 'un_graduate_id', 'id');
    }

    public function graduateStudentDetail()
    {
        return $this->optionalModuleHasOne('Alumni', \Modules\Alumni\Entities\GraduateStudentDetail::class, 'graduate_id', 'id');
    }

    // sm_record_table
    public function section()
    {
        return $this->belongsTo(SmSection::class, 'section_id', 'id')->withoutGlobalScopes()->withDefault();
    }

    public function smClass()
    {
        return $this->belongsTo(SmClass::class, 'class_id', 'id')->withoutGlobalScopes()->withDefault();
    }

    protected static function newFactory()
    {
        return \Modules\Alumni\Database\factories\GraduateFactory::new();
    }
}
