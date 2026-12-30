<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmMessageTemplate extends Model
{
    protected $table = 'sm_message_templates';

    protected $guarded = [];

    protected $casts = [
        'school_id' => 'integer',
        'active_status' => 'integer',
    ];
}
