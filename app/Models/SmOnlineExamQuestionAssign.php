<?php

namespace App\Models;

use App\Scopes\AcademicSchoolScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SmOnlineExamQuestionAssign extends Model
{
    use HasFactory;
    use \App\Models\Concerns\ScopedByTenant;

    public function questionBank()
    {
        return $this->belongsTo(SmQuestionBank::class, 'question_bank_id', 'id')->withOutGlobalScopes();
    }

    protected static function boot()
    {
        parent::boot();
        static::addGlobalScope(new AcademicSchoolScope);
    }
}

