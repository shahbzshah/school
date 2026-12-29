<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SmRolePermission extends Model
{
    use HasFactory;
    use \App\Models\Concerns\ScopedByTenant;

    public function moduleLink()
    {
        return $this->belongsTo(SmModuleLink::class, 'module_link_id', 'id');
    }
}

