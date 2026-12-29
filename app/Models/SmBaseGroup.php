<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SmBaseGroup extends Model
{
    use HasFactory;
    use \App\Models\Concerns\ScopedByTenant;

    public function baseSetups()
    {
        return $this->hasmany(SmBaseSetup::class, 'base_group_id');
    }
}

