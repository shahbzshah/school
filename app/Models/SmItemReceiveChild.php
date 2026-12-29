<?php

namespace App\Models;

use App\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SmItemReceiveChild extends Model
{
    use HasFactory;
    use \App\Models\Concerns\ScopedByTenant;

    public function items()
    {
        return $this->belongsTo(SmItem::class, 'item_id', 'id');
    }

    protected static function boot()
    {
        parent::boot();
        static::addGlobalScope(new SchoolScope);
    }
}

