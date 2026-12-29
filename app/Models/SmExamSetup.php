<?php

namespace App\Models;

use App\Models\Concerns\OptionalModuleRelations;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SmExamSetup extends Model
{
    use HasFactory;
    use \App\Models\Concerns\ScopedByTenant;
    use OptionalModuleRelations;

    protected $guarded = ['id'];

    public function class()
    {
        return $this->belongsTo(SmClass::class, 'class_id', 'id');
    }

    public function section()
    {
        return $this->belongsTo(SmSection::class, 'section_id', 'id');
    }

    public function subjectDetails()
    {
        return $this->belongsTo(SmSubject::class, 'subject_id', 'id');
    }

    public function unSubject()
    {
        return $this->optionalModuleBelongsTo('University', \Modules\University\Entities\UnSubject::class, 'un_subject_id', 'id', false);
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class, 'shift_id', 'id');
    }

    public function branch()
    {
        return $this->belongsTo(\Modules\Branch\Entities\Branch::class, 'branch_id', 'id')->withDefault();
    }
}

