<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmMessageLog extends Model
{
    protected $table = 'sm_message_logs';

    protected $guarded = [];

    protected $casts = [
        'school_id' => 'integer',
        'student_id' => 'integer',
        'attempts' => 'integer',
        'max_attempts' => 'integer',
        'cost' => 'float',
        'context' => 'array',
        'next_retry_at' => 'datetime',
        'sent_at' => 'datetime',
    ];
}
