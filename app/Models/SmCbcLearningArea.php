<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmCbcLearningArea extends Model
{
    protected $table = 'sm_cbc_learning_areas';

    protected $guarded = [];

    protected $casts = [
        'school_id' => 'integer',
        'level_id' => 'integer',
        'active_status' => 'integer',
    ];

    public function level()
    {
        return $this->belongsTo(SmCbcLevel::class, 'level_id');
    }
}
