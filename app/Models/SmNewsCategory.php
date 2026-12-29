<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SmNewsCategory extends Model
{
    use HasFactory;
    use \App\Models\Concerns\ScopedByTenant;

    public function news()
    {
        return $this->hasMany(SmNews::class);
    }
}

