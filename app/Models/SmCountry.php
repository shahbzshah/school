<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmCountry extends Model
{
    use \App\Models\Concerns\ScopedByTenant;
    protected $table = 'countries';
}

