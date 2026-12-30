<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmMessageSetting extends Model
{
    protected $table = 'sm_message_settings';

    protected $guarded = [];

    protected $casts = [
        'school_id' => 'integer',
        'sms_enabled' => 'integer',
        'whatsapp_enabled' => 'integer',
        'sms_cost' => 'float',
        'whatsapp_cost' => 'float',
        'monthly_message_cap' => 'integer',
        'monthly_cost_cap' => 'float',
        'rate_limit_per_minute' => 'integer',
    ];
}
