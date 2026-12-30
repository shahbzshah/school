<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmCbcLevel extends Model
{
    protected $table = 'sm_cbc_levels';

    protected $guarded = [];

    protected $casts = [
        'school_id' => 'integer',
        'sort_order' => 'integer',
        'active_status' => 'integer',
    ];

    public function learningAreas()
    {
        return $this->hasMany(SmCbcLearningArea::class, 'level_id');
    }
}
