<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SmStaffRegistrationField extends Model
{
    use HasFactory;
    use \App\Models\Concerns\ScopedByTenant;

    protected static function booted(): void
    {
        static::saving(function (self $field): void {
            if ((int) $field->is_required === 1) {
                $field->staff_edit = 1;
            }
        });
    }
}

