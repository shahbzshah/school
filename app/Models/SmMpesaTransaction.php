<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmMpesaTransaction extends Model
{
    protected $table = 'sm_mpesa_transactions';

    protected $guarded = [];

    protected $casts = [
        'school_id' => 'integer',
        'amount' => 'float',
        'balance_after' => 'float',
        'processed_at' => 'datetime',
    ];
}
