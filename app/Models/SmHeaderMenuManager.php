<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SmHeaderMenuManager extends Model
{
    use HasFactory;
    use \App\Models\Concerns\ScopedByTenant;

    protected $guarded = ['id'];

    public function childs()
    {
        return $this->hasMany(self::class, 'parent_id', 'id')->with('childs')->orderBy('position');
    }
}

