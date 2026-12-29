<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SmModule extends Model
{
    use HasFactory;
    use \App\Models\Concerns\ScopedByTenant;

    public function moduleLink()
    {
        return $this->hasMany(SmModuleLink::class, 'module_id', 'id');
    }
}

