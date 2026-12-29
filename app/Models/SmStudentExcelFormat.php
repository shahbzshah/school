<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmStudentExcelFormat extends Model
{
    use \App\Models\Concerns\ScopedByTenant;
    public $timestamps = false;
}

