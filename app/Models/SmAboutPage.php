<?php

namespace App\Models;

use App\Scopes\ActiveStatusSchoolScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SmAboutPage extends Model
{
    use HasFactory;
    use \App\Models\Concerns\ScopedByTenant;

    protected static function boot()
    {
        parent::boot();

        return static::addGlobalScope(new ActiveStatusSchoolScope);
    }
}

