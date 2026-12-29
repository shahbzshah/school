<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SmFrontendPersmission extends Model
{
    use HasFactory;
    use \App\Models\Concerns\ScopedByTenant;

    protected $fillable = ['name', 'school_id'];
}

