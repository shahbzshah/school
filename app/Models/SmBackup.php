<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmBackup extends Model
{
    use \App\Models\Concerns\ScopedByTenant;
    protected $fillable = [
        'file_name',
        'source_link',
        'file_type',
        'active_status',
        'lang_type',
        'created_at',
        'updated_at',
        'created_by',
        'updated_by',
        'school_id',
        'academic_id',
        'storage_type',
        'storage_link',
        'is_asset',
    ];

}

