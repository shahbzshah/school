<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmMessageOptOut extends Model
{
    protected $table = 'sm_message_optouts';

    protected $guarded = [];

    protected $casts = [
        'school_id' => 'integer',
    ];
}
