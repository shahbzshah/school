<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmCbcAssessment extends Model
{
    protected $table = 'sm_cbc_assessments';

    protected $guarded = [];

    protected $casts = [
        'school_id' => 'integer',
        'academic_id' => 'integer',
        'student_id' => 'integer',
        'level_id' => 'integer',
        'learning_area_id' => 'integer',
        'assessed_on' => 'date',
    ];

    public function level()
    {
        return $this->belongsTo(SmCbcLevel::class, 'level_id');
    }

    public function learningArea()
    {
        return $this->belongsTo(SmCbcLearningArea::class, 'learning_area_id');
    }
}
